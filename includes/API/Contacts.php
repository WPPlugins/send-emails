<?php
/**
 * Contacts REST controller.
 *
 * @since 2.0.0
 * @package SendEmails\API
 */

namespace SendEmails\API;

use SendEmails\Integrations\FormIntegration;
use SendEmails\Models\Contact;
use SendEmails\Models\Tag;

defined( 'ABSPATH' ) || exit;

/**
 * Class Contacts.
 *
 * CRUD for contacts backed by the Contact model, plus batched CSV
 * import/export.
 *
 * @since 2.0.0
 */
class Contacts extends Controller {

	/**
	 * Route base.
	 *
	 * @var string
	 */
	protected $rest_base = 'contacts';

	/**
	 * Rows processed per import request. The client keeps calling the
	 * process endpoint until the file is done, so a batch only has to fit
	 * comfortably in one request.
	 *
	 * @since 2.5.0
	 */
	const IMPORT_BATCH_SIZE = 100;

	/**
	 * Contacts returned per export request (the client concatenates the
	 * pages into one file).
	 *
	 * @since 2.5.0
	 */
	const EXPORT_BATCH_SIZE = 500;

	/**
	 * Register routes.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base,
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_items' ),
					'permission_callback' => array( $this, 'get_items_permissions_check' ),
					'args'                => $this->get_collection_params(),
				),
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_item' ),
					'permission_callback' => array( $this, 'create_item_permissions_check' ),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/(?P<id>[\d]+)',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_item' ),
					'permission_callback' => array( $this, 'get_item_permissions_check' ),
				),
				array(
					'methods'             => \WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_item' ),
					'permission_callback' => array( $this, 'update_item_permissions_check' ),
				),
				array(
					'methods'             => \WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_item' ),
					'permission_callback' => array( $this, 'delete_item_permissions_check' ),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/engagement',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'engagement_summary' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/(?P<id>[\d]+)/reactivate',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'reactivate' ),
				'permission_callback' => array( $this, 'update_item_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/bulk-delete',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'bulk_delete' ),
				'permission_callback' => array( $this, 'delete_item_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/import',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'import_upload' ),
				'permission_callback' => array( $this, 'create_item_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/import/process',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'import_process' ),
				'permission_callback' => array( $this, 'create_item_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/export',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'export_items' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
				'args'                => array(
					'page'       => array( 'type' => 'integer' ),
					'status'     => array( 'type' => 'string' ),
					'engagement' => array( 'type' => 'string' ),
					'tag_id'     => array( 'type' => 'integer' ),
					'search'     => array( 'type' => 'string' ),
				),
			)
		);
	}

	/**
	 * Get a paginated collection of contacts.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.0.0
	 * @return \WP_REST_Response
	 */
	public function get_items( $request ) {
		$args = array(
			'search'     => $request['search'],
			'status'     => $request['status'],
			'source'     => $request['source'],
			'engagement' => $request['engagement'] ? sanitize_key( $request['engagement'] ) : '',
			'orderby'    => $request['orderby'] ? $request['orderby'] : 'id',
			'order'      => $request['order'] ? $request['order'] : 'DESC',
			'per_page'   => $request['per_page'] ? (int) $request['per_page'] : 20,
			'page'       => $request['page'] ? (int) $request['page'] : 1,
			'where'      => $this->tag_condition( $request['tag_id'] ),
		);

		$contacts = Contact::results( $args );
		$total    = Contact::count( $args );

		$items = array();
		foreach ( $contacts as $contact ) {
			$items[] = $this->prepare_item( $contact );
		}

		$response = rest_ensure_response( $items );
		$response->header( 'X-WP-Total', (string) $total );
		$response->header( 'X-WP-TotalPages', (string) ceil( $total / max( 1, $args['per_page'] ) ) );

		return $response;
	}

