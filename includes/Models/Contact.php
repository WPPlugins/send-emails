<?php
/**
 * Contact model.
 *
 * @since 2.0.0
 * @package SendEmails\Models
 */

namespace SendEmails\Models;

defined( 'ABSPATH' ) || exit;

/**
 * Class Contact.
 *
 * @since 2.0.0
 *
 * @property int    $id ID of the contact.
 * @property string $email Email address (unique).
 * @property string $first_name First name.
 * @property string $last_name Last name.
 * @property string $phone Phone number.
 * @property string $company Company name.
 * @property string $job_title Job title.
 * @property string $website Website URL.
 * @property string $country Country code.
 * @property string $date_of_birth Date of birth (Y-m-d).
 * @property string $status Subscription status (subscribed|unsubscribed|pending|bounced).
 * @property string $source Where the contact came from.
 * @property string $notes Notes about the contact.
 * @property int    $user_id Related WP user ID.
 * @property string $uuid Unique identifier.
 * @property string $engagement Engagement level (new|active|inactive).
 * @property int    $unengaged_count Tracked emails sent since the last open/click.
 * @property string $last_sent_at Last tracked email sent.
 * @property string $last_opened_at Last open.
 * @property string $last_clicked_at Last click.
 * @property string $created_at Created date.
 * @property string $updated_at Updated date.
 */
class Contact extends Model {

	/**
	 * Table name without prefix.
	 *
	 * @var string
	 */
	protected $table = 'sende_contacts';

	/**
	 * Object type.
	 *
	 * @var string
	 */
	protected $object_type = 'contact';

	/**
	 * Meta type.
	 *
	 * @var string
	 */
	protected $meta_type = 'sende_contact';

	/**
	 * Columns with defaults.
	 *
	 * @var array
	 */
	protected $columns = array(
		'id'              => null,
		'email'           => '',
		'first_name'      => '',
		'last_name'       => '',
		'phone'           => '',
		'company'         => '',
		'job_title'       => '',
		'website'         => '',
		'country'         => '',
		'date_of_birth'   => null,
		'status'          => 'subscribed',
		'source'          => 'manual',
		'notes'           => '',
		'user_id'         => 0,
		'uuid'            => '',
		'engagement'      => 'new',
		'unengaged_count' => 0,
		'last_sent_at'    => null,
		'last_opened_at'  => null,
		'last_clicked_at' => null,
		'created_at'      => null,
		'updated_at'      => null,
	);

	/**
	 * Casts.
	 *
	 * @var array
	 */
	protected $casts = array(
		'id'              => 'int',
		'user_id'         => 'int',
		'unengaged_count' => 'int',
		'date_of_birth'   => 'date',
		'last_sent_at'    => 'datetime',
		'last_opened_at'  => 'datetime',
		'last_clicked_at' => 'datetime',
		'created_at'      => 'datetime',
		'updated_at'      => 'datetime',
	);

	/**
	 * Searchable columns.
	 *
	 * @var array
	 */
	protected $searchable = array( 'email', 'first_name', 'last_name', 'company', 'phone' );

	/**
	 * Transitionable attributes.
	 *
	 * @var array
	 */
	protected $transitionable = array( 'status' );

	/**
	 * Allowed statuses.
	 *
	 * @since 2.0.0
	 * @return array
	 */
	public static function get_statuses() {
		return array(
			'subscribed'   => __( 'Subscribed', 'send-emails' ),
			'unsubscribed' => __( 'Unsubscribed', 'send-emails' ),
			'pending'      => __( 'Pending', 'send-emails' ),
			'bounced'      => __( 'Bounced', 'send-emails' ),
		);
	}

	/**
	 * Get full name accessor.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public function get_full_name_attribute() {
		return trim( $this->first_name . ' ' . $this->last_name );
	}

	/**
	 * Validate before save.
	 *
	 * @since 2.0.0
	 * @return true|\WP_Error
	 */
	protected function validate() {
		if ( empty( $this->attributes['email'] ) || ! is_email( $this->attributes['email'] ) ) {
			return new \WP_Error( 'invalid_email', __( 'A valid email address is required.', 'send-emails' ) );
		}

		$this->attributes['email'] = strtolower( sanitize_email( $this->attributes['email'] ) );

		if ( ! array_key_exists( $this->attributes['status'], self::get_statuses() ) ) {
			$this->attributes['status'] = 'subscribed';
		}

		if ( empty( $this->attributes['uuid'] ) ) {
			$this->attributes['uuid'] = wp_generate_uuid4();
		}

		// Enforce unique email.
		$existing = static::find_by_email( $this->attributes['email'] );
		if ( $existing && $existing->get_id() !== $this->get_id() ) {
			return new \WP_Error( 'duplicate_email', __( 'A contact with this email address already exists.', 'send-emails' ) );
		}

		return true;
	}

