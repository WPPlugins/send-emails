<?php
/**
 * Tag model.
 *
 * @since 2.0.0
 * @package SendEmails\Models
 */

namespace SendEmails\Models;

defined( 'ABSPATH' ) || exit;

/**
 * Class Tag.
 *
 * @since 2.0.0
 *
 * @property int    $id ID of the tag.
 * @property string $name Tag name.
 * @property string $slug Tag slug (unique).
 * @property string $description Tag description.
 * @property string $created_at Created date.
 * @property string $updated_at Updated date.
 */
class Tag extends Model {

	/**
	 * Table name without prefix.
	 *
	 * @var string
	 */
	protected $table = 'sende_tags';

	/**
	 * Object type.
	 *
	 * @var string
	 */
	protected $object_type = 'tag';

	/**
	 * Columns with defaults.
	 *
	 * @var array
	 */
	protected $columns = array(
		'id'          => null,
		'name'        => '',
		'slug'        => '',
		'description' => '',
		'created_at'  => null,
		'updated_at'  => null,
	);

	/**
	 * Casts.
	 *
	 * @var array
	 */
	protected $casts = array(
		'id'         => 'int',
		'created_at' => 'datetime',
		'updated_at' => 'datetime',
	);

	/**
	 * Searchable columns.
	 *
	 * @var array
	 */
	protected $searchable = array( 'name', 'slug', 'description' );

	/**
	 * Validate before save.
	 *
	 * @since 2.0.0
	 * @return true|\WP_Error
	 */
	protected function validate() {
		global $wpdb;

		if ( empty( $this->attributes['name'] ) ) {
			return new \WP_Error( 'missing_name', __( 'Tag name is required.', 'send-emails' ) );
		}

		if ( empty( $this->attributes['slug'] ) ) {
			$this->attributes['slug'] = sanitize_title( $this->attributes['name'] );
		}

		// Enforce unique slug.
		$existing_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}sende_tags WHERE slug = %s LIMIT 1", $this->attributes['slug'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( $existing_id && $existing_id !== $this->get_id() ) {
			return new \WP_Error( 'duplicate_slug', __( 'A tag with this slug already exists.', 'send-emails' ) );
		}

		return true;
	}

	/**
	 * Find a tag by slug.
	 *
	 * @param string $slug Tag slug.
	 *
	 * @since 2.0.0
	 * @return static|null
	 */
	public static function find_by_slug( $slug ) {
		$results = static::results(
			array(
				'slug'     => sanitize_title( $slug ),
				'per_page' => 1,
			)
		);

		return empty( $results ) ? null : $results[0];
	}

	/**
	 * Get the number of contacts using the tag.
	 *
	 * @since 2.0.0
	 * @return int
	 */
	public function get_contact_count() {
		global $wpdb;

		if ( ! $this->exists() ) {
			return 0;
		}

		$cache_key = 'tag_count:' . $this->get_id() . ':' . wp_cache_get_last_changed( 'sende_contact_tags' );
		$count     = wp_cache_get( $cache_key, 'sende_contact_tags' );

		if ( false === $count ) {
			// Join contacts so stale pivot rows can never inflate the count.
			$count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}sende_contact_tags ct INNER JOIN {$wpdb->prefix}sende_contacts c ON c.id = ct.contact_id WHERE ct.tag_id = %d", $this->get_id() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			wp_cache_set( $cache_key, $count, 'sende_contact_tags' );
		}

		return $count;
	}

	/**
	 * Delete the tag and its pivot rows.
	 *
	 * @since 2.0.0
	 * @return bool
	 */
	public function delete() {
		global $wpdb;

		$id      = $this->get_id();
		$deleted = parent::delete();

		if ( $deleted && $id ) {
			$wpdb->delete( $wpdb->prefix . 'sende_contact_tags', array( 'tag_id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			wp_cache_set_last_changed( 'sende_contact_tags' );
		}

		return $deleted;
	}
}
