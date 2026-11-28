<?php
/**
 * Campaigns REST controller.
 *
 * @since 2.2.0
 * @package SendEmails\API
 */

namespace SendEmails\API;

use SendEmails\Emails\MergeTags;
use SendEmails\Emails\Mailer;
use SendEmails\Emails\Queue;
use SendEmails\Models\Campaign;
use SendEmails\Models\Email;

defined( 'ABSPATH' ) || exit;

/**
 * Class Campaigns.
 *
 * CRUD plus the campaign actions: send/schedule, test send, pause/resume,
 * live recipient count and per-campaign stats from the email log.
 *
 * @since 2.2.0
 */
class Campaigns extends Controller {

	/**
	 * Route base.
	 *
	 * @var string
	 */
	protected $rest_base = 'campaigns';

	/**
	 * Register routes.
	 *
	 * @since 2.2.0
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
			'/' . $this->rest_base . '/recipient-count',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'recipient_count' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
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

		foreach ( array( 'send', 'test', 'pause', 'resume' ) as $action ) {
			register_rest_route(
				$this->namespace,
				'/' . $this->rest_base . '/(?P<id>[\d]+)/' . $action,
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, $action ),
					'permission_callback' => array( $this, 'create_item_permissions_check' ),
				)
			);
		}
	}

	/**
	 * Get a paginated collection of campaigns.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.2.0
	 * @return \WP_REST_Response
	 */
	public function get_items( $request ) {
		$args = array(
			'search'   => $request['search'],
			'status'   => $request['status'],
			'orderby'  => $request['orderby'] ? $request['orderby'] : 'id',
			'order'    => $request['order'] ? $request['order'] : 'DESC',
			'per_page' => $request['per_page'] ? (int) $request['per_page'] : 20,
			'page'     => $request['page'] ? (int) $request['page'] : 1,
		);

		$campaigns = Campaign::results( $args );
		$total     = Campaign::count( $args );

		$summaries = $this->get_summaries( $campaigns );

		$items = array();
		foreach ( $campaigns as $campaign ) {
			$item            = $this->prepare_item( $campaign );
			$item['summary'] = isset( $summaries[ $campaign->id ] ) ? $summaries[ $campaign->id ] : array(
				'sent'    => 0,
				'opened'  => 0,
				'clicked' => 0,
				'failed'  => 0,
			);
			// Progress while sending: everyone matching now, or everyone already
			// logged when some recipients have since unsubscribed.
			if ( in_array( $campaign->status, array( 'sending', 'paused' ), true ) ) {
				$item['summary']['total'] = max( $this->count_logged( $campaign->id ), Queue::count_recipients( $campaign->get_recipient_query() ) );
			}
			$items[] = $item;
		}

		$response = rest_ensure_response( $items );
		$response->header( 'X-WP-Total', (string) $total );
		$response->header( 'X-WP-TotalPages', (string) ceil( $total / max( 1, $args['per_page'] ) ) );

		return $response;
	}

	/**
	 * Delivery counts for a page of campaigns in one grouped query.
	 *
	 * @param Campaign[] $campaigns Campaigns.
	 *
	 * @since 2.8.0
	 * @return array campaign id => { sent, opened, clicked, failed }.
	 */
	protected function get_summaries( $campaigns ) {
		global $wpdb;

		$ids = array_filter(
			array_map(
				static function ( $campaign ) {
					return absint( $campaign->id );
				},
				$campaigns
			)
		);
		if ( empty( $ids ) ) {
			return array();
		}

		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			"SELECT campaign_id,
				SUM( status IN ( 'sent', 'opened', 'clicked' ) ) AS sent,
				SUM( status IN ( 'opened', 'clicked' ) ) AS opened,
				SUM( status = 'clicked' ) AS clicked,
				SUM( status = 'failed' ) AS failed
			FROM {$wpdb->prefix}sende_emails
			WHERE campaign_id IN ( " . implode( ',', $ids ) . ' )
			GROUP BY campaign_id' // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- IDs are absint()ed.
		);

		$summaries = array();
		foreach ( $rows as $row ) {
			$summaries[ (int) $row->campaign_id ] = array(
				'sent'    => (int) $row->sent,
				'opened'  => (int) $row->opened,
				'clicked' => (int) $row->clicked,
				'failed'  => (int) $row->failed,
			);
		}

		return $summaries;
	}