	/**
	 * SQL condition limiting contacts to one tag (empty when no tag given).
	 *
	 * @param mixed $tag_id Tag ID from the request.
	 *
	 * @since 2.8.0
	 * @return string[]
	 */
	protected function tag_condition( $tag_id ) {
		global $wpdb;

		$tag_id = absint( $tag_id );
		if ( ! $tag_id ) {
			return array();
		}

		return array( $wpdb->prepare( "id IN ( SELECT contact_id FROM {$wpdb->prefix}sende_contact_tags WHERE tag_id = %d )", $tag_id ) );
	}

	/**
	 * Subscribed contacts per engagement level, for the dashboard.
	 *
	 * @since 2.8.0
	 * @return \WP_REST_Response
	 */
	public function engagement_summary() {
		$counts = array();
		foreach ( array_keys( \SendEmails\Emails\Engagement::get_levels() ) as $level ) {
			$counts[ $level ] = Contact::count(
				array(
					'status'     => 'subscribed',
					'engagement' => $level,
				)
			);
		}

		return rest_ensure_response(
			array(
				'counts'         => $counts,
				'sunset_enabled' => \SendEmails\Emails\Engagement::is_sunset_enabled(),
				'threshold'      => \SendEmails\Emails\Engagement::get_threshold(),
				'measurable'     => \SendEmails\Emails\Engagement::is_measurable(),
			)
		);
	}

	/**
	 * Reactivate an inactive contact: reset its unengaged streak so campaigns
	 * include it again until it misses another N emails in a row.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.8.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function reactivate( $request ) {
		$contact = Contact::find( (int) $request['id'] );

		if ( ! $contact ) {
			return new \WP_Error( 'not_found', __( 'Contact not found.', 'send-emails' ), array( 'status' => 404 ) );
		}

		\SendEmails\Emails\Engagement::reactivate( $contact->get_id() );

		return rest_ensure_response( $this->prepare_item( Contact::find( $contact->get_id() ) ) );
	}

	/**
	 * Get a single contact.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.0.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_item( $request ) {
		$contact = Contact::find( (int) $request['id'] );

		if ( ! $contact ) {
			return new \WP_Error( 'not_found', __( 'Contact not found.', 'send-emails' ), array( 'status' => 404 ) );
		}

		return rest_ensure_response( $this->prepare_item( $contact ) );
	}

	/**
	 * Create a contact.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.0.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function create_item( $request ) {
		$contact = new Contact( $this->sanitize_input( $request ) );
		$saved   = $contact->save();

		if ( is_wp_error( $saved ) ) {
			$saved->add_data( array( 'status' => 400 ) );
			return $saved;
		}

		if ( null !== $request['tag_ids'] ) {
			$contact->set_tag_ids( (array) $request['tag_ids'] );
		}

		/**
		 * Fires after a contact is created or updated through the REST API.
		 *
		 * Extension point: Pro stores its custom contact fields from the
		 * request here.
		 *
		 * @param Contact          $contact The contact.
		 * @param \WP_REST_Request $request The request.
		 *
		 * @since 2.5.0
		 */
		do_action( 'sende_rest_contact_saved', $contact, $request );

