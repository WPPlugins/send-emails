<?php
/**
 * Campaign sending queue.
 *
 * @since 2.2.0
 * @package SendEmails\Emails
 */

namespace SendEmails\Emails;

use SendEmails\Models\Campaign;
use SendEmails\Models\Contact;
use SendEmails\Models\Email;

defined( 'ABSPATH' ) || exit;

/**
 * Class Queue.
 *
 * Background campaign sender. Self-scheduling WP-Cron single events (no
 * idle recurring job), batches of N per tick with an optional per-hour rate
 * limit, resumable at any point: delivery state lives on the sende_emails
 * log rows, so a tick simply picks the subscribed recipients that have no
 * log row for the campaign yet. Unsubscribed contacts are always skipped
 * by construction.
 *
 * @since 2.2.0
 */
class Queue {

	/**
	 * Queue cron hook.
	 *
	 * @since 2.2.0
	 */
	const HOOK = 'sende_process_queue';

	/**
	 * Constructor.
	 *
	 * @since 2.2.0
	 */
	public function __construct() {
		add_action( self::HOOK, array( $this, 'tick' ) );
		add_action( 'init', array( $this, 'self_heal' ), 20 );
		add_action( 'admin_init', array( $this, 'maybe_run_fallback_tick' ) );

		// New work always kicks the queue. (The transition hooks pass the
		// campaign object, so a no-arg kicker keeps schedule()'s delay clean.)
		add_action( 'sende_campaign_status_sending', array( __CLASS__, 'kick' ) );
		add_action( 'sende_campaign_status_scheduled', array( __CLASS__, 'kick' ) );
	}

	/**
	 * Kick the queue, ignoring any hook arguments.
	 *
	 * @since 2.2.0
	 * @return void
	 */
	public static function kick() {
		self::schedule();
	}

	/**
	 * Schedule the next queue tick.
	 *
	 * @param int $delay Seconds from now. Default 10.
	 *
	 * @since 2.2.0
	 * @return void
	 */
	public static function schedule( $delay = 10 ) {
		if ( ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_single_event( time() + max( 1, (int) $delay ), self::HOOK );
		}
	}

	/**
	 * Whether any campaign still needs the queue.
	 *
	 * @since 2.2.0
	 * @return bool
	 */
	public static function has_work() {
		return Campaign::count( array( 'status' => array( 'sending', 'scheduled' ) ) ) > 0;
	}

	/**
	 * Re-arm a lost cron event (cleared cron, failed request, …).
	 *
	 * @since 2.2.0
	 * @return void
	 */
	public function self_heal() {
		if ( self::has_work() && ! wp_next_scheduled( self::HOOK ) ) {
			self::schedule( 30 );
		}
	}

	/**
	 * Run a queue tick inline on admin requests as a WP-Cron fallback,
	 * mirroring the Installer's migration fallback: campaigns must finish
	 * even on hosts with broken or disabled cron.
	 *
	 * @since 2.2.0
	 * @return void
	 */
	public function maybe_run_fallback_tick() {
		if ( wp_doing_ajax() || wp_doing_cron() || ! self::has_work() ) {
			return;
		}

		if ( get_transient( 'sende_queue_lock' ) ) {
			return;
		}

		set_transient( 'sende_queue_lock', 1, MINUTE_IN_SECONDS );
		$this->tick();
	}

	/**
	 * Process one queue tick.
	 *
	 * @since 2.2.0
	 * @return void
	 */
	public function tick() {
		$this->promote_scheduled();

		$budget = $this->get_batch_budget();

		if ( $budget > 0 ) {
			$campaigns = Campaign::results(
				array(
					'status'   => 'sending',
					'orderby'  => 'id',
					'order'    => 'ASC',
					'per_page' => -1,
				)
			);

			foreach ( $campaigns as $campaign ) {
				if ( $budget <= 0 ) {
					break;
				}
				$budget -= $this->process_campaign( $campaign, $budget );
			}
		}

		if ( self::has_work() ) {
			self::schedule( $budget > 0 ? 15 : 5 * MINUTE_IN_SECONDS );
		}
	}

	/**
	 * Flip due scheduled campaigns to sending.
	 *
	 * @since 2.2.0
	 * @return void
	 */
	protected function promote_scheduled() {
		$campaigns = Campaign::results(
			array(
				'status'   => 'scheduled',
				'per_page' => -1,
			)
		);

		$now = current_time( 'mysql' );
		foreach ( $campaigns as $campaign ) {
			if ( $campaign->scheduled_at && $campaign->scheduled_at <= $now ) {
				$campaign->status = 'sending';
				$campaign->save();
			}
		}
	}

