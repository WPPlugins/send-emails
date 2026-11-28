<?php
/**
 * Contact engagement tracking + sunset policy.
 *
 * @since 2.8.0
 * @package SendEmails\Emails
 */

namespace SendEmails\Emails;

use SendEmails\Models\Contact;
use SendEmails\Models\Email;

defined( 'ABSPATH' ) || exit;

/**
 * Class Engagement.
 *
 * Keeps per-contact engagement columns on `sende_contacts` up to date:
 * `last_sent_at`, `last_opened_at`, `last_clicked_at`, `unengaged_count`
 * (tracked emails sent since the last open/click) and the derived
 * `engagement` level:
 *
 * - new      — never opened/clicked, below the threshold.
 * - active   — opened or clicked within the last N emails.
 * - inactive — N or more tracked emails in a row without an open/click.
 *
 * With the sunset policy on, campaigns skip inactive contacts (they stay
 * subscribed; any later open/click makes them active again). Automations and
 * one-off emails are never affected.
 *
 * Writes are single atomic UPDATEs (concurrent queue ticks may send to the
 * same contact) that bypass the model so `updated_at` and the contact
 * update hooks are not touched by every send.
 *
 * @since 2.8.0
 */
class Engagement {

	/**
	 * Default number of unengaged emails before a contact turns inactive.
	 *
	 * @var int
	 */
	const DEFAULT_THRESHOLD = 5;

	/**
	 * Constructor.
	 *
	 * @since 2.8.0
	 */
	public function __construct() {
		add_action( 'sende_email_sent', array( $this, 'on_sent' ) );
		add_action( 'sende_email_opened', array( $this, 'on_opened' ) );
		add_action( 'sende_email_clicked', array( $this, 'on_clicked' ) );
		add_action( 'update_option_sende_settings', array( $this, 'on_settings_updated' ), 10, 2 );
	}

	/**
	 * Engagement levels: id => label.
	 *
	 * @since 2.8.0
	 * @return array
	 */
	public static function get_levels() {
		return array(
			'new'      => __( 'New', 'send-emails' ),
			'active'   => __( 'Active', 'send-emails' ),
			'inactive' => __( 'Inactive', 'send-emails' ),
		);
	}

	/**
	 * Unengaged emails in a row before a contact becomes inactive.
	 *
	 * @since 2.8.0
	 * @return int
	 */
	public static function get_threshold() {
		$threshold = absint( sende_get_settings( 'sunset_threshold', self::DEFAULT_THRESHOLD ) );

		return $threshold > 0 ? $threshold : self::DEFAULT_THRESHOLD;
	}

	/**
	 * Whether campaigns skip inactive contacts.
	 *
	 * @since 2.8.0
	 * @return bool
	 */
	public static function is_sunset_enabled() {
		/**
		 * Filter whether the sunset policy (skip inactive contacts in
		 * campaigns) is enabled.
		 *
		 * @param bool $enabled Whether enabled.
		 *
		 * @since 2.8.0
		 */
		return (bool) apply_filters( 'sende_sunset_enabled', (bool) sende_get_settings( 'enable_sunset', false ) );
	}

	/**
	 * Whether sends can be measured at all. Without open or click tracking
	 * nobody could ever engage, so sends are not counted.
	 *
	 * @since 2.8.0
	 * @return bool
	 */
	public static function is_measurable() {
		return (bool) ( sende_get_settings( 'enable_open_tracking' ) || sende_get_settings( 'enable_click_tracking' ) );
	}

	/**
	 * SQL CASE expression deriving the level from the row's own columns.
	 *
	 * @param string $count_sql Expression holding the (new) unengaged count.
	 *
	 * @since 2.8.0
	 * @return string
	 */
	protected static function level_sql( $count_sql = 'unengaged_count' ) {
		$threshold = self::get_threshold();

		return "CASE WHEN {$count_sql} >= {$threshold} THEN 'inactive' WHEN last_opened_at IS NOT NULL OR last_clicked_at IS NOT NULL THEN 'active' ELSE 'new' END";
	}

