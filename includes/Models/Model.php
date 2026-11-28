<?php
/**
 * Abstract model class.
 *
 * @since 2.0.0
 * @package SendEmails\Models
 */

namespace SendEmails\Models;

defined( 'ABSPATH' ) || exit;

/**
 * Class Model.
 *
 * Lightweight Active Record base class for plugin entities stored in custom
 * tables. Modeled on the ByteKit models used by WC Key Manager, trimmed down
 * to what this plugin needs: attribute casting, dirty tracking, CRUD with
 * lifecycle hooks, a small query builder, object caching and optional meta.
 *
 * @since 2.0.0
 */
abstract class Model {

	/**
	 * Table name without prefix.
	 *
	 * @since 2.0.0
	 * @var string
	 */
	protected $table;

	/**
	 * Primary key column.
	 *
	 * @since 2.0.0
	 * @var string
	 */
	protected $primary_key = 'id';

	/**
	 * Object type used in hook names, e.g. "contact".
	 *
	 * @since 2.0.0
	 * @var string
	 */
	protected $object_type;

	/**
	 * Table columns with default values.
	 *
	 * @since 2.0.0
	 * @var array
	 */
	protected $columns = array();

	/**
	 * Attribute casts. Supported: int, float, bool, string, date, datetime, json.
	 *
	 * @since 2.0.0
	 * @var array
	 */
	protected $casts = array();

	/**
	 * Attribute aliases, e.g. array( 'name' => 'first_name' ).
	 *
	 * @since 2.0.0
	 * @var array
	 */
	protected $aliases = array();

	/**
	 * Whether the table has created_at/updated_at columns.
	 *
	 * @since 2.0.0
	 * @var bool
	 */
	protected $has_timestamps = true;

	/**
	 * Columns included in keyword search.
	 *
	 * @since 2.0.0
	 * @var array
	 */
	protected $searchable = array();

	/**
	 * Attributes that fire transition hooks when changed, e.g. "status".
	 *
	 * @since 2.0.0
	 * @var array
	 */
	protected $transitionable = array();

	/**
	 * Meta type when the model has its own meta table, e.g. "sende_contact".
	 *
	 * @since 2.0.0
	 * @var string|false
	 */
	protected $meta_type = false;

	/**
	 * Current attribute values.
	 *
	 * @since 2.0.0
	 * @var array
	 */
	protected $attributes = array();

	/**
	 * Original attribute values as loaded from the database.
	 *
	 * @since 2.0.0
	 * @var array
	 */
	protected $original = array();

	/**
	 * Model constructor.
	 *
	 * @param array|object|int $attributes Attributes to fill the model with.
	 *
	 * @since 2.0.0
	 */
	public function __construct( $attributes = array() ) {
		$this->attributes = $this->columns;

		if ( is_numeric( $attributes ) ) {
			$found = static::find( $attributes );
			if ( $found ) {
				$this->attributes = $found->attributes;
				$this->original   = $found->original;
			}
			return;
		}

		$this->fill( $attributes );
	}

	/*
	|--------------------------------------------------------------------------
	| Attribute handling.
	|--------------------------------------------------------------------------
	*/

	/**
	 * Magic getter.
	 *
	 * @param string $key Attribute name.
	 *
	 * @since 2.0.0
	 * @return mixed
	 */
	public function __get( $key ) {
		return $this->get_attribute( $key );
	}

	/**
	 * Magic setter.
	 *
	 * @param string $key Attribute name.
	 * @param mixed  $value Attribute value.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function __set( $key, $value ) {
		$this->set_attribute( $key, $value );
	}

	/**
	 * Magic isset.
	 *
	 * @param string $key Attribute name.
	 *
	 * @since 2.0.0
	 * @return bool
	 */
	public function __isset( $key ) {
		return null !== $this->get_attribute( $key );
	}

	/**
	 * Get an attribute value through alias, accessor and cast.
	 *
	 * @param string $key Attribute name.
	 *
	 * @since 2.0.0
	 * @return mixed
	 */
	public function get_attribute( $key ) {
		$key      = isset( $this->aliases[ $key ] ) ? $this->aliases[ $key ] : $key;
		$accessor = 'get_' . $key . '_attribute';

		if ( method_exists( $this, $accessor ) ) {
			return $this->$accessor();
		}

		$value = isset( $this->attributes[ $key ] ) ? $this->attributes[ $key ] : null;

		return $this->cast( $key, $value );
	}

