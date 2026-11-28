<?php
/**
 * Emails REST controller.
 *
 * @since 2.0.0
 * @package SendEmails\API
 */

namespace SendEmails\API;

use SendEmails\Emails\Mailer;
use SendEmails\Emails\MergeTags;
use SendEmails\Models\Contact;
use SendEmails\Models\Email;

defined( 'ABSPATH' ) || exit;

/**
 * Class Emails.
 *
 * Instant sending plus the email log: paginated collection, single log,
 * resend, delete, bulk delete and dashboard stats. Send accepts JSON or
 * multipart requests (multipart carries the attachment files).
 *
 * @since 2.0.0
 */
class Emails extends Controller {

	/**
	 * Route base.
	 *
	 * @var string
	 */
	protected $rest_base = 'emails';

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
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_items' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
				'args'                => $this->get_collection_params(),
			)
		);

		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/send',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'send' ),
				'permission_callback' => array( $this, 'create_item_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/onboarding',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_onboarding' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/stats',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_stats' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
				'args'                => array(
					'days' => array(
						'type'    => 'integer',
						'default' => 30,
					),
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
					'methods'             => \WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_item' ),
					'permission_callback' => array( $this, 'delete_item_permissions_check' ),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/(?P<id>[\d]+)/resend',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'resend' ),
				'permission_callback' => array( $this, 'create_item_permissions_check' ),
			)
		);
	}

	/**
	 * Send an email.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.0.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function send( $request ) {
		$to      = sanitize_text_field( (string) $request['to'] );
		$subject = sanitize_text_field( (string) $request['subject'] );

		if ( empty( $to ) || empty( $subject ) ) {
			return new \WP_Error( 'missing_fields', __( 'The "to" and "subject" fields are required.', 'send-emails' ), array( 'status' => 400 ) );
		}

		// Merge tags (templates use them): personalised for a single known
		// contact, otherwise only site-level tags resolve (contact tags are
		// stripped rather than sent as literal {{tags}}).
		$recipients = wp_parse_list( $to );
		$contact    = 1 === count( $recipients ) ? Contact::find_by_email( sanitize_email( $recipients[0] ) ) : null;

		$result = Mailer::send(
			array(
				'to'      => $to,
				'cc'      => sanitize_text_field( (string) $request['cc'] ),
				'bcc'     => sanitize_text_field( (string) $request['bcc'] ),
				'subject' => MergeTags::parse( $subject, $contact ),
				'message' => MergeTags::parse( wp_kses_post( (string) $request['message'] ), $contact ),
			),
			$request->get_file_params()
		);

		if ( is_wp_error( $result ) ) {
			$result->add_data( array( 'status' => 500 ) );
			return $result;
		}

		return rest_ensure_response( array( 'sent' => true ) );
	}

	/**
	 * Getting-started checklist for the dashboard.
	 *
	 * @since 2.8.0
	 * @return \WP_REST_Response
	 */
	public function get_onboarding() {
		$from_email = (string) sende_get_settings( 'from_email', '' );
		$default    = 'email@' . wp_parse_url( get_site_url(), PHP_URL_HOST );

		$capture = (bool) sende_get_settings( 'enable_subscribe_api', false );
		if ( ! $capture ) {
			foreach ( \SendEmails\Integrations\Integrations::instance()->get_all() as $integration ) {
				if ( $integration->is_available() && $integration->is_enabled() ) {
					$capture = true;
					break;
				}
			}
		}

		return rest_ensure_response(
			array(
				'sender'   => is_email( $from_email ) && $from_email !== $default,
				'contacts' => Contact::count( array( 'per_page' => 1 ) ) > 0,
				'capture'  => $capture,
				'campaign' => \SendEmails\Models\Campaign::count( array( 'status' => array( 'sent', 'sending' ) ) ) > 0,
			)
		);
	}

	/**
	 * Get a paginated collection of email logs.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.1.0
	 * @return \WP_REST_Response
	 */
	public function get_items( $request ) {
		$args = array(
			'search'      => $request['search'],
			'status'      => $request['status'],
			'campaign_id' => $request['campaign_id'],
			'contact_id'  => $request['contact_id'],
			'orderby'     => $request['orderby'] ? $request['orderby'] : 'id',
			'order'       => $request['order'] ? $request['order'] : 'DESC',
			'per_page'    => $request['per_page'] ? (int) $request['per_page'] : 20,
			'page'        => $request['page'] ? (int) $request['page'] : 1,
		);

		$emails = Email::results( $args );
		$total  = Email::count( $args );

		$items = array();
		foreach ( $emails as $email ) {
			$items[] = $this->prepare_item( $email );
		}

		$response = rest_ensure_response( $items );
		$response->header( 'X-WP-Total', (string) $total );
		$response->header( 'X-WP-TotalPages', (string) ceil( $total / max( 1, $args['per_page'] ) ) );

		return $response;
	}

	/**
	 * Get a single email log.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.1.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_item( $request ) {
		$email = Email::find( (int) $request['id'] );

		if ( ! $email ) {
			return new \WP_Error( 'not_found', __( 'Email log not found.', 'send-emails' ), array( 'status' => 404 ) );
		}

		return rest_ensure_response( $this->prepare_item( $email, true ) );
	}

	/**
	 * Resend a logged email.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.1.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function resend( $request ) {
		$email = Email::find( (int) $request['id'] );

		if ( ! $email ) {
			return new \WP_Error( 'not_found', __( 'Email log not found.', 'send-emails' ), array( 'status' => 404 ) );
		}

		$result = Mailer::resend( $email );

		if ( is_wp_error( $result ) ) {
			$result->add_data( array( 'status' => 500 ) );
			return $result;
		}

		return rest_ensure_response( $this->prepare_item( $result ) );
	}

	/**
	 * Delete an email log.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.1.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function delete_item( $request ) {
		$email = Email::find( (int) $request['id'] );

		if ( ! $email ) {
			return new \WP_Error( 'not_found', __( 'Email log not found.', 'send-emails' ), array( 'status' => 404 ) );
		}

		return rest_ensure_response( array( 'deleted' => $email->delete() ) );
	}

	/**
	 * Bulk delete email logs.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.1.0
	 * @return \WP_REST_Response
	 */
	public function bulk_delete( $request ) {
		$ids     = wp_parse_id_list( (array) $request['ids'] );
		$deleted = 0;

		foreach ( $ids as $id ) {
			$email = Email::find( $id );
			if ( $email && $email->delete() ) {
				++$deleted;
			}
		}

		return rest_ensure_response( array( 'deleted' => $deleted ) );
	}

	/**
	 * Get dashboard stats: totals plus a per-day series for the last N days.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.1.0
	 * @return \WP_REST_Response
	 */
	public function get_stats( $request ) {
		global $wpdb;

		$days  = min( 365, max( 1, (int) $request['days'] ) );
		$since = gmdate( 'Y-m-d 00:00:00', strtotime( '-' . ( $days - 1 ) . ' days', current_time( 'timestamp' ) ) ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested

		$table        = $wpdb->prefix . 'sende_emails';
		$last_changed = wp_cache_get_last_changed( 'sende_emails' );
		$cache_key    = "stats:{$days}:{$last_changed}";
		$stats        = wp_cache_get( $cache_key, 'sende_emails' );

		if ( false === $stats ) {
			$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->prepare(
					"SELECT DATE(created_at) AS day,
						SUM(status IN ('sent','opened','clicked')) AS sent,
						SUM(status = 'failed') AS failed,
						SUM(opens > 0) AS opened,
						SUM(clicks > 0) AS clicked
					FROM {$table} " . // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					'WHERE created_at >= %s
					GROUP BY DATE(created_at)
					ORDER BY day ASC',
					$since
				),
				OBJECT_K
			);

			// Fill the series so every day in the window has a data point.
			$series = array();
			$totals = array(
				'sent'    => 0,
				'failed'  => 0,
				'opened'  => 0,
				'clicked' => 0,
			);

			for ( $i = $days - 1; $i >= 0; $i-- ) {
				$day = gmdate( 'Y-m-d', strtotime( "-{$i} days", current_time( 'timestamp' ) ) ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested
				$row = isset( $rows[ $day ] ) ? $rows[ $day ] : null;

				$point = array(
					'day'     => $day,
					'sent'    => $row ? (int) $row->sent : 0,
					'failed'  => $row ? (int) $row->failed : 0,
					'opened'  => $row ? (int) $row->opened : 0,
					'clicked' => $row ? (int) $row->clicked : 0,
				);

				$totals['sent']    += $point['sent'];
				$totals['failed']  += $point['failed'];
				$totals['opened']  += $point['opened'];
				$totals['clicked'] += $point['clicked'];

				$series[] = $point;
			}

			$stats = array(
				'days'               => $days,
				'totals'             => $totals,
				'open_rate'          => $totals['sent'] > 0 ? round( 100 * $totals['opened'] / $totals['sent'], 1 ) : 0,
				'click_rate'         => $totals['sent'] > 0 ? round( 100 * $totals['clicked'] / $totals['sent'], 1 ) : 0,
				// All-time revenue attributed to tracked email clicks
				// (populated by the Woo/EDD integrations).
				'attributed_revenue' => (float) get_option( 'sende_attributed_revenue', 0 ),
				'series'             => $series,
			);

			wp_cache_set( $cache_key, $stats, 'sende_emails' );
		}

		return rest_ensure_response( $stats );
	}

	/**
	 * Prepare an email log for the response.
	 *
	 * @param Email $email The email log.
	 * @param bool  $with_body Whether to include the body and headers.
	 *
	 * @since 2.1.0
	 * @return array
	 */
	protected function prepare_item( $email, $with_body = false ) {
		$data = array(
			'id'            => $email->id,
			'campaign_id'   => $email->campaign_id,
			'automation_id' => $email->automation_id,
			'contact_id'    => $email->contact_id,
			'recipient'     => $email->recipient,
			'subject'       => $email->subject,
			'status'        => $email->status,
			'opens'         => $email->opens,
			'clicks'        => $email->clicks,
			'error'         => $email->error,
			'sent_at'       => $email->sent_at,
			'created_at'    => $email->created_at,
		);

		if ( $with_body ) {
			$data['body']        = $email->body;
			$data['headers']     = (array) $email->headers;
			$data['attachments'] = (array) $email->attachments;
		}

		/**
		 * Filter the email log REST response data.
		 *
		 * @param array $data The response data.
		 * @param Email $email The email log.
		 *
		 * @since 2.1.0
		 */
		return apply_filters( 'sende_rest_prepare_email', $data, $email );
	}

	/**
	 * Collection params.
	 *
	 * @since 2.1.0
	 * @return array
	 */
	public function get_collection_params() {
		return array(
			'search'      => array( 'type' => 'string' ),
			'status'      => array( 'type' => 'string' ),
			'campaign_id' => array( 'type' => 'integer' ),
			'contact_id'  => array( 'type' => 'integer' ),
			'orderby'     => array( 'type' => 'string' ),
			'order'       => array( 'type' => 'string' ),
			'per_page'    => array( 'type' => 'integer' ),
			'page'        => array( 'type' => 'integer' ),
		);
	}
}