		return rest_ensure_response( $this->prepare_item( $contact ) );
	}

	/**
	 * Update a contact.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.0.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function update_item( $request ) {
		$contact = Contact::find( (int) $request['id'] );

		if ( ! $contact ) {
			return new \WP_Error( 'not_found', __( 'Contact not found.', 'send-emails' ), array( 'status' => 404 ) );
		}

		$contact->fill( $this->sanitize_input( $request ) );
		$saved = $contact->save();

		if ( is_wp_error( $saved ) ) {
			$saved->add_data( array( 'status' => 400 ) );
			return $saved;
		}

		if ( null !== $request['tag_ids'] ) {
			$contact->set_tag_ids( (array) $request['tag_ids'] );
		}

		/** This action is documented in includes/API/Contacts.php */
		do_action( 'sende_rest_contact_saved', $contact, $request );

		return rest_ensure_response( $this->prepare_item( $contact ) );
	}

	/**
	 * Delete a contact.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.0.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function delete_item( $request ) {
		$contact = Contact::find( (int) $request['id'] );

		if ( ! $contact ) {
			return new \WP_Error( 'not_found', __( 'Contact not found.', 'send-emails' ), array( 'status' => 404 ) );
		}

		$contact->set_tag_ids( array() );

		return rest_ensure_response( array( 'deleted' => $contact->delete() ) );
	}

	/**
	 * Bulk delete contacts.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.0.0
	 * @return \WP_REST_Response
	 */
	public function bulk_delete( $request ) {
		$ids     = wp_parse_id_list( (array) $request['ids'] );
		$deleted = 0;

		foreach ( $ids as $id ) {
			$contact = Contact::find( $id );
			if ( $contact ) {
				$contact->set_tag_ids( array() );
				if ( $contact->delete() ) {
					++$deleted;
				}
			}
		}

		return rest_ensure_response( array( 'deleted' => $deleted ) );
	}

	/**
	 * Accept a CSV upload and start an import session.
	 *
	 * Stores the file in a private uploads subdirectory, reads the header
	 * row, counts the data rows and guesses a column mapping. The actual
	 * rows are inserted by repeated calls to the process endpoint so large
	 * files never hit a request timeout.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.5.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function import_upload( $request ) {
		$files = $request->get_file_params();
		$file  = isset( $files['file'] ) ? $files['file'] : null;

		if ( empty( $file['tmp_name'] ) || ! empty( $file['error'] ) ) {
			return new \WP_Error( 'import_no_file', __( 'Please upload a CSV file.', 'send-emails' ), array( 'status' => 400 ) );
		}

		if ( ! preg_match( '/\.(csv|txt)$/i', (string) $file['name'] ) ) {
			return new \WP_Error( 'import_invalid_type', __( 'Only .csv files can be imported.', 'send-emails' ), array( 'status' => 400 ) );
		}

		$handle = fopen( $file['tmp_name'], 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		if ( ! $handle ) {
			return new \WP_Error( 'import_unreadable', __( 'The uploaded file could not be read.', 'send-emails' ), array( 'status' => 400 ) );
		}

		$columns = fgetcsv( $handle );
		if ( is_array( $columns ) && isset( $columns[0] ) ) {
			// Strip a UTF-8 BOM from the first header cell.
			$columns[0] = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $columns[0] );
		}

		if ( empty( $columns ) || '' === implode( '', array_map( 'strval', $columns ) ) ) {
			fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
			return new \WP_Error( 'import_no_header', __( 'The CSV file must start with a header row of column names.', 'send-emails' ), array( 'status' => 400 ) );
		}

		$data_offset = ftell( $handle );
		$total       = 0;
		$row         = fgetcsv( $handle );
		while ( false !== $row && null !== $row ) {
			if ( self::row_has_data( $row ) ) {
				++$total;
			}
			$row = fgetcsv( $handle );
		}
		fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

		if ( 0 === $total ) {
			return new \WP_Error( 'import_empty', __( 'The CSV file contains no contact rows.', 'send-emails' ), array( 'status' => 400 ) );
		}

		$dir = self::get_import_dir();
		if ( ! wp_mkdir_p( $dir ) ) {
			return new \WP_Error( 'import_no_dir', __( 'The import directory could not be created.', 'send-emails' ), array( 'status' => 500 ) );
		}
		if ( ! file_exists( $dir . '/index.php' ) ) {
			file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}

		$this->cleanup_stale_imports();

		$key  = strtolower( wp_generate_password( 16, false, false ) );
		$path = $dir . '/' . $key . '.csv';

		if ( ! move_uploaded_file( $file['tmp_name'], $path ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_move_uploaded_file
			return new \WP_Error( 'import_move_failed', __( 'The uploaded file could not be stored.', 'send-emails' ), array( 'status' => 500 ) );
		}

		$columns = array_map( 'sanitize_text_field', array_map( 'strval', $columns ) );

		$state = array(
			'file'      => $path,
			'total'     => $total,
			'offset'    => $data_offset,
			'processed' => 0,
			'imported'  => 0,
			'updated'   => 0,
			'skipped'   => 0,
			'failed'    => 0,
			'created'   => time(),
		);
		// Never autoloaded: import state is only needed by the import
		// endpoints themselves.
		add_option( 'sende_import_' . $key, $state, '', false );

		return rest_ensure_response(
			array(
				'key'     => $key,
				'columns' => $columns,
				'mapping' => $this->guess_mapping( $columns ),
				'fields'  => self::get_importable_fields(),
				'total'   => $total,
			)
		);
	}

	/**
	 * Process the next batch of an import session.
	 *
	 * The client calls this endpoint in a loop until `done` is true, which
	 * keeps every request small (IMPORT_BATCH_SIZE rows) regardless of the
	 * file size.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.5.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function import_process( $request ) {
		$key    = sanitize_key( $request['key'] );
		$option = 'sende_import_' . $key;
		$state  = get_option( $option );

		if ( empty( $state['file'] ) || ! file_exists( $state['file'] ) ) {
			return new \WP_Error( 'import_not_found', __( 'The import session has expired. Please upload the file again.', 'send-emails' ), array( 'status' => 404 ) );
		}

		$fields  = self::get_importable_fields();
		$mapping = array();
		foreach ( (array) $request['mapping'] as $field => $index ) {
			if ( isset( $fields[ $field ] ) && is_numeric( $index ) ) {
				$mapping[ $field ] = (int) $index;
			}
		}

		if ( ! isset( $mapping['email'] ) ) {
			return new \WP_Error( 'import_no_email', __( 'Map a column to the Email field to import contacts.', 'send-emails' ), array( 'status' => 400 ) );
		}

		$update_existing = ! empty( $request['update_existing'] );
		$default_status  = array_key_exists( (string) $request['status'], Contact::get_statuses() ) ? (string) $request['status'] : 'subscribed';
		$base_tag_ids    = $this->find_or_create_tags( (array) $request['tag_names'] );

		$handle = fopen( $state['file'], 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		if ( ! $handle ) {
			return new \WP_Error( 'import_unreadable', __( 'The import file could not be read.', 'send-emails' ), array( 'status' => 500 ) );
		}
		fseek( $handle, (int) $state['offset'] );

		$batch = 0;
		while ( $batch < self::IMPORT_BATCH_SIZE ) {
			$row = fgetcsv( $handle );
			if ( false === $row || null === $row ) {
				break;
			}
			if ( ! self::row_has_data( $row ) ) {
				continue;
			}

			++$batch;
			++$state['processed'];
			$result = $this->import_row( $row, $mapping, $default_status, $update_existing, $base_tag_ids );
			++$state[ $result ];
		}

		$state['offset'] = ftell( $handle );
		fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

		// The loop only ends short of a full batch at the end of the file.
		$done = $batch < self::IMPORT_BATCH_SIZE;

		if ( $done ) {
			wp_delete_file( $state['file'] );
			delete_option( $option );
		} else {
			update_option( $option, $state, false );
		}

		return rest_ensure_response(
			array(
				'done'      => $done,
				'total'     => (int) $state['total'],
				'processed' => min( (int) $state['processed'], (int) $state['total'] ),
				'imported'  => (int) $state['imported'],
				'updated'   => (int) $state['updated'],
				'skipped'   => (int) $state['skipped'],
				'failed'    => (int) $state['failed'],
			)
		);
	}

	/**
	 * Export contacts as CSV, one page per request.
	 *
	 * Returns a CSV chunk (the first page includes the header row) plus
	 * paging info; the client concatenates the chunks and saves the file.
	 * Honors the same status/search filters as the collection route.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.5.0
	 * @return \WP_REST_Response
	 */
	public function export_items( $request ) {
		global $wpdb;

		$page = max( 1, (int) $request['page'] );
		$args = array(
			'search'     => $request['search'],
			'status'     => $request['status'],
			'engagement' => $request['engagement'] ? sanitize_key( $request['engagement'] ) : '',
			'orderby'    => 'id',
			'order'      => 'ASC',
			'per_page'   => self::EXPORT_BATCH_SIZE,
			'page'       => $page,
			'where'      => $this->tag_condition( $request['tag_id'] ),
		);

		$total       = Contact::count( $args );
		$total_pages = (int) ceil( $total / self::EXPORT_BATCH_SIZE );
		$contacts    = $total > 0 ? Contact::results( $args ) : array();

		// Tag names for the whole page in one query.
		$contact_tags = array();
		if ( ! empty( $contacts ) ) {
			$ids = implode(
				',',
				array_map(
					function ( Contact $contact ) {
						return absint( $contact->get_id() );
					},
					$contacts
				)
			);
			$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- IDs are absint()ed above.
				"SELECT ct.contact_id, t.name FROM {$wpdb->prefix}sende_contact_tags ct INNER JOIN {$wpdb->prefix}sende_tags t ON t.id = ct.tag_id WHERE ct.contact_id IN ( {$ids} ) ORDER BY t.name ASC"
			);
			foreach ( $rows as $row ) {
				$contact_tags[ (int) $row->contact_id ][] = $row->name;
			}
		}

		$columns = array( 'email', 'first_name', 'last_name', 'phone', 'company', 'job_title', 'website', 'country', 'date_of_birth', 'status', 'source', 'notes', 'tags', 'engagement', 'last_opened_at', 'last_clicked_at', 'created_at' );

		$buffer = fopen( 'php://temp', 'w+' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		if ( 1 === $page ) {
			fputcsv( $buffer, $columns );
		}

		foreach ( $contacts as $contact ) {
			$row = array();
			foreach ( $columns as $column ) {
				if ( 'tags' === $column ) {
					$value = isset( $contact_tags[ $contact->id ] ) ? implode( ' | ', $contact_tags[ $contact->id ] ) : '';
				} else {
					$value = (string) $contact->$column;
				}
				$row[] = $this->escape_csv_cell( $value );
			}
			fputcsv( $buffer, $row );
		}

		rewind( $buffer );
		$csv = stream_get_contents( $buffer );
		fclose( $buffer ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

		return rest_ensure_response(
			array(
				'page'        => $page,
				'total_pages' => $total_pages,
				'total'       => $total,
				'done'        => $page >= $total_pages,
				'csv'         => $csv,
			)
		);
	}

	/**
	 * Whether a CSV row has any non-empty cell (fgetcsv gives blank lines
	 * as a single null cell).
	 *
	 * @param array $row CSV row.
	 *
	 * @since 2.5.0
	 * @return bool
	 */
	protected static function row_has_data( $row ) {
		foreach ( $row as $cell ) {
			if ( null !== $cell && '' !== trim( (string) $cell ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * The private directory import files are stored in.
	 *
	 * @since 2.5.0
	 * @return string
	 */
	protected static function get_import_dir() {
		$uploads = wp_upload_dir();

		return trailingslashit( $uploads['basedir'] ) . 'sende-imports';
	}

	/**
	 * Contact fields offered in the import mapping UI.
	 *
	 * @since 2.5.0
	 * @return array
	 */
	public static function get_importable_fields() {
		return array_merge(
			FormIntegration::get_mappable_fields(),
			array(
				'job_title'     => __( 'Job title', 'send-emails' ),
				'date_of_birth' => __( 'Date of birth', 'send-emails' ),
				'status'        => __( 'Subscription status', 'send-emails' ),
				'notes'         => __( 'Notes', 'send-emails' ),
				'tags'          => __( 'Tags', 'send-emails' ),
			)
		);
	}

	/**
	 * Guess which CSV column belongs to which contact field by header name.
	 *
	 * @param array $columns CSV header names.
	 *
	 * @since 2.5.0
	 * @return array Contact field => column index.
	 */
	protected function guess_mapping( $columns ) {
		$patterns = array(
			'email'         => '/e.?mail/i',
			'first_name'    => '/first.?name|fname|vorname/i',
			'last_name'     => '/last.?name|lname|surname|nachname/i',
			'phone'         => '/phone|tel|mobile/i',
			'company'       => '/company|organi[sz]ation|business/i',
			'job_title'     => '/job.?title|position|role/i',
			'website'       => '/website|site.?url|homepage/i',
			'country'       => '/country/i',
			'date_of_birth' => '/birth|dob/i',
			'status'        => '/status|subscri/i',
			'notes'         => '/^notes?$/i',
			'tags'          => '/^tags?$/i',
		);

		$mapping = array();
		$used    = array();

		foreach ( $patterns as $field => $pattern ) {
			foreach ( $columns as $index => $column ) {
				if ( ! in_array( $index, $used, true ) && preg_match( $pattern, (string) $column ) ) {
					$mapping[ $field ] = $index;
					$used[]            = $index;
					break;
				}
			}
		}

		return $mapping;
	}

	/**
	 * Import one CSV row as a contact.
	 *
	 * Follows the same dedupe rules as the form integrations: existing
	 * contacts are never duplicated, only empty fields are filled and the
	 * subscription status of an existing contact is never changed.
	 *
	 * @param array  $row CSV row values.
	 * @param array  $mapping Contact field => column index.
	 * @param string $default_status Status for new contacts.
	 * @param bool   $update_existing Whether to update existing contacts.
	 * @param int[]  $base_tag_ids Tags appended to every imported contact.
	 *
	 * @since 2.5.0
	 * @return string One of imported|updated|skipped|failed.
	 */
	protected function import_row( $row, $mapping, $default_status, $update_existing, $base_tag_ids ) {
		$sanitizers = array(
			'email'         => 'sanitize_email',
			'first_name'    => 'sanitize_text_field',
			'last_name'     => 'sanitize_text_field',
			'phone'         => 'sanitize_text_field',
			'company'       => 'sanitize_text_field',
			'job_title'     => 'sanitize_text_field',
			'website'       => 'esc_url_raw',
			'country'       => 'sanitize_text_field',
			'date_of_birth' => 'sanitize_text_field',
			'status'        => 'sanitize_key',
			'notes'         => 'sanitize_textarea_field',
		);

		$values = array();
		foreach ( $mapping as $field => $index ) {
			$values[ $field ] = isset( $row[ $index ] ) ? trim( (string) $row[ $index ] ) : '';
		}

		$email = sanitize_email( $values['email'] );
		if ( ! is_email( $email ) ) {
			return 'failed';
		}

		$tag_ids = $base_tag_ids;
		if ( ! empty( $values['tags'] ) ) {
			$tag_ids = array_merge( $tag_ids, $this->find_or_create_tags( preg_split( '/[|,;]+/', $values['tags'] ) ) );
		}
		unset( $values['tags'], $values['email'] );

		$data = array();
		foreach ( $values as $field => $value ) {
			if ( '' !== $value && isset( $sanitizers[ $field ] ) ) {
				$data[ $field ] = call_user_func( $sanitizers[ $field ], $value );
			}
		}

		if ( isset( $data['date_of_birth'] ) ) {
			$timestamp = strtotime( $data['date_of_birth'] );
			if ( $timestamp ) {
				$data['date_of_birth'] = gmdate( 'Y-m-d', $timestamp );
			} else {
				unset( $data['date_of_birth'] );
			}
		}

		if ( isset( $data['status'] ) && ! array_key_exists( $data['status'], Contact::get_statuses() ) ) {
			unset( $data['status'] );
		}

		$contact = Contact::find_by_email( $email );

		if ( $contact ) {
			if ( ! $update_existing ) {
				return 'skipped';
			}

			// Never flip the subscription status of an existing contact
			// from a file — unsubscribes must stay unsubscribed.
			unset( $data['status'] );

			foreach ( $data as $field => $value ) {
				if ( empty( $contact->$field ) ) {
					$contact->$field = $value;
				}
			}
			$contact->save();

			if ( ! empty( $tag_ids ) ) {
				$contact->set_tag_ids( array_merge( $contact->get_tag_ids(), $tag_ids ) );
			}

			return 'updated';
		}

		$data['email']  = $email;
		$data['source'] = 'import';
		if ( empty( $data['status'] ) ) {
			$data['status'] = $default_status;
		}

		$contact = Contact::insert( $data );
		if ( is_wp_error( $contact ) ) {
			return 'failed';
		}

		if ( ! empty( $tag_ids ) ) {
			$contact->set_tag_ids( $tag_ids );
		}

		return 'imported';
	}

	/**
	 * Resolve tag names to IDs, creating missing tags.
	 *
	 * @param string[] $names Tag names.
	 *
	 * @since 2.5.0
	 * @return int[]
	 */
	protected function find_or_create_tags( $names ) {
		$ids = array();

		foreach ( $names as $name ) {
			$name = trim( sanitize_text_field( (string) $name ) );
			if ( '' === $name || '' === sanitize_title( $name ) ) {
				continue;
			}

			$tag = Tag::find_by_slug( sanitize_title( $name ) );
			if ( ! $tag ) {
				$tag = Tag::insert( array( 'name' => $name ) );
				if ( is_wp_error( $tag ) ) {
					continue;
				}
			}

			$ids[] = $tag->get_id();
		}

		return array_values( array_unique( $ids ) );
	}

	/**
	 * Neutralize spreadsheet formula injection in a CSV cell.
	 *
	 * @param string $value Cell value.
	 *
	 * @since 2.5.0
	 * @return string
	 */
	protected function escape_csv_cell( $value ) {
		if ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@' ), true ) ) {
			return "'" . $value;
		}

		return $value;
	}

	/**
	 * Delete import files and state older than a day.
	 *
	 * @since 2.5.0
	 * @return void
	 */
	protected function cleanup_stale_imports() {
		global $wpdb;

		$names = $wpdb->get_col( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE 'sende\\_import\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		foreach ( $names as $name ) {
			$state = get_option( $name );
			if ( ! empty( $state['created'] ) && ( time() - (int) $state['created'] ) < DAY_IN_SECONDS ) {
				continue;
			}
			if ( ! empty( $state['file'] ) && file_exists( $state['file'] ) ) {
				wp_delete_file( $state['file'] );
			}
			delete_option( $name );
		}
	}

	/**
	 * Sanitize writable fields from a request.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.0.0
	 * @return array
	 */
	protected function sanitize_input( $request ) {
		$fields = array(
			'email'         => 'sanitize_email',
			'first_name'    => 'sanitize_text_field',
			'last_name'     => 'sanitize_text_field',
			'phone'         => 'sanitize_text_field',
			'company'       => 'sanitize_text_field',
			'job_title'     => 'sanitize_text_field',
			'website'       => 'esc_url_raw',
			'country'       => 'sanitize_text_field',
			'date_of_birth' => 'sanitize_text_field',
			'status'        => 'sanitize_key',
			'source'        => 'sanitize_text_field',
			'notes'         => 'sanitize_textarea_field',
		);

		$data = array();
		foreach ( $fields as $field => $sanitizer ) {
			if ( null !== $request[ $field ] ) {
				$data[ $field ] = call_user_func( $sanitizer, $request[ $field ] );
			}
		}

		return $data;
	}

	/**
	 * Prepare a contact for the response.
	 *
	 * @param Contact $contact The contact.
	 *
	 * @since 2.0.0
	 * @return array
	 */
	protected function prepare_item( $contact ) {
		$data            = $contact->to_array();
		$data['tag_ids'] = $contact->get_tag_ids();
		$data['tags']    = array_map(
			function ( Tag $tag ) {
				return array(
					'id'   => $tag->id,
					'name' => $tag->name,
					'slug' => $tag->slug,
				);
			},
			$contact->get_tags()
		);

		/**
		 * Filter the contact REST response data.
		 *
		 * @param array   $data The response data.
		 * @param Contact $contact The contact.
		 *
		 * @since 2.0.0
		 */
		return apply_filters( 'sende_rest_prepare_contact', $data, $contact );
	}

	/**
	 * Collection params.
	 *
	 * @since 2.0.0
	 * @return array
	 */
	public function get_collection_params() {
		return array(
			'search'   => array( 'type' => 'string' ),
			'status'   => array( 'type' => 'string' ),
			'source'   => array( 'type' => 'string' ),
			'orderby'  => array( 'type' => 'string' ),
			'order'    => array( 'type' => 'string' ),
			'per_page' => array( 'type' => 'integer' ),
			'page'     => array( 'type' => 'integer' ),
		);
	}
}