	/**
	 * Find a contact by email address.
	 *
	 * @param string $email Email address.
	 *
	 * @since 2.0.0
	 * @return static|null
	 */
	public static function find_by_email( $email ) {
		$email = strtolower( sanitize_email( $email ) );
		if ( empty( $email ) ) {
			return null;
		}

		$results = static::results(
			array(
				'email'    => $email,
				'per_page' => 1,
			)
		);

		return empty( $results ) ? null : $results[0];
	}

	/**
	 * Find a contact by UUID.
	 *
	 * @param string $uuid Contact UUID.
	 *
	 * @since 2.2.0
	 * @return static|null
	 */
	public static function find_by_uuid( $uuid ) {
		$uuid = preg_replace( '/[^a-fA-F0-9-]/', '', (string) $uuid );
		if ( empty( $uuid ) ) {
			return null;
		}

		$results = static::results(
			array(
				'uuid'     => $uuid,
				'per_page' => 1,
			)
		);

		return empty( $results ) ? null : $results[0];
	}

	/**
	 * Get the tag IDs assigned to the contact.
	 *
	 * @since 2.0.0
	 * @return int[]
	 */
	public function get_tag_ids() {
		global $wpdb;

		if ( ! $this->exists() ) {
			return array();
		}

		$cache_key = 'contact_tags:' . $this->get_id() . ':' . wp_cache_get_last_changed( 'sende_contact_tags' );
		$tag_ids   = wp_cache_get( $cache_key, 'sende_contact_tags' );

		if ( false === $tag_ids ) {
			$tag_ids = $wpdb->get_col( $wpdb->prepare( "SELECT tag_id FROM {$wpdb->prefix}sende_contact_tags WHERE contact_id = %d", $this->get_id() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$tag_ids = array_map( 'intval', $tag_ids );
			wp_cache_set( $cache_key, $tag_ids, 'sende_contact_tags' );
		}

		return $tag_ids;
	}

	/**
	 * Get the tags assigned to the contact.
	 *
	 * @since 2.0.0
	 * @return Tag[]
	 */
	public function get_tags() {
		$tag_ids = $this->get_tag_ids();

		if ( empty( $tag_ids ) ) {
			return array();
		}

		return Tag::results(
			array(
				'include'  => $tag_ids,
				'per_page' => -1,
			)
		);
	}

	/**
	 * Delete the contact and its tag links (no orphan pivot rows, whichever
	 * code path deletes it).
	 *
	 * @since 2.8.0
	 * @return bool
	 */
	public function delete() {
		global $wpdb;

		$id      = $this->get_id();
		$deleted = parent::delete();

		if ( $deleted && $id ) {
			$wpdb->delete( $wpdb->prefix . 'sende_contact_tags', array( 'contact_id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			wp_cache_set_last_changed( 'sende_contact_tags' );
		}

		return $deleted;
	}

	/**
	 * Replace the contact's tags with the given tag IDs.
	 *
	 * @param int[] $tag_ids Tag IDs.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function set_tag_ids( $tag_ids ) {
		global $wpdb;

		if ( ! $this->exists() ) {
			return;
		}

		$tag_ids = wp_parse_id_list( $tag_ids );
		$current = $this->get_tag_ids();
		$add     = array_diff( $tag_ids, $current );
		$remove  = array_diff( $current, $tag_ids );

		foreach ( $add as $tag_id ) {
			if ( Tag::find( $tag_id ) ) {
				$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
					$wpdb->prefix . 'sende_contact_tags',
					array(
						'contact_id' => $this->get_id(),
						'tag_id'     => $tag_id,
					)
				);

				/**
				 * Fires when a tag is added to a contact.
				 *
				 * @param Contact $contact The contact.
				 * @param int     $tag_id The tag ID.
				 *
				 * @since 2.0.0
				 */
				do_action( 'sende_contact_tag_added', $this, $tag_id );
			}
		}

		foreach ( $remove as $tag_id ) {
			$wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
				$wpdb->prefix . 'sende_contact_tags',
				array(
					'contact_id' => $this->get_id(),
					'tag_id'     => $tag_id,
				)
			);

			/**
			 * Fires when a tag is removed from a contact.
			 *
			 * @param Contact $contact The contact.
			 * @param int     $tag_id The tag ID.
			 *
			 * @since 2.0.0
			 */
			do_action( 'sende_contact_tag_removed', $this, $tag_id );
		}

		if ( ! empty( $add ) || ! empty( $remove ) ) {
			wp_cache_set_last_changed( 'sende_contact_tags' );
		}
	}
}
