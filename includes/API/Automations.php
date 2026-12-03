<?php
/**
 * Automations REST controller.
 *
 * @since 2.4.0
 * @package SendEmails\API
 */

namespace SendEmails\API;

use SendEmails\Models\Automation;
use SendEmails\Models\AutomationRun;
use SendEmails\Models\Contact;

defined( 'ABSPATH' ) || exit;

/**
 * Class Automations.
 *
 * CRUD for automations plus the per-automation run log.
 *
 * @since 2.4.0
 */
class Automations extends Controller {

	/**
	 * Route base.
	 *
	 * @var string
	 */
	protected $rest_base = 'automations';

	/**
	 * Register routes.
	 *
	 * @since 2.4.0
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
			'/' . $this->rest_base . '/bulk-delete',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'bulk_delete' ),
				'permission_callback' => array( $this, 'delete_item_permissions_check' ),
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
			'/' . $this->rest_base . '/(?P<id>[\d]+)/runs',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_runs' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/(?P<id>[\d]+)/stats',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_stats' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
			)
		);
	}

	/**
	 * Run statistics for the builder: totals per status, per-step counts of
	 * contacts parked (waiting), failed or exited there, and emails sent.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.9.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_stats( $request ) {
		global $wpdb;

		$automation = Automation::find( (int) $request['id'] );
		if ( ! $automation ) {
			return new \WP_Error( 'not_found', __( 'Automation not found.', 'send-emails' ), array( 'status' => 404 ) );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT current_step, status, COUNT(*) AS total FROM {$wpdb->prefix}sende_automation_runs WHERE automation_id = %d GROUP BY current_step, status",
				$automation->id
			)
		);

		$totals = array_fill_keys( array_keys( AutomationRun::get_statuses() ), 0 );
		$steps  = array();
		foreach ( (array) $rows as $row ) {
			$status = (string) $row->status;
			$count  = (int) $row->total;

			$totals[ $status ] = ( isset( $totals[ $status ] ) ? $totals[ $status ] : 0 ) + $count;

			if ( in_array( $status, array( 'waiting', 'failed', 'exited' ), true ) ) {
				// Waiting runs point at the step after the wait; report them on the wait itself.
				$index = 'waiting' === $status ? max( 0, (int) $row->current_step - 1 ) : (int) $row->current_step;
				if ( ! isset( $steps[ $index ] ) ) {
					$steps[ $index ] = array(
						'waiting' => 0,
						'failed'  => 0,
						'exited'  => 0,
					);
				}
				$steps[ $index ][ $status ] += $count;
			}
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$emails = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->prefix}sende_emails WHERE automation_id = %d AND status IN ('sent','opened','clicked')",
				$automation->id
			)
		);

		return rest_ensure_response(
			array(
				'total'  => array_sum( $totals ),
				'totals' => $totals,
				'steps'  => (object) $steps,
				'emails' => $emails,
			)
		);
	}

	/**
	 * Get a paginated collection of automations.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.4.0
	 * @return \WP_REST_Response
	 */
	public function get_items( $request ) {
		$args = array(
			'search'       => $request['search'],
			'status'       => $request['status'],
			'trigger_type' => $request['trigger'],
			'orderby'      => $request['orderby'] ? $request['orderby'] : 'id',
			'order'        => $request['order'] ? $request['order'] : 'DESC',
			'per_page'     => $request['per_page'] ? (int) $request['per_page'] : 20,
			'page'         => $request['page'] ? (int) $request['page'] : 1,
		);

		$automations = Automation::results( $args );
		$total       = Automation::count( $args );

		$items = array();
		foreach ( $automations as $automation ) {
			$items[] = $this->prepare_item( $automation );
		}

		$response = rest_ensure_response( $items );
		$response->header( 'X-WP-Total', (string) $total );
		$response->header( 'X-WP-TotalPages', (string) ceil( $total / max( 1, $args['per_page'] ) ) );

		return $response;
	}

	/**
	 * Get a single automation.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.4.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_item( $request ) {
		$automation = Automation::find( (int) $request['id'] );

		if ( ! $automation ) {
			return new \WP_Error( 'not_found', __( 'Automation not found.', 'send-emails' ), array( 'status' => 404 ) );
		}

		return rest_ensure_response( $this->prepare_item( $automation ) );
	}

	/**
	 * Create an automation.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.4.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function create_item( $request ) {
		$automation = new Automation( $this->sanitize_input( $request ) );
		$saved      = $automation->save();

		if ( is_wp_error( $saved ) ) {
			$saved->add_data( array( 'status' => 400 ) );
			return $saved;
		}

		return rest_ensure_response( $this->prepare_item( $automation ) );
	}

	/**
	 * Update an automation.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.4.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function update_item( $request ) {
		$automation = Automation::find( (int) $request['id'] );

		if ( ! $automation ) {
			return new \WP_Error( 'not_found', __( 'Automation not found.', 'send-emails' ), array( 'status' => 404 ) );
		}

		$automation->fill( $this->sanitize_input( $request ) );
		$saved = $automation->save();

		if ( is_wp_error( $saved ) ) {
			$saved->add_data( array( 'status' => 400 ) );
			return $saved;
		}

		return rest_ensure_response( $this->prepare_item( $automation ) );
	}

	/**
	 * Delete an automation and its runs.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.4.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function delete_item( $request ) {
		$automation = Automation::find( (int) $request['id'] );

		if ( ! $automation ) {
			return new \WP_Error( 'not_found', __( 'Automation not found.', 'send-emails' ), array( 'status' => 404 ) );
		}

		$this->delete_runs( $automation->id );

		return rest_ensure_response( array( 'deleted' => $automation->delete() ) );
	}

	/**
	 * Bulk delete automations.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.4.0
	 * @return \WP_REST_Response
	 */
	public function bulk_delete( $request ) {
		$ids     = wp_parse_id_list( (array) $request['ids'] );
		$deleted = 0;

		foreach ( $ids as $id ) {
			$automation = Automation::find( $id );
			if ( $automation ) {
				$this->delete_runs( $automation->id );
				if ( $automation->delete() ) {
					++$deleted;
				}
			}
		}

		return rest_ensure_response( array( 'deleted' => $deleted ) );
	}