	/**
	 * How many emails this tick may send, honoring the per-hour rate limit.
	 *
	 * @since 2.2.0
	 * @return int
	 */
	protected function get_batch_budget() {
		/**
		 * Filter how many campaign emails are sent per queue tick.
		 *
		 * @param int $batch_size Default 20.
		 *
		 * @since 2.2.0
		 */
		$budget = max( 1, (int) apply_filters( 'sende_queue_batch_size', 20 ) );

		$per_hour = (int) sende_get_settings( 'emails_per_hour', 0 );
		if ( $per_hour > 0 ) {
			global $wpdb;

			$sent_last_hour = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$wpdb->prefix}sende_emails WHERE campaign_id > 0 AND sent_at >= %s",
					gmdate( 'Y-m-d H:i:s', strtotime( '-1 hour', current_time( 'timestamp' ) ) ) // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested
				)
			);

			$budget = min( $budget, max( 0, $per_hour - $sent_last_hour ) );
		}

		return $budget;
	}

	/**
	 * Send the next batch of a campaign; mark it sent when nothing is left.
	 *
	 * @param Campaign $campaign The campaign.
	 * @param int      $limit Max emails to send now.
	 *
	 * @since 2.2.0
	 * @return int Number of emails attempted.
	 */
	protected function process_campaign( Campaign $campaign, $limit ) {
		/**
		 * Filter how many emails a sending campaign may send this tick.
		 *
		 * Return 0 to hold the campaign (e.g. Pro A/B testing caps the test
		 * slice, then moves the campaign to its own waiting status). An
		 * add-on that changes the status here stops the batch too.
		 *
		 * @param int      $limit Max emails for this campaign now.
		 * @param Campaign $campaign The campaign.
		 *
		 * @since 2.7.0
		 */
		$limit = (int) apply_filters( 'sende_campaign_batch_limit', $limit, $campaign );
		if ( $limit <= 0 || 'sending' !== $campaign->status ) {
			return 0;
		}

		$contacts = $this->get_pending_recipients( $campaign, $limit );

		if ( empty( $contacts ) ) {
			$campaign->status  = 'sent';
			$campaign->sent_at = current_time( 'mysql' );
			$campaign->save();

			/**
			 * Fires when a campaign finished sending.
			 *
			 * @param Campaign $campaign The campaign.
			 *
			 * @since 2.2.0
			 */
			do_action( 'sende_campaign_sent', $campaign );

			return 0;
		}

		foreach ( $contacts as $contact ) {
			self::send_to_contact( $campaign, $contact );
		}

		return count( $contacts );
	}

	/**
	 * Send a campaign email to one contact through the Mailer.
	 *
	 * @param Campaign $campaign The campaign.
	 * @param Contact  $contact The recipient.
	 *
	 * @since 2.2.0
	 * @return Email|\WP_Error
	 */
	public static function send_to_contact( Campaign $campaign, Contact $contact ) {
		// Normalize before the footer is appended — its <p> tag would otherwise
		// make the Mailer treat a plain-text body as HTML and skip it.
		/**
		 * Filter a campaign's subject and body for one recipient, before
		 * merge tags and the unsubscribe footer are applied.
		 *
		 * Pro A/B testing swaps in the variant assigned to the contact.
		 *
		 * @param array    $content  Keys `subject` and `body`.
		 * @param Campaign $campaign The campaign.
		 * @param Contact  $contact  The recipient.
		 *
		 * @since 2.7.0
		 */
		$content = (array) apply_filters(
			'sende_campaign_content',
			array(
				'subject' => (string) $campaign->subject,
				'body'    => (string) $campaign->body,
			),
			$campaign,
			$contact
		);
		$subject = isset( $content['subject'] ) ? (string) $content['subject'] : (string) $campaign->subject;

		$body = Mailer::normalize_body( isset( $content['body'] ) ? (string) $content['body'] : (string) $campaign->body );

		// Bulk email must carry an unsubscribe link; append the footer when
		// the author did not place the merge tag themselves.
		if ( false === strpos( $body, '{{unsubscribe_url}}' ) ) {
			/**
			 * Filter the unsubscribe footer appended to campaign emails.
			 *
			 * @param string   $footer Footer HTML ({{unsubscribe_url}} supported).
			 * @param Campaign $campaign The campaign.
			 *
			 * @since 2.2.0
			 */
			$footer = apply_filters(
				'sende_unsubscribe_footer',
				'<p style="font-size:12px;color:#757575;">' . sprintf(
					/* translators: %1$s: opening <a> tag, %2$s: closing </a> tag. */
					esc_html__( 'You receive this email because you subscribed on our site. %1$sUnsubscribe%2$s', 'send-emails' ),
					'<a href="{{unsubscribe_url}}">',
					'</a>'
				) . '</p>',
				$campaign
			);
			$body .= $footer;
		}

		$unsubscribe_url = MergeTags::get_unsubscribe_url( $contact );

		return Mailer::send(
			array(
				'to'          => $contact->email,
				'subject'     => MergeTags::parse( $subject, $contact ),
				'message'     => MergeTags::parse( $body, $contact ),
				'headers'     => array(
					'List-Unsubscribe: <' . $unsubscribe_url . '>',
					'List-Unsubscribe-Post: List-Unsubscribe=One-Click',
				),
				'campaign_id' => $campaign->id,
				'contact_id'  => $contact->get_id(),
			)
		);
	}

	/**
	 * Get subscribed recipients of a campaign that have no log row yet.
	 *
	 * @param Campaign $campaign The campaign.
	 * @param int      $limit Max contacts to return (0 = count only).
	 *
	 * @since 2.2.0
	 * @return Contact[]
	 */
	public function get_pending_recipients( Campaign $campaign, $limit ) {
		global $wpdb;

		list( $join, $where ) = self::build_recipient_sql( $campaign->get_recipient_query() );

		$sql = "SELECT DISTINCT c.* FROM {$wpdb->prefix}sende_contacts c
			{$join}
			WHERE {$where}
			AND NOT EXISTS ( SELECT 1 FROM {$wpdb->prefix}sende_emails e WHERE e.campaign_id = %d AND e.contact_id = c.id )
			ORDER BY c.id ASC
			LIMIT %d";

		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $campaign->id, max( 1, (int) $limit ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Clauses built from whitelisted fragments and wp_parse_id_list above.

		return array_map(
			function ( $row ) {
				$contact = new Contact();
				return $contact->fill( $row );
			},
			(array) $rows
		);
	}

	/**
	 * Count the subscribed contacts matching a recipient query.
	 *
	 * Used for the live recipient-count preview in the campaign editor.
	 *
	 * @param array $recipients       Recipient query (type, tag_ids, contact_ids).
	 * @param bool  $include_inactive Ignore the sunset policy.
	 *
	 * @since 2.8.0 Added `$include_inactive`.
	 * @since 2.2.0
	 * @return int
	 */
	public static function count_recipients( $recipients, $include_inactive = false ) {
		global $wpdb;

		$campaign             = new Campaign( array( 'recipients' => $recipients ) );
		list( $join, $where ) = self::build_recipient_sql( $campaign->get_recipient_query(), $include_inactive );

		return (int) $wpdb->get_var( "SELECT COUNT(DISTINCT c.id) FROM {$wpdb->prefix}sende_contacts c {$join} WHERE {$where}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Clauses built from whitelisted fragments and wp_parse_id_list.
	}

	/**
	 * Build the JOIN/WHERE fragments for a normalized recipient query.
	 *
	 * Only subscribed contacts ever match — unsubscribed, pending and
	 * bounced contacts are excluded from every campaign by construction.
	 *
	 * Inactive contacts are skipped too while the sunset policy is on
	 * (except for hand-picked "contacts" recipients).
	 *
	 * @param array $query            Normalized recipient query.
	 * @param bool  $include_inactive Ignore the sunset policy.
	 *
	 * @since 2.8.0 Added `$include_inactive`.
	 * @since 2.2.0
	 * @return array [ string $join, string $where ]
	 */
	protected static function build_recipient_sql( $query, $include_inactive = false ) {
		global $wpdb;

		$join  = '';
		$where = "c.status = 'subscribed'";

		if ( 'tags' === $query['type'] ) {
			$tag_ids = ! empty( $query['tag_ids'] ) ? implode( ',', wp_parse_id_list( $query['tag_ids'] ) ) : '0';
			$join    = "INNER JOIN {$wpdb->prefix}sende_contact_tags ct ON ct.contact_id = c.id AND ct.tag_id IN ({$tag_ids})";
		} elseif ( 'contacts' === $query['type'] ) {
			$contact_ids = ! empty( $query['contact_ids'] ) ? implode( ',', wp_parse_id_list( $query['contact_ids'] ) ) : '0';
			$where      .= " AND c.id IN ({$contact_ids})";
		}

		/**
		 * Filter the JOIN/WHERE SQL fragments that select campaign recipients.
		 *
		 * Add-on recipient types (Pro segments) scope recipients here. The
		 * fragments run unprepared: escape every value you add. The contacts
		 * table is aliased `c`; subscribed-only is always re-enforced.
		 *
		 * @param array $sql   [ string $join, string $where ].
		 * @param array $query Normalized recipient query.
		 *
		 * @since 2.7.0
		 */
		$sql = (array) apply_filters( 'sende_campaign_recipient_sql', array( $join, $where ), $query );
		if ( 2 === count( $sql ) ) {
			list( $join, $where ) = array_values( $sql );
			$where                = "c.status = 'subscribed' AND ( {$where} )";
		}

		// Purchase-based filter (Woo/EDD sync writes _sende_orders_count).
		if ( ! empty( $query['purchased'] ) ) {
			$exists = "SELECT 1 FROM {$wpdb->prefix}sende_contactmeta cm WHERE cm.sende_contact_id = c.id AND cm.meta_key = '_sende_orders_count' AND cm.meta_value + 0 > 0";
			$where .= 'yes' === $query['purchased'] ? " AND EXISTS ({$exists})" : " AND NOT EXISTS ({$exists})";
		}

		// Sunset policy: skip inactive contacts (never hand-picked ones).
		if ( ! $include_inactive && 'contacts' !== $query['type'] && Engagement::is_sunset_enabled() ) {
			$where .= " AND c.engagement <> 'inactive'";
		}

		return array( $join, $where );
	}
}