	/**
	 * A tracked email was sent: bump the unengaged streak.
	 *
	 * @param Email $email The email log.
	 *
	 * @since 2.8.0
	 * @return void
	 */
	public function on_sent( $email ) {
		global $wpdb;

		$contact_id = (int) $email->contact_id;
		if ( ! $contact_id || ! self::is_measurable() ) {
			return;
		}

		$table = $wpdb->prefix . 'sende_contacts';
		$level = self::level_sql( 'unengaged_count + 1' );

		// MySQL evaluates SET left to right, so the CASE sees the new count;
		// it is computed from the expression to stay order-independent.
		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"UPDATE {$table} SET engagement = {$level}, unengaged_count = LEAST( unengaged_count + 1, 65535 ), last_sent_at = %s WHERE id = %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				current_time( 'mysql' ),
				$contact_id
			)
		);

		self::flush( $contact_id );
	}

	/**
	 * A tracked open: the contact is active again.
	 *
	 * @param Email $email The email log.
	 *
	 * @since 2.8.0
	 * @return void
	 */
	public function on_opened( $email ) {
		$this->record_engagement( (int) $email->contact_id, false );
	}

	/**
	 * A tracked click (implies an open): the contact is active again.
	 *
	 * @param Email $email The email log.
	 *
	 * @since 2.8.0
	 * @return void
	 */
	public function on_clicked( $email ) {
		$this->record_engagement( (int) $email->contact_id, true );
	}

	/**
	 * Reset the unengaged streak after an open/click.
	 *
	 * @param int  $contact_id Contact ID.
	 * @param bool $clicked Whether it was a click.
	 *
	 * @since 2.8.0
	 * @return void
	 */
	protected function record_engagement( $contact_id, $clicked ) {
		global $wpdb;

		if ( ! $contact_id ) {
			return;
		}

		$table = $wpdb->prefix . 'sende_contacts';
		$now   = current_time( 'mysql' );
		$set   = $clicked
			? $wpdb->prepare( 'last_opened_at = %s, last_clicked_at = %s', $now, $now )
			: $wpdb->prepare( 'last_opened_at = %s', $now );

		$updated = $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"UPDATE {$table} SET {$set}, unengaged_count = 0, engagement = 'active' WHERE id = %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$contact_id
			)
		);

		self::flush( $contact_id );

		if ( $updated ) {
			/**
			 * Fires when a contact opens or clicks a tracked email.
			 *
			 * @param int  $contact_id Contact ID.
			 * @param bool $clicked Whether it was a click.
			 *
			 * @since 2.8.0
			 */
			do_action( 'sende_contact_engaged', $contact_id, $clicked );
		}
	}

	/**
	 * Manually reactivate a contact (reset the streak).
	 *
	 * @param int $contact_id Contact ID.
	 *
	 * @since 2.8.0
	 * @return void
	 */
	public static function reactivate( $contact_id ) {
		global $wpdb;

		$table = $wpdb->prefix . 'sende_contacts';
		$level = self::level_sql( '0' );

		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare( "UPDATE {$table} SET unengaged_count = 0, engagement = {$level} WHERE id = %d", (int) $contact_id ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);

		self::flush( (int) $contact_id );
	}

	/**
	 * Re-derive every contact's level (after the threshold changes).
	 *
	 * @since 2.8.0
	 * @return void
	 */
	public static function recalculate_all() {
		global $wpdb;

		$table = $wpdb->prefix . 'sende_contacts';
		$level = self::level_sql();

		$wpdb->query( "UPDATE {$table} SET engagement = {$level}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		self::flush_all();
	}

	/**
	 * Flush every cached contact row (bulk updates bypass the model).
	 *
	 * @since 2.8.0
	 * @return void
	 */
	protected static function flush_all() {
		global $wpdb;

		$group = ( new Contact() )->get_cache_group();

		if ( function_exists( 'wp_cache_supports' ) && wp_cache_supports( 'flush_group' ) ) {
			wp_cache_flush_group( $group );
		} else {
			$ids = $wpdb->get_col( "SELECT id FROM {$wpdb->prefix}sende_contacts" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			foreach ( $ids as $id ) {
				wp_cache_delete( (int) $id, $group );
			}
		}

		wp_cache_set_last_changed( $group );
	}

	/**
	 * Recalculate levels when the threshold setting changes.
	 *
	 * @param mixed $old_value Old settings.
	 * @param mixed $value New settings.
	 *
	 * @since 2.8.0
	 * @return void
	 */
	public function on_settings_updated( $old_value, $value ) {
		$old = isset( $old_value['sunset_threshold'] ) ? absint( $old_value['sunset_threshold'] ) : self::DEFAULT_THRESHOLD;
		$new = isset( $value['sunset_threshold'] ) ? absint( $value['sunset_threshold'] ) : self::DEFAULT_THRESHOLD;

		if ( $old !== $new ) {
			self::recalculate_all();
		}
	}

	/**
	 * Fill the engagement columns from the existing email log (runs once on
	 * the 2.8.0 DB upgrade). Open/click times are approximated with the
	 * email's send time — the log only stores counts.
	 *
	 * The unengaged streak is only backfilled when tracking is on now:
	 * without tracking, past sends say nothing about engagement and would
	 * wrongly mark everyone inactive.
	 *
	 * @since 2.8.0
	 * @return void
	 */
	public static function backfill() {
		global $wpdb;

		$contacts = $wpdb->prefix . 'sende_contacts';
		$emails   = $wpdb->prefix . 'sende_emails';

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query(
			"UPDATE {$contacts} c
			INNER JOIN (
				SELECT contact_id,
					MAX( sent_at ) AS last_sent,
					MAX( CASE WHEN status IN ( 'opened', 'clicked' ) THEN sent_at END ) AS last_open,
					MAX( CASE WHEN status = 'clicked' THEN sent_at END ) AS last_click
				FROM {$emails}
				WHERE contact_id > 0 AND sent_at IS NOT NULL
				GROUP BY contact_id
			) e ON e.contact_id = c.id
			SET c.last_sent_at = e.last_sent, c.last_opened_at = e.last_open, c.last_clicked_at = e.last_click"
		);

		if ( self::is_measurable() ) {
			$wpdb->query(
				"UPDATE {$contacts} c
				INNER JOIN (
					SELECT e.contact_id, COUNT(*) AS streak
					FROM {$emails} e
					LEFT JOIN (
						SELECT contact_id, MAX( id ) AS engaged_id
						FROM {$emails}
						WHERE status IN ( 'opened', 'clicked' )
						GROUP BY contact_id
					) x ON x.contact_id = e.contact_id
					WHERE e.contact_id > 0 AND e.status = 'sent' AND e.sent_at IS NOT NULL
						AND ( x.engaged_id IS NULL OR e.id > x.engaged_id )
					GROUP BY e.contact_id
				) s ON s.contact_id = c.id
				SET c.unengaged_count = LEAST( s.streak, 65535 )"
			);
		}
		// phpcs:enable

		self::recalculate_all();
	}

	/**
	 * Flush one contact's object cache.
	 *
	 * @param int $contact_id Contact ID.
	 *
	 * @since 2.8.0
	 * @return void
	 */
	protected static function flush( $contact_id ) {
		$group = ( new Contact() )->get_cache_group();
		wp_cache_delete( $contact_id, $group );
		wp_cache_set_last_changed( $group );
	}
}
