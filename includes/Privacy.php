<?php
/**
 * Privacy class.
 *
 * @since 2.9.5
 * @package SendEmails
 */

namespace SendEmails;

use SendEmails\Models\Contact;
use SendEmails\Models\Email;

defined( 'ABSPATH' ) || exit;

/**
 * Class Privacy.
 *
 * Connects Send Emails to the core personal data tools (Tools → Export /
 * Erase Personal Data) and suggests text for the site's privacy policy.
 *
 * Erasing deletes the contact (with its meta and tag links) and its
 * automation runs. Email log rows are anonymised instead of deleted so
 * campaign statistics stay correct.
 *
 * @since 2.9.5
 */
class Privacy {

	/**
	 * Exporter / eraser ID.
	 *
	 * @since 2.9.5
	 * @var string
	 */
	const ID = 'send-emails';

	/**
	 * Email logs handled per exporter or eraser request.
	 *
	 * @since 2.9.5
	 * @var int
	 */
	const PER_PAGE = 100;

	/**
	 * Constructor.
	 *
	 * @since 2.9.5
	 */
	public function __construct() {
		add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'register_eraser' ) );
		add_action( 'admin_init', array( $this, 'add_policy_content' ) );
	}

	/**
	 * Register the exporter.
	 *
	 * @param array $exporters Exporters.
	 *
	 * @since 2.9.5
	 * @return array
	 */
	public function register_exporter( $exporters ) {
		$exporters[ self::ID ] = array(
			'exporter_friendly_name' => __( 'Send Emails', 'send-emails' ),
			'callback'               => array( $this, 'export' ),
		);

		return $exporters;
	}

	/**
	 * Register the eraser.
	 *
	 * @param array $erasers Erasers.
	 *
	 * @since 2.9.5
	 * @return array
	 */
	public function register_eraser( $erasers ) {
		$erasers[ self::ID ] = array(
			'eraser_friendly_name' => __( 'Send Emails', 'send-emails' ),
			'callback'             => array( $this, 'erase' ),
		);

		return $erasers;
	}

	/**
	 * Suggest privacy policy text.
	 *
	 * @since 2.9.5
	 * @return void
	 */
	public function add_policy_content() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		$content  = '<p class="privacy-policy-tutorial">' . esc_html__( 'Send Emails stores your subscribers and a log of the emails you send on this site. Adapt this text to the features you use, and name your email sending service if you have one.', 'send-emails' ) . '</p>';
		$content .= '<p><strong class="privacy-policy-tutorial">' . esc_html__( 'Suggested text:', 'send-emails' ) . '</strong> ';
		$content .= esc_html__( 'When you subscribe to our emails, submit a form or place an order, we may store your email address, name, contact details, subscription status and purchase totals so we can send you the emails you asked for.', 'send-emails' ) . '</p>';
		$content .= '<p>' . esc_html__( 'We keep a log of the emails we send you, including the address, subject, content and delivery status.', 'send-emails' ) . '</p>';
		$content .= '<p>' . esc_html__( 'Our emails may record when they are opened and which links are clicked, so we can see what is useful and stop emailing people who are not interested.', 'send-emails' ) . '</p>';
		$content .= '<p>' . esc_html__( 'You can unsubscribe at any time with the link in our emails. You can also ask us for a copy of your data or ask us to erase it.', 'send-emails' ) . '</p>';

		wp_add_privacy_policy_content( __( 'Send Emails', 'send-emails' ), wp_kses_post( $content ) );
	}

	/**
	 * Export the personal data stored for an email address.
	 *
	 * @param string $email_address Email address.
	 * @param int    $page          Page, from 1.
	 *
	 * @since 2.9.5
	 * @return array { data: array[], done: bool }
	 */
	public function export( $email_address, $page = 1 ) {
		$email_address = strtolower( trim( (string) $email_address ) );
		$page          = max( 1, (int) $page );
		$data          = array();

		if ( ! is_email( $email_address ) ) {
			return array(
				'data' => $data,
				'done' => true,
			);
		}

		$contact    = Contact::find_by_email( $email_address );
		$contact_id = $contact ? $contact->get_id() : 0;

		if ( $contact && 1 === $page ) {
			$data[] = $this->export_contact( $contact );
			$data   = array_merge( $data, $this->export_runs( $contact_id ) );
		}

		$rows = $this->get_log_rows( $email_address, $contact_id, ( $page - 1 ) * self::PER_PAGE );
		foreach ( $rows as $row ) {
			if ( ! $this->row_belongs_to( $row, $email_address, $contact_id ) ) {
				continue;
			}
			$email = ( new Email() )->fill( $row );

			$fields = array(
				__( 'Subject', 'send-emails' ) => $email->subject,
				// Only their own address: the row may name other people too.
				__( 'Sent to', 'send-emails' ) => $email_address,
				__( 'Message', 'send-emails' ) => trim( wp_strip_all_tags( (string) $email->body ) ),
				__( 'Status', 'send-emails' )  => $this->label( Email::get_statuses(), $email->status ),
				__( 'Sent at', 'send-emails' ) => $email->sent_at,
				__( 'Opens', 'send-emails' )   => $email->opens,
				__( 'Clicks', 'send-emails' )  => $email->clicks,
			);

			$data[] = array(
				'group_id'    => 'sende_emails',
				'group_label' => __( 'Emails sent to you', 'send-emails' ),
				'item_id'     => 'sende-email-' . $email->get_id(),
				'data'        => array_merge( $this->to_pairs( $fields ), $this->meta_pairs( 'sende_email', $email->get_id() ) ),
			);
		}

		return array(
			'data' => $data,
			'done' => count( $rows ) < self::PER_PAGE,
		);
	}

	/**
	 * Erase the personal data stored for an email address.
	 *
	 * Everything happens in one request: once the contact is gone, a later
	 * page could no longer find rows that are linked only by contact ID.
	 *
	 * @param string $email_address Email address.
	 * @param int    $page          Page (unused, see above).
	 *
	 * @since 2.9.5
	 * @return array { items_removed: bool, items_retained: bool, messages: string[], done: bool }
	 */
	public function erase( $email_address, $page = 1 ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		global $wpdb;

		$email_address = strtolower( trim( (string) $email_address ) );
		$result        = array(
			'items_removed'  => false,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);

		if ( ! is_email( $email_address ) ) {
			return $result;
		}

		$contact    = Contact::find_by_email( $email_address );
		$contact_id = $contact ? $contact->get_id() : 0;

		if ( $contact ) {
			// Delete the contact first, so a campaign that is still sending
			// cannot pick it again once its log rows are anonymised.
			if ( ! $contact->delete() ) {
				$result['items_retained'] = true;
				$result['messages'][]     = __( 'Send Emails could not delete the contact. Please try again.', 'send-emails' );
				return $result;
			}
			$wpdb->delete( $wpdb->prefix . 'sende_automation_runs', array( 'contact_id' => $contact_id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			wp_cache_set_last_changed( 'sende_automation_runs' );
			$result['items_removed'] = true;
		}

		$shared  = false;
		$last_id = 0;
		do {
			$rows  = $this->get_log_rows( $email_address, $contact_id, 0, $last_id );
			$found = count( $rows );
			foreach ( $rows as $row ) {
				$last_id = (int) $row->id;
				if ( ! $this->row_belongs_to( $row, $email_address, $contact_id ) ) {
					continue;
				}
				$shared                  = $this->erase_log_row( $row, $email_address, $contact_id ) || $shared;
				$result['items_removed'] = true;
			}
		} while ( self::PER_PAGE === $found );

		if ( $this->erase_team_notifications( $email_address ) ) {
			$result['items_removed'] = true;
		}

		if ( $result['items_removed'] ) {
			wp_cache_set_last_changed( ( new Email() )->get_cache_group() );
		}

		if ( $shared ) {
			$result['items_retained'] = true;
			$result['messages'][]     = __( 'Emails that were also sent to other people were kept in the Send Emails log, with this address removed.', 'send-emails' );
		}

		return $result;
	}

	/**
	 * The address written to anonymised log rows.
	 *
	 * @since 2.9.5
	 * @return string
	 */
	public static function get_anonymous_address() {
		return (string) wp_privacy_anonymize_data( 'email' );
	}

	/**
	 * Export item for the contact record.
	 *
	 * @param Contact $contact The contact.
	 *
	 * @since 2.9.5
	 * @return array
	 */
	protected function export_contact( Contact $contact ) {
		$fields = array(
			__( 'Email', 'send-emails' )           => $contact->email,
			__( 'First name', 'send-emails' )      => $contact->first_name,
			__( 'Last name', 'send-emails' )       => $contact->last_name,
			__( 'Phone', 'send-emails' )           => $contact->phone,
			__( 'Company', 'send-emails' )         => $contact->company,
			__( 'Job title', 'send-emails' )       => $contact->job_title,
			__( 'Website', 'send-emails' )         => $contact->website,
			__( 'Country', 'send-emails' )         => $contact->country,
			__( 'Date of birth', 'send-emails' )   => $contact->date_of_birth,
			__( 'Status', 'send-emails' )          => $this->label( Contact::get_statuses(), $contact->status ),
			__( 'Source', 'send-emails' )          => $contact->source,
			__( 'Notes', 'send-emails' )           => $contact->notes,
			__( 'Tags', 'send-emails' )            => implode( ', ', $this->tag_names( $contact ) ),
			__( 'Engagement', 'send-emails' )      => $this->label( Emails\Engagement::get_levels(), $contact->engagement ),
			__( 'Last email sent', 'send-emails' ) => $contact->last_sent_at,
			__( 'Last open', 'send-emails' )       => $contact->last_opened_at,
			__( 'Last click', 'send-emails' )      => $contact->last_clicked_at,
			__( 'Added on', 'send-emails' )        => $contact->created_at,
		);

		return array(
			'group_id'    => 'sende_contact',
			'group_label' => __( 'Email subscription', 'send-emails' ),
			'item_id'     => 'sende-contact-' . $contact->get_id(),
			'data'        => array_merge( $this->to_pairs( $fields ), $this->meta_pairs( 'sende_contact', $contact->get_id() ) ),
		);
	}

	/**
	 * Export items for the contact's automation runs.
	 *
	 * @param int $contact_id Contact ID.
	 *
	 * @since 2.9.5
	 * @return array[]
	 */
	protected function export_runs( $contact_id ) {
		global $wpdb;

		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"SELECT r.id, r.status, r.created_at, a.name FROM {$wpdb->prefix}sende_automation_runs r
				LEFT JOIN {$wpdb->prefix}sende_automations a ON a.id = r.automation_id
				WHERE r.contact_id = %d ORDER BY r.id ASC",
				$contact_id
			)
		);

		$items = array();
		foreach ( (array) $rows as $row ) {
			$items[] = array(
				'group_id'    => 'sende_automation_runs',
				'group_label' => __( 'Email automations', 'send-emails' ),
				'item_id'     => 'sende-automation-run-' . (int) $row->id,
				'data'        => $this->to_pairs(
					array(
						__( 'Automation', 'send-emails' ) => $row->name,
						__( 'Status', 'send-emails' )     => $this->label( Models\AutomationRun::get_statuses(), $row->status ),
						__( 'Started', 'send-emails' )    => $row->created_at,
					)
				),
			);
		}

		return $items;
	}

	/**
	 * Email log rows that may belong to an address: linked to the contact,
	 * or naming the address in To, Cc or Bcc. Confirm with row_belongs_to().
	 *
	 * @param string $email_address Email address.
	 * @param int    $contact_id    Contact ID, 0 when unknown.
	 * @param int    $offset        Offset.
	 * @param int    $after_id      Only rows with a higher ID.
	 *
	 * @since 2.9.5
	 * @return object[]
	 */
	protected function get_log_rows( $email_address, $contact_id, $offset = 0, $after_id = 0 ) {
		global $wpdb;

		$like = '%' . $wpdb->esc_like( $email_address ) . '%';

		return (array) $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}sende_emails
				WHERE id > %d AND ( ( contact_id > 0 AND contact_id = %d ) OR recipient LIKE %s OR ( headers LIKE %s AND headers LIKE %s ) )
				ORDER BY id ASC LIMIT %d OFFSET %d",
				$after_id,
				$contact_id,
				$like,
				'%cc: %',
				$like,
				self::PER_PAGE,
				$offset
			)
		);
	}

	/**
	 * Whether a log row really concerns the address (LIKE also matches
	 * "notjane@example.com" and the site's own From header).
	 *
	 * @param object $row           Log row.
	 * @param string $email_address Email address.
	 * @param int    $contact_id    Contact ID, 0 when unknown.
	 *
	 * @since 2.9.5
	 * @return bool
	 */
	protected function row_belongs_to( $row, $email_address, $contact_id ) {
		if ( $contact_id && (int) $row->contact_id === $contact_id ) {
			return true;
		}

		if ( $this->contains_address( $row->recipient, $email_address ) ) {
			return true;
		}

		foreach ( $this->decode_headers( $row->headers ) as $header ) {
			if ( preg_match( '/^\s*b?cc\s*:/i', $header ) && $this->contains_address( $header, $email_address ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Remove a person from one log row.
	 *
	 * @param object $row           Log row.
	 * @param string $email_address Email address.
	 * @param int    $contact_id    Contact ID, 0 when unknown.
	 *
	 * @since 2.9.5
	 * @return bool True when the row was kept because other people received it.
	 */
	protected function erase_log_row( $row, $email_address, $contact_id ) {
		global $wpdb;

		$linked    = $contact_id && (int) $row->contact_id === $contact_id;
		$all       = array_filter( array_map( 'trim', explode( ',', (string) $row->recipient ) ) );
		$remaining = $this->without_address( $all, $email_address );

		// A single other address on a row linked to the contact is the
		// address they had before it was changed.
		if ( empty( $remaining ) || ( $linked && 1 === count( $all ) ) ) {
			$this->anonymize_log_row( (int) $row->id );
			return false;
		}

		$headers = array();
		foreach ( $this->decode_headers( $row->headers ) as $header ) {
			if ( preg_match( '/^\s*(b?cc)\s*:(.*)$/is', $header, $matches ) ) {
				$addresses = $this->without_address( array_filter( array_map( 'trim', explode( ',', $matches[2] ) ) ), $email_address );
				if ( empty( $addresses ) ) {
					continue;
				}
				$header = $matches[1] . ': ' . implode( ', ', $addresses );
			}
			$headers[] = $header;
		}

		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prefix . 'sende_emails',
			array(
				'recipient'  => implode( ', ', $remaining ),
				'headers'    => wp_json_encode( $headers ),
				'contact_id' => $linked ? 0 : (int) $row->contact_id,
			),
			array( 'id' => (int) $row->id )
		);
		wp_cache_delete( (int) $row->id, ( new Email() )->get_cache_group() );

		return true;
	}

	/**
	 * Blank everything personal on a log row. Its campaign, automation,
	 * status, open and click counts and dates stay for the statistics.
	 *
	 * @param int $id Log row ID.
	 *
	 * @since 2.9.5
	 * @return void
	 */
	protected function anonymize_log_row( $id ) {
		global $wpdb;

		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prefix . 'sende_emails',
			array(
				'contact_id'  => 0,
				'recipient'   => self::get_anonymous_address(),
				'subject'     => (string) wp_privacy_anonymize_data( 'text' ),
				'body'        => '',
				'headers'     => null,
				'attachments' => null,
				'error'       => '',
			),
			array( 'id' => $id )
		);
		wp_cache_delete( $id, ( new Email() )->get_cache_group() );
	}

	/**
	 * Blank the "Notify team" automation emails about a person: they went to
	 * the site's team, but their text holds the person's details.
	 *
	 * @param string $email_address Email address.
	 *
	 * @since 2.9.5
	 * @return int Number of emails blanked.
	 */
	protected function erase_team_notifications( $email_address ) {
		global $wpdb;

		$like  = '%' . $wpdb->esc_like( $email_address ) . '%';
		$rows  = (array) $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"SELECT id, subject, body FROM {$wpdb->prefix}sende_emails WHERE automation_id > 0 AND ( subject LIKE %s OR body LIKE %s )",
				$like,
				$like
			)
		);
		$count = 0;

		foreach ( $rows as $row ) {
			if ( ! $this->contains_address( $row->subject . ' ' . $row->body, $email_address ) ) {
				continue;
			}
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->prefix . 'sende_emails',
				array(
					'subject' => (string) wp_privacy_anonymize_data( 'text' ),
					'body'    => '',
				),
				array( 'id' => (int) $row->id )
			);
			wp_cache_delete( (int) $row->id, ( new Email() )->get_cache_group() );
			++$count;
		}

		return $count;
	}

	/**
	 * Whether a text contains exactly this email address.
	 *
	 * @param string $text          Text.
	 * @param string $email_address Email address.
	 *
	 * @since 2.9.5
	 * @return bool
	 */
	protected function contains_address( $text, $email_address ) {
		return 1 === preg_match( '/(?<![a-z0-9._%+\-])' . preg_quote( $email_address, '/' ) . '(?![a-z0-9\-]|\.[a-z0-9])/i', (string) $text );
	}

	/**
	 * Drop the entries that name the address.
	 *
	 * @param string[] $addresses     Address list.
	 * @param string   $email_address Email address.
	 *
	 * @since 2.9.5
	 * @return string[]
	 */
	protected function without_address( $addresses, $email_address ) {
		return array_values(
			array_filter(
				$addresses,
				function ( $address ) use ( $email_address ) {
					return ! $this->contains_address( $address, $email_address );
				}
			)
		);
	}

	/**
	 * Decode a stored headers column.
	 *
	 * @param string|null $headers JSON list of headers.
	 *
	 * @since 2.9.5
	 * @return string[]
	 */
	protected function decode_headers( $headers ) {
		$decoded = json_decode( (string) $headers, true );

		return is_array( $decoded ) ? array_filter( $decoded, 'is_string' ) : array();
	}

	/**
	 * Names of a contact's tags.
	 *
	 * @param Contact $contact The contact.
	 *
	 * @since 2.9.5
	 * @return string[]
	 */
	protected function tag_names( Contact $contact ) {
		$names = array();
		foreach ( $contact->get_tags() as $tag ) {
			$names[] = $tag->name;
		}

		return $names;
	}

	/**
	 * Translated label of a value, or the value itself.
	 *
	 * @param array  $labels Value => label.
	 * @param string $value  Value.
	 *
	 * @since 2.9.5
	 * @return string
	 */
	protected function label( $labels, $value ) {
		return isset( $labels[ $value ] ) && is_string( $labels[ $value ] ) ? $labels[ $value ] : (string) $value;
	}

	/**
	 * Turn label => value into exporter name/value pairs, skipping empties.
	 *
	 * @param array $fields Label => value.
	 *
	 * @since 2.9.5
	 * @return array[]
	 */
	protected function to_pairs( $fields ) {
		$pairs = array();
		foreach ( $fields as $name => $value ) {
			if ( null !== $value && '' !== trim( (string) $value ) ) {
				$pairs[] = array(
					'name'  => $name,
					'value' => esc_html( (string) $value ),
				);
			}
		}

		return $pairs;
	}

	/**
	 * Export pairs for all meta of an object, including what add-ons store
	 * (custom fields, devices, countries).
	 *
	 * @param string $meta_type Meta type.
	 * @param int    $object_id Object ID.
	 *
	 * @since 2.9.5
	 * @return array[]
	 */
	protected function meta_pairs( $meta_type, $object_id ) {
		$fields = array();

		foreach ( (array) get_metadata( $meta_type, $object_id ) as $key => $values ) {
			$label  = ucfirst( trim( str_replace( array( '_', '-' ), ' ', preg_replace( '/^_?sende_(pro_|cf_)?/', '', $key ) ) ) );
			$output = array();
			foreach ( (array) $values as $value ) {
				$value    = maybe_unserialize( $value );
				$output[] = is_scalar( $value ) ? (string) $value : wp_json_encode( $value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
			}
			$fields[ $label ] = implode( ', ', $output );
		}

		return $this->to_pairs( $fields );
	}
}