	/**
	 * Set an attribute value through alias, mutator and cast.
	 *
	 * @param string $key Attribute name.
	 * @param mixed  $value Attribute value.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function set_attribute( $key, $value ) {
		$key     = isset( $this->aliases[ $key ] ) ? $this->aliases[ $key ] : $key;
		$mutator = 'set_' . $key . '_attribute';

		if ( method_exists( $this, $mutator ) ) {
			$this->$mutator( $value );
			return;
		}

		if ( array_key_exists( $key, $this->columns ) ) {
			$this->attributes[ $key ] = $this->cast( $key, $value, 'set' );
		}
	}

	/**
	 * Cast a value based on the declared cast type.
	 *
	 * @param string $key Attribute name.
	 * @param mixed  $value Attribute value.
	 * @param string $direction Cast direction, "get" or "set".
	 *
	 * @since 2.0.0
	 * @return mixed
	 */
	protected function cast( $key, $value, $direction = 'get' ) {
		if ( null === $value || ! isset( $this->casts[ $key ] ) ) {
			return $value;
		}

		switch ( $this->casts[ $key ] ) {
			case 'int':
				return (int) $value;
			case 'float':
				return (float) $value;
			case 'bool':
				return 'set' === $direction ? (int) (bool) $value : (bool) $value;
			case 'json':
				if ( 'set' === $direction ) {
					return is_string( $value ) ? $value : wp_json_encode( $value );
				}
				return is_string( $value ) ? json_decode( $value, true ) : $value;
			case 'date':
			case 'datetime':
				if ( empty( $value ) || '0000-00-00 00:00:00' === $value ) {
					return null;
				}
				if ( 'set' === $direction && ! is_string( $value ) ) {
					$format = 'date' === $this->casts[ $key ] ? 'Y-m-d' : 'Y-m-d H:i:s';
					return gmdate( $format, is_numeric( $value ) ? $value : strtotime( $value ) );
				}
				return $value;
			default:
				return is_scalar( $value ) ? (string) $value : $value;
		}
	}

	/**
	 * Fill the model with an array of attributes.
	 *
	 * @param array|object $attributes Attributes to fill.
	 *
	 * @since 2.0.0
	 * @return $this
	 */
	public function fill( $attributes ) {
		if ( is_object( $attributes ) ) {
			$attributes = get_object_vars( $attributes );
		}

		if ( is_array( $attributes ) ) {
			foreach ( $attributes as $key => $value ) {
				$this->set_attribute( $key, $value );
			}
		}

		return $this;
	}

	/**
	 * Get the primary key value.
	 *
	 * @since 2.0.0
	 * @return int
	 */
	public function get_id() {
		return (int) ( isset( $this->attributes[ $this->primary_key ] ) ? $this->attributes[ $this->primary_key ] : 0 );
	}

	/**
	 * Whether the model exists in the database.
	 *
	 * @since 2.0.0
	 * @return bool
	 */
	public function exists() {
		return $this->get_id() > 0 && ! empty( $this->original );
	}

	/**
	 * Get the changed attributes.
	 *
	 * @since 2.0.0
	 * @return array
	 */
	public function get_dirty() {
		$dirty = array();
		foreach ( $this->attributes as $key => $value ) {
			if ( ! array_key_exists( $key, $this->original ) || $value !== $this->original[ $key ] ) {
				$dirty[ $key ] = $value;
			}
		}

		return $dirty;
	}

	/**
	 * Convert the model to an array.
	 *
	 * @since 2.0.0
	 * @return array
	 */
	public function to_array() {
		$data = array();
		foreach ( array_keys( $this->columns ) as $key ) {
			$data[ $key ] = $this->get_attribute( $key );
		}

		return $data;
	}

	/**
	 * Get the object type.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public function get_object_type() {
		return $this->object_type;
	}

	/**
	 * Get the cache group for the model.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public function get_cache_group() {
		return $this->table;
	}

	/**
	 * Get the full table name with prefix.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public function get_table() {
		global $wpdb;

		return $wpdb->prefix . $this->table;
	}

	/*
	|--------------------------------------------------------------------------
	| CRUD.
	|--------------------------------------------------------------------------
	*/