	/**
	 * Log rows already written for a campaign (any status).
	 *
	 * @param int $campaign_id Campaign ID.
	 *
	 * @since 2.8.0
	 * @return int
	 */
	protected function count_logged( $campaign_id ) {
		return Email::count( array( 'campaign_id' => (int) $campaign_id ) );
	}

	/**
	 * Get a single campaign.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.2.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_item( $request ) {
		$campaign = Campaign::find( (int) $request['id'] );

		if ( ! $campaign ) {
			return new \WP_Error( 'not_found', __( 'Campaign not found.', 'send-emails' ), array( 'status' => 404 ) );
		}

		return rest_ensure_response( $this->prepare_item( $campaign, true ) );
	}

	/**
	 * Create a campaign.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.2.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function create_item( $request ) {
		$campaign = new Campaign( $this->sanitize_input( $request ) );
		$saved    = $campaign->save();

		if ( is_wp_error( $saved ) ) {
			$saved->add_data( array( 'status' => 400 ) );
			return $saved;
		}

		/**
		 * Fires after a campaign was created or updated through the REST API.
		 *
		 * Add-ons save their own request fields here (into campaign meta).
		 *
		 * @param Campaign         $campaign The campaign.
		 * @param \WP_REST_Request $request The request.
		 *
		 * @since 2.7.0
		 */
		do_action( 'sende_rest_campaign_saved', $campaign, $request );