	/**
	 * Get the run log of an automation.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.4.0
	 * @return \WP_REST_Response
	 */
	public function get_runs( $request ) {
		$args = array(
			'automation_id' => (int) $request['id'],
			'orderby'       => 'id',
			'order'         => 'DESC',
			'per_page'      => $request['per_page'] ? (int) $request['per_page'] : 20,
			'page'          => $request['page'] ? (int) $request['page'] : 1,
		);

		$runs  = AutomationRun::results( $args );
		$total = AutomationRun::count( $args );

		$items = array();
		foreach ( $runs as $run ) {
			$contact = Contact::find( $run->contact_id );
			$items[] = array(
				'id'           => $run->id,
				'contact'      => $contact ? $contact->email : '#' . $run->contact_id,
				'current_step' => $run->current_step,
				'status'       => $run->status,
				'error'        => $run->error,
				'next_run_at'  => $run->next_run_at,
				'created_at'   => $run->created_at,
			);
		}

		$response = rest_ensure_response( $items );
		$response->header( 'X-WP-Total', (string) $total );
		$response->header( 'X-WP-TotalPages', (string) ceil( $total / max( 1, $args['per_page'] ) ) );

		return $response;
	}

	/**
	 * Delete all runs of an automation.
	 *
	 * @param int $automation_id The automation ID.
	 *
	 * @since 2.4.0
	 * @return void
	 */
	protected function delete_runs( $automation_id ) {
		global $wpdb;

		$wpdb->delete( $wpdb->prefix . 'sende_automation_runs', array( 'automation_id' => (int) $automation_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		wp_cache_set_last_changed( 'sende_automation_runs' );
	}

	/**
	 * Sanitize writable fields from a request.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.4.0
	 * @return array
	 */
	protected function sanitize_input( $request ) {
		$data = array();

		if ( null !== $request['name'] ) {
			$data['name'] = sanitize_text_field( $request['name'] );
		}
		if ( null !== $request['trigger'] ) {
			$data['trigger_type'] = sanitize_key( $request['trigger'] );
		}
		if ( null !== $request['status'] ) {
			$data['status'] = sanitize_key( $request['status'] );
		}
		if ( null !== $request['definition'] ) {
			$definition = (array) $request['definition'];

			$data['definition'] = array(
				'trigger_config' => isset( $definition['trigger_config'] ) ? array_map( 'sanitize_text_field', array_filter( (array) $definition['trigger_config'], 'is_scalar' ) ) : array(),
				'conditions'     => $this->sanitize_items( isset( $definition['conditions'] ) ? $definition['conditions'] : array() ),
				'steps'          => $this->sanitize_items( isset( $definition['steps'] ) ? $definition['steps'] : array(), array( 'body' ) ),
			);
		}

		return $data;
	}

	/**
	 * Sanitize a list of condition/step rows.
	 *
	 * @param array $items The rows.
	 * @param array $html_keys Keys allowed to carry HTML (email bodies).
	 *
	 * @since 2.4.0
	 * @return array
	 */
	protected function sanitize_items( $items, $html_keys = array() ) {
		$sanitized = array();

		foreach ( (array) $items as $item ) {
			$row = array();
			foreach ( (array) $item as $key => $value ) {
				$key = sanitize_key( $key );

				// Condition steps carry their own nested condition list.
				if ( 'conditions' === $key && is_array( $value ) ) {
					$row[ $key ] = $this->sanitize_items( $value );
					continue;
				}
				if ( ! is_scalar( $value ) ) {
					continue;
				}
				$row[ $key ] = in_array( $key, $html_keys, true ) ? wp_kses_post( $value ) : sanitize_text_field( $value );
			}
			if ( ! empty( $row ) ) {
				$sanitized[] = $row;
			}
		}

		return $sanitized;
	}

	/**
	 * Prepare an automation for the response.
	 *
	 * @param Automation $automation The automation.
	 *
	 * @since 2.4.0
	 * @return array
	 */
	protected function prepare_item( $automation ) {
		$data = array(
			'id'         => $automation->id,
			'name'       => $automation->name,
			'trigger'    => $automation->trigger_type,
			'definition' => $automation->get_definition(),
			'status'     => $automation->status,
			'created_at' => $automation->created_at,
			'runs'       => AutomationRun::count( array( 'automation_id' => $automation->id ) ),
		);

		/**
		 * Filter the automation REST response data.
		 *
		 * @param array      $data The response data.
		 * @param Automation $automation The automation.
		 *
		 * @since 2.4.0
		 */
		return apply_filters( 'sende_rest_prepare_automation', $data, $automation );
	}

	/**
	 * Collection params.
	 *
	 * @since 2.4.0
	 * @return array
	 */
	public function get_collection_params() {
		return array(
			'search'   => array( 'type' => 'string' ),
			'status'   => array( 'type' => 'string' ),
			'trigger'  => array( 'type' => 'string' ),
			'orderby'  => array( 'type' => 'string' ),
			'order'    => array( 'type' => 'string' ),
			'per_page' => array( 'type' => 'integer' ),
			'page'     => array( 'type' => 'integer' ),
		);
	}
}