	/**
	 * Find a model by primary key.
	 *
	 * @param int $id Primary key value.
	 *
	 * @since 2.0.0
	 * @return static|null
	 */
	public static function find( $id ) {
		global $wpdb;

		$id = absint( $id );
		if ( empty( $id ) ) {
			return null;
		}

		$model = new static();
		$row   = wp_cache_get( $id, $model->get_cache_group() );

		if ( false === $row ) {
			$table = $model->get_table();
			$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE `{$model->primary_key}` = %d LIMIT 1", $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( empty( $row ) ) {
				return null;
			}
			wp_cache_set( $id, $row, $model->get_cache_group() );
		}

		$model->attributes = array_merge( $model->columns, get_object_vars( $row ) );
		$model->original   = $model->attributes;

		return $model;
	}

	/**
	 * Insert a new record and return the model.
	 *
	 * @param array $data Attributes to insert.
	 *
	 * @since 2.0.0
	 * @return static|\WP_Error
	 */
	public static function insert( $data ) {
		$model = new static( $data );
		$saved = $model->save();

		return is_wp_error( $saved ) ? $saved : $model;
	}

	/**
	 * Save the model, inserting or updating as needed.
	 *
	 * @since 2.0.0
	 * @return true|\WP_Error
	 */
	public function save() {
		global $wpdb;

		$error = $this->validate();
		if ( is_wp_error( $error ) ) {
			return $error;
		}

		$is_insert = ! $this->exists();

		if ( $this->has_timestamps ) {
			if ( $is_insert && empty( $this->attributes['created_at'] ) ) {
				$this->attributes['created_at'] = current_time( 'mysql' );
			}
			$this->attributes['updated_at'] = current_time( 'mysql' );
		}

		$data = wp_array_slice_assoc( $this->attributes, array_keys( $this->columns ) );
		unset( $data[ $this->primary_key ] );

		if ( $is_insert ) {
			/**
			 * Fires before an object is inserted.
			 *
			 * @param static $model The model object.
			 *
			 * @since 2.0.0
			 */
			do_action( "sende_pre_insert_{$this->object_type}", $this );

			$result = $wpdb->insert( $this->get_table(), $data ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			if ( false === $result ) {
				return new \WP_Error( 'db_insert_error', $wpdb->last_error ? $wpdb->last_error : __( 'Could not insert record into the database.', 'send-emails' ) );
			}
			$this->attributes[ $this->primary_key ] = (int) $wpdb->insert_id;

			/**
			 * Fires after an object is inserted.
			 *
			 * @param static $model The model object.
			 *
			 * @since 2.0.0
			 */
			do_action( "sende_inserted_{$this->object_type}", $this );
		} else {
			$dirty = array_intersect_key( $data, $this->get_dirty() );
			if ( empty( $dirty ) ) {
				return true;
			}

			/**
			 * Fires before an object is updated.
			 *
			 * @param static $model The model object.
			 * @param array  $dirty The changed columns.
			 *
			 * @since 2.0.0
			 */
			do_action( "sende_pre_update_{$this->object_type}", $this, $dirty );

			$result = $wpdb->update( $this->get_table(), $dirty, array( $this->primary_key => $this->get_id() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			if ( false === $result ) {
				return new \WP_Error( 'db_update_error', $wpdb->last_error ? $wpdb->last_error : __( 'Could not update record in the database.', 'send-emails' ) );
			}

			/**
			 * Fires after an object is updated.
			 *
			 * @param static $model The model object.
			 * @param array  $dirty The changed columns.
			 *
			 * @since 2.0.0
			 */
			do_action( "sende_updated_{$this->object_type}", $this, $dirty );

			$this->fire_transition_hooks();
		}

		$this->flush_cache();
		$this->original = $this->attributes;

		return true;
	}

	/**
	 * Delete the model from the database.
	 *
	 * @since 2.0.0
	 * @return bool
	 */
	public function delete() {
		global $wpdb;

		if ( ! $this->exists() ) {
			return false;
		}

		/**
		 * Fires before an object is deleted.
		 *
		 * @param static $model The model object.
		 *
		 * @since 2.0.0
		 */
		do_action( "sende_pre_delete_{$this->object_type}", $this );

		$deleted = (bool) $wpdb->delete( $this->get_table(), array( $this->primary_key => $this->get_id() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery

		if ( $deleted ) {
			if ( $this->meta_type ) {
				$meta_table = $wpdb->prefix . $this->meta_type . 'meta';
				$meta_ids   = $wpdb->get_col( $wpdb->prepare( "SELECT meta_id FROM $meta_table WHERE `{$this->meta_type}_id` = %d", $this->get_id() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				foreach ( $meta_ids as $meta_id ) {
					delete_metadata_by_mid( $this->meta_type, $meta_id );
				}
			}

			/**
			 * Fires after an object is deleted.
			 *
			 * @param static $model The model object.
			 *
			 * @since 2.0.0
			 */
			do_action( "sende_deleted_{$this->object_type}", $this );

			$this->flush_cache();
			$this->original = array();
		}

		return $deleted;
	}

	/**
	 * Validate the model before saving. Override in child classes.
	 *
	 * @since 2.0.0
	 * @return true|\WP_Error
	 */
	protected function validate() {
		return true;
	}

	/**
	 * Fire status transition hooks for transitionable attributes.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	protected function fire_transition_hooks() {
		foreach ( $this->transitionable as $attribute ) {
			$from = isset( $this->original[ $attribute ] ) ? $this->original[ $attribute ] : null;
			$to   = isset( $this->attributes[ $attribute ] ) ? $this->attributes[ $attribute ] : null;
			if ( $from !== $to ) {
				/**
				 * Fires when a transitionable attribute changes.
				 *
				 * @param static $model The model object.
				 * @param string $from Old value.
				 * @param string $to New value.
				 *
				 * @since 2.0.0
				 */
				do_action( "sende_{$this->object_type}_{$attribute}_transition", $this, $from, $to );
				do_action( "sende_{$this->object_type}_{$attribute}_{$to}", $this, $from );
			}
		}
	}

	/*
	|--------------------------------------------------------------------------
	| Caching.
	|--------------------------------------------------------------------------
	*/

	/**
	 * Flush the row and query cache for the model.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function flush_cache() {
		wp_cache_delete( $this->get_id(), $this->get_cache_group() );
		wp_cache_set_last_changed( $this->get_cache_group() );
	}

	/*
	|--------------------------------------------------------------------------
	| Query builder.
	|--------------------------------------------------------------------------
	*/

	/**
	 * Query models.
	 *
	 * Supported args: any column (equals or IN when array), "search", "include",
	 * "exclude", "orderby", "order", "per_page", "page", "offset", "fields".
	 *
	 * @param array $args Query arguments.
	 *
	 * @since 2.0.0
	 * @return static[]
	 */
	public static function results( $args = array() ) {
		$model = new static();
		$rows  = $model->run_query( $args, 'results' );

		return array_map(
			function ( $row ) {
				$instance             = new static();
				$instance->attributes = array_merge( $instance->columns, get_object_vars( $row ) );
				$instance->original   = $instance->attributes;
				return $instance;
			},
			$rows
		);
	}

	/**
	 * Alias for results().
	 *
	 * @param array $args Query arguments.
	 *
	 * @since 2.0.0
	 * @return static[]
	 */
	public static function query( $args = array() ) {
		return static::results( $args );
	}

	/**
	 * Count models matching the query.
	 *
	 * @param array $args Query arguments.
	 *
	 * @since 2.0.0
	 * @return int
	 */
	public static function count( $args = array() ) {
		$model = new static();

		return (int) $model->run_query( $args, 'count' );
	}

	/**
	 * Build and run a query against the model table.
	 *
	 * @param array  $args Query arguments.
	 * @param string $return_type Either "results" or "count".
	 *
	 * @since 2.0.0
	 * @return array|int
	 */
	protected function run_query( $args, $return_type = 'results' ) {
		global $wpdb;

		$defaults = array(
			'search'   => '',
			'include'  => array(),
			'exclude'  => array(),
			'orderby'  => $this->primary_key,
			'order'    => 'DESC',
			'per_page' => 20,
			'page'     => 1,
			'offset'   => null,
		);

		$args  = apply_filters( "sende_{$this->object_type}_query_args", wp_parse_args( $args, $defaults ) );
		$table = $this->get_table();
		$where = array( '1=1' );

		// Column filters.
		foreach ( array_keys( $this->columns ) as $column ) {
			if ( ! isset( $args[ $column ] ) || '' === $args[ $column ] ) {
				continue;
			}
			$value = $args[ $column ];
			if ( is_array( $value ) ) {
				$value   = array_map( 'esc_sql', $value );
				$in      = "'" . implode( "','", $value ) . "'";
				$where[] = "`$column` IN ($in)";
			} else {
				$where[] = $wpdb->prepare( "`$column` = %s", $value ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			}
		}

		// Keyword search.
		if ( ! empty( $args['search'] ) && ! empty( $this->searchable ) ) {
			$like    = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$clauses = array();
			foreach ( $this->searchable as $column ) {
				$clauses[] = $wpdb->prepare( "`$column` LIKE %s", $like ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			}
			$where[] = '(' . implode( ' OR ', $clauses ) . ')';
		}

		// Include/exclude.
		$include = wp_parse_id_list( $args['include'] );
		$exclude = wp_parse_id_list( $args['exclude'] );
		if ( ! empty( $include ) ) {
			$where[] = "`{$this->primary_key}` IN (" . implode( ',', $include ) . ')';
		}
		if ( ! empty( $exclude ) ) {
			$where[] = "`{$this->primary_key}` NOT IN (" . implode( ',', $exclude ) . ')';
		}

		// Extra SQL conditions supplied by trusted callers (already prepared,
		// never raw request input), e.g. the contacts tag filter.
		if ( ! empty( $args['where'] ) ) {
			foreach ( (array) $args['where'] as $condition ) {
				$where[] = '(' . $condition . ')';
			}
		}

		$where_sql = implode( ' AND ', $where );

		if ( 'count' === $return_type ) {
			$sql = "SELECT COUNT(*) FROM $table WHERE $where_sql";
		} else {
			// Order.
			$orderby = in_array( $args['orderby'], array_keys( $this->columns ), true ) ? $args['orderby'] : $this->primary_key;
			$order   = 'ASC' === strtoupper( $args['order'] ) ? 'ASC' : 'DESC';

			// Pagination.
			$per_page = (int) $args['per_page'];
			$limit    = '';
			if ( $per_page > 0 ) {
				$offset = null !== $args['offset'] ? absint( $args['offset'] ) : ( max( 1, absint( $args['page'] ) ) - 1 ) * $per_page;
				$limit  = " LIMIT $offset, $per_page";
			}

			$sql = "SELECT * FROM $table WHERE $where_sql ORDER BY `$orderby` $order" . $limit;
		}

		// Query cache keyed on the SQL and invalidated via last_changed.
		$last_changed = wp_cache_get_last_changed( $this->get_cache_group() );
		$cache_key    = 'query:' . md5( $sql ) . ':' . $last_changed;
		$cached       = wp_cache_get( $cache_key, $this->get_cache_group() );

		if ( false !== $cached ) {
			return $cached;
		}

		if ( 'count' === $return_type ) {
			$result = (int) $wpdb->get_var( $sql ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		} else {
			$result = (array) $wpdb->get_results( $sql ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		}

		wp_cache_set( $cache_key, $result, $this->get_cache_group() );

		return $result;
	}

	/*
	|--------------------------------------------------------------------------
	| Meta.
	|--------------------------------------------------------------------------
	*/

	/**
	 * Get meta value(s).
	 *
	 * @param string $key Meta key.
	 * @param bool   $single Whether to return a single value.
	 *
	 * @since 2.0.0
	 * @return mixed
	 */
	public function get_meta( $key, $single = true ) {
		if ( ! $this->meta_type || ! $this->exists() ) {
			return $single ? '' : array();
		}

		return get_metadata( $this->meta_type, $this->get_id(), $key, $single );
	}

	/**
	 * Update a meta value.
	 *
	 * @param string $key Meta key.
	 * @param mixed  $value Meta value.
	 *
	 * @since 2.0.0
	 * @return bool
	 */
	public function update_meta( $key, $value ) {
		if ( ! $this->meta_type || ! $this->exists() ) {
			return false;
		}

		if ( '' === $value || null === $value ) {
			return (bool) delete_metadata( $this->meta_type, $this->get_id(), $key );
		}

		return (bool) update_metadata( $this->meta_type, $this->get_id(), $key, $value );
	}

	/**
	 * Delete a meta value.
	 *
	 * @param string $key Meta key.
	 *
	 * @since 2.0.0
	 * @return bool
	 */
	public function delete_meta( $key ) {
		if ( ! $this->meta_type || ! $this->exists() ) {
			return false;
		}

		return (bool) delete_metadata( $this->meta_type, $this->get_id(), $key );
	}
}