		return rest_ensure_response( $this->prepare_item( $campaign, true ) );
	}

	/**
	 * Update a campaign.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.2.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function update_item( $request ) {
		$campaign = Campaign::find( (int) $request['id'] );

		if ( ! $campaign ) {
			return new \WP_Error( 'not_found', __( 'Campaign not found.', 'send-emails' ), array( 'status' => 404 ) );
		}

		if ( ! $campaign->is_editable() ) {
			return new \WP_Error( 'not_editable', __( 'A campaign cannot be edited while sending or after it was sent.', 'send-emails' ), array( 'status' => 400 ) );
		}

		$campaign->fill( $this->sanitize_input( $request ) );
		$saved = $campaign->save();

		if ( is_wp_error( $saved ) ) {
			$saved->add_data( array( 'status' => 400 ) );
			return $saved;
		}

		/** This action is documented in includes/API/Campaigns.php */
		do_action( 'sende_rest_campaign_saved', $campaign, $request );

		return rest_ensure_response( $this->prepare_item( $campaign, true ) );
	}

	/**
	 * Delete a campaign.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.2.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function delete_item( $request ) {
		$campaign = Campaign::find( (int) $request['id'] );

		if ( ! $campaign ) {
			return new \WP_Error( 'not_found', __( 'Campaign not found.', 'send-emails' ), array( 'status' => 404 ) );
		}

		return rest_ensure_response( array( 'deleted' => $campaign->delete() ) );
	}

	/**
	 * Bulk delete campaigns.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.2.0
	 * @return \WP_REST_Response
	 */
	public function bulk_delete( $request ) {
		$ids     = wp_parse_id_list( (array) $request['ids'] );
		$deleted = 0;

		foreach ( $ids as $id ) {
			$campaign = Campaign::find( $id );
			if ( $campaign && $campaign->delete() ) {
				++$deleted;
			}
		}

		return rest_ensure_response( array( 'deleted' => $deleted ) );
	}

	/**
	 * Send a campaign now, or schedule it when scheduled_at is passed.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.2.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function send( $request ) {
		$campaign = Campaign::find( (int) $request['id'] );

		if ( ! $campaign ) {
			return new \WP_Error( 'not_found', __( 'Campaign not found.', 'send-emails' ), array( 'status' => 404 ) );
		}

		if ( ! in_array( $campaign->status, array( 'draft', 'scheduled', 'paused' ), true ) ) {
			return new \WP_Error( 'invalid_status', __( 'This campaign is already sending or sent.', 'send-emails' ), array( 'status' => 400 ) );
		}

		if ( empty( $campaign->subject ) || empty( $campaign->body ) ) {
			return new \WP_Error( 'incomplete', __( 'The campaign needs a subject and a body before sending.', 'send-emails' ), array( 'status' => 400 ) );
		}

		$scheduled_at = sanitize_text_field( (string) $request['scheduled_at'] );

		if ( ! empty( $scheduled_at ) && strtotime( $scheduled_at ) > strtotime( current_time( 'mysql' ) ) ) {
			$campaign->scheduled_at = $scheduled_at;
			$campaign->status       = 'scheduled';
		} else {
			$campaign->scheduled_at = null;
			$campaign->status       = 'sending';
		}

		$saved = $campaign->save();
		if ( is_wp_error( $saved ) ) {
			$saved->add_data( array( 'status' => 400 ) );
			return $saved;
		}

		Queue::schedule( 5 );

		return rest_ensure_response( $this->prepare_item( $campaign, true ) );
	}

	/**
	 * Send a test email of the campaign to the given address.
	 *
	 * Not logged against the campaign so the real send still reaches
	 * everyone, including the tester.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.2.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function test( $request ) {
		$campaign = Campaign::find( (int) $request['id'] );

		if ( ! $campaign ) {
			return new \WP_Error( 'not_found', __( 'Campaign not found.', 'send-emails' ), array( 'status' => 404 ) );
		}

		$email = sanitize_email( (string) $request['email'] );
		if ( empty( $email ) ) {
			$email = wp_get_current_user()->user_email;
		}

		$result = Mailer::send(
			array(
				'to'      => $email,
				'subject' => '[' . __( 'Test', 'send-emails' ) . '] ' . MergeTags::parse( $campaign->subject ),
				'message' => MergeTags::parse( $campaign->body ),
			)
		);

		if ( is_wp_error( $result ) ) {
			$result->add_data( array( 'status' => 500 ) );
			return $result;
		}

		return rest_ensure_response( array( 'sent' => true ) );
	}

	/**
	 * Pause a sending or scheduled campaign.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.2.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function pause( $request ) {
		return $this->transition( (int) $request['id'], array( 'sending', 'scheduled' ), 'paused' );
	}

	/**
	 * Resume a paused campaign.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.2.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function resume( $request ) {
		return $this->transition( (int) $request['id'], array( 'paused' ), 'sending' );
	}

	/**
	 * Count the subscribed contacts matching a recipient query.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.2.0
	 * @return \WP_REST_Response
	 */
	public function recipient_count( $request ) {
		$recipients = (array) $request['recipients'];
		$count      = Queue::count_recipients( $recipients );

		return rest_ensure_response(
			array(
				'count'    => $count,
				// Subscribers held back by the sunset policy (0 when it is off).
				'inactive' => max( 0, Queue::count_recipients( $recipients, true ) - $count ),
			)
		);
	}

	/**
	 * Transition a campaign between statuses.
	 *
	 * @param int      $id Campaign ID.
	 * @param string[] $from Allowed current statuses.
	 * @param string   $to Target status.
	 *
	 * @since 2.2.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	protected function transition( $id, $from, $to ) {
		$campaign = Campaign::find( $id );

		if ( ! $campaign ) {
			return new \WP_Error( 'not_found', __( 'Campaign not found.', 'send-emails' ), array( 'status' => 404 ) );
		}

		if ( ! in_array( $campaign->status, $from, true ) ) {
			return new \WP_Error( 'invalid_status', __( 'The campaign is not in a state that allows this action.', 'send-emails' ), array( 'status' => 400 ) );
		}

		$campaign->status = $to;
		$saved            = $campaign->save();
		if ( is_wp_error( $saved ) ) {
			$saved->add_data( array( 'status' => 400 ) );
			return $saved;
		}

		return rest_ensure_response( $this->prepare_item( $campaign, true ) );
	}

	/**
	 * Sanitize writable fields from a request.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.2.0
	 * @return array
	 */
	protected function sanitize_input( $request ) {
		$data = array();

		if ( null !== $request['name'] ) {
			$data['name'] = sanitize_text_field( $request['name'] );
		}
		if ( null !== $request['subject'] ) {
			$data['subject'] = sanitize_text_field( $request['subject'] );
		}
		if ( null !== $request['body'] ) {
			$data['body'] = wp_kses_post( $request['body'] );
		}
		if ( null !== $request['recipients'] ) {
			$recipients = (array) $request['recipients'];
			// Extra keys (add-on recipient types, e.g. Pro `segment_id`) are kept, sanitized.
			$data['recipients'] = array_merge(
				map_deep( $recipients, 'sanitize_text_field' ),
				array(
					'type'        => isset( $recipients['type'] ) ? sanitize_key( $recipients['type'] ) : 'all',
					'tag_ids'     => isset( $recipients['tag_ids'] ) ? wp_parse_id_list( $recipients['tag_ids'] ) : array(),
					'contact_ids' => isset( $recipients['contact_ids'] ) ? wp_parse_id_list( $recipients['contact_ids'] ) : array(),
					'purchased'   => isset( $recipients['purchased'] ) ? sanitize_key( $recipients['purchased'] ) : '',
				)
			);
		}

		return $data;
	}

	/**
	 * Prepare a campaign for the response.
	 *
	 * @param Campaign $campaign The campaign.
	 * @param bool     $with_stats Whether to include recipient count and log stats.
	 *
	 * @since 2.2.0
	 * @return array
	 */
	protected function prepare_item( $campaign, $with_stats = false ) {
		$data = array(
			'id'           => $campaign->id,
			'name'         => $campaign->name,
			'subject'      => $campaign->subject,
			'body'         => $campaign->body,
			'recipients'   => $campaign->get_recipient_query(),
			'status'       => $campaign->status,
			'scheduled_at' => $campaign->scheduled_at,
			'sent_at'      => $campaign->sent_at,
			'created_at'   => $campaign->created_at,
			'is_editable'  => $campaign->is_editable(),
		);

		if ( $with_stats ) {
			$data['stats'] = array(
				'recipients' => Queue::count_recipients( $campaign->get_recipient_query() ),
				'sent'       => Email::count(
					array(
						'campaign_id' => $campaign->id,
						'status'      => array( 'sent', 'opened', 'clicked' ),
					)
				),
				'failed'     => Email::count(
					array(
						'campaign_id' => $campaign->id,
						'status'      => 'failed',
					)
				),
				'opened'     => Email::count(
					array(
						'campaign_id' => $campaign->id,
						'status'      => array( 'opened', 'clicked' ),
					)
				),
				'clicked'    => Email::count(
					array(
						'campaign_id' => $campaign->id,
						'status'      => 'clicked',
					)
				),
			);
		}

		/**
		 * Filter the campaign REST response data.
		 *
		 * @param array    $data The response data.
		 * @param Campaign $campaign The campaign.
		 *
		 * @since 2.2.0
		 */
		return apply_filters( 'sende_rest_prepare_campaign', $data, $campaign );
	}

	/**
	 * Collection params.
	 *
	 * @since 2.2.0
	 * @return array
	 */
	public function get_collection_params() {
		return array(
			'search'   => array( 'type' => 'string' ),
			'status'   => array( 'type' => 'string' ),
			'orderby'  => array( 'type' => 'string' ),
			'order'    => array( 'type' => 'string' ),
			'per_page' => array( 'type' => 'integer' ),
			'page'     => array( 'type' => 'integer' ),
		);
	}
}
