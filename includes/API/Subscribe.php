<?php
/**
 * Subscribe (incoming webhook) REST controller.
 *
 * @since 2.8.0
 * @package SendEmails\API
 */

namespace SendEmails\API;

use SendEmails\Models\Contact;
use SendEmails\Models\Tag;

defined( 'ABSPATH' ) || exit;

/**
 * Class Subscribe.
 *
 * Public entry point for third-party apps (demo platforms, SaaS sign-ups,
 * Zapier/Make/n8n, …) to add subscribers. Authenticated with a site API key
 * sent in the `X-Sende-Api-Key` header — it can only create/update contacts
 * and add tags, never read or delete anything.
 *
 * Routes:
 * - POST /sende/v1/subscribe          API key auth.
 * - GET  /sende/v1/subscribe/key      Admin: current key + endpoint URL.
 * - POST /sende/v1/subscribe/key      Admin: generate/regenerate the key.
 *
 * @since 2.8.0
 */
class Subscribe extends Controller {

	/**
	 * Route base.
	 *
	 * @var string
	 */
	protected $rest_base = 'subscribe';

	/**
	 * Option holding the API key (not autoloaded, kept out of sende_settings
	 * so the generic settings endpoint can never overwrite it).
	 *
	 * @var string
	 */
	const KEY_OPTION = 'sende_api_key';

	/**
	 * Register routes.
	 *
	 * @since 2.8.0
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base,
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'subscribe' ),
				'permission_callback' => array( $this, 'check_api_key' ),
				'args'                => array(
					'email' => array(
						'type'     => 'string',
						'required' => true,
					),
					'tags'  => array(
						'description' => __( 'Tag slugs to assign.', 'send-emails' ),
						'type'        => array( 'array', 'string' ),
					),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/key',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_key' ),
					'permission_callback' => array( $this, 'get_items_permissions_check' ),
				),
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'regenerate_key' ),
					'permission_callback' => array( $this, 'update_item_permissions_check' ),
				),
			)
		);
	}

	/**
	 * Permission callback: endpoint enabled + valid API key.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.8.0
	 * @return true|\WP_Error
	 */
	public function check_api_key( $request ) {
		if ( ! sende_get_settings( 'enable_subscribe_api', false ) ) {
			return new \WP_Error( 'sende_api_disabled', __( 'The subscribe API is disabled.', 'send-emails' ), array( 'status' => 403 ) );
		}

		$stored   = (string) get_option( self::KEY_OPTION, '' );
		$provided = trim( (string) $request->get_header( 'x_sende_api_key' ) );

		if ( '' === $stored || '' === $provided || ! hash_equals( $stored, $provided ) ) {
			return new \WP_Error( 'sende_invalid_api_key', __( 'Invalid or missing API key.', 'send-emails' ), array( 'status' => 401 ) );
		}

		return true;
	}

	/**
	 * Admin: get the current key and endpoint URL.
	 *
	 * @since 2.8.0
	 * @return \WP_REST_Response
	 */
	public function get_key() {
		return rest_ensure_response(
			array(
				'key'      => (string) get_option( self::KEY_OPTION, '' ),
				'endpoint' => rest_url( $this->namespace . '/' . $this->rest_base ),
			)
		);
	}

	/**
	 * Admin: generate (or regenerate, invalidating the old one) the key.
	 *
	 * @since 2.8.0
	 * @return \WP_REST_Response
	 */
	public function regenerate_key() {
		update_option( self::KEY_OPTION, 'sende_' . wp_generate_password( 40, false, false ), false );

		return $this->get_key();
	}

	/**
	 * Create or update a subscriber.
	 *
	 * New contacts get the sent fields, the requested status (subscribed by
	 * default) and the tags. Existing contacts get the sent fields updated
	 * and the tags appended — tags are never removed, the status is never
	 * changed (an unsubscribed contact is never re-subscribed).
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.8.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function subscribe( $request ) {
		$email = sanitize_email( (string) $request['email'] );
		if ( ! is_email( $email ) ) {
			return new \WP_Error( 'sende_invalid_email', __( 'A valid email address is required.', 'send-emails' ), array( 'status' => 400 ) );
		}

		$data    = $this->sanitize_fields( $request );
		$contact = Contact::find_by_email( $email );
		$created = false;

		if ( ! $contact ) {
			$status = sanitize_key( (string) $request['status'] );

			$data['email']  = $email;
			$data['status'] = in_array( $status, array( 'subscribed', 'pending' ), true ) ? $status : 'subscribed';
			if ( empty( $data['source'] ) ) {
				$data['source'] = 'api';
			}

			$contact = Contact::insert( $data );
			if ( is_wp_error( $contact ) ) {
				$contact->add_data( array( 'status' => 400 ) );
				return $contact;
			}
			$created = true;
		} else {
			// Never let a caller rewrite where the contact originally came from.
			unset( $data['source'] );

			if ( ! empty( $data ) ) {
				$contact->fill( $data );
				$saved = $contact->save();
				if ( is_wp_error( $saved ) ) {
					$saved->add_data( array( 'status' => 400 ) );
					return $saved;
				}
			}
		}

		list( $tag_ids, $skipped ) = $this->resolve_tags( $request['tags'] );
		if ( ! empty( $tag_ids ) ) {
			$contact->set_tag_ids( array_merge( $contact->get_tag_ids(), $tag_ids ) );
		}

		$payload = $request->get_json_params();
		$payload = is_array( $payload ) ? $payload : $request->get_body_params();

		/** This action is documented in includes/Integrations/FormIntegration.php */
		do_action( 'sende_form_submitted', $contact, (array) $payload, 'api', '' );

		/**
		 * Fires after the subscribe API created or updated a contact.
		 *
		 * @param Contact          $contact The contact.
		 * @param bool             $created Whether the contact is new.
		 * @param \WP_REST_Request $request The request.
		 *
		 * @since 2.8.0
		 */
		do_action( 'sende_api_subscribed', $contact, $created, $request );

		$response = rest_ensure_response(
			array(
				'id'           => $contact->get_id(),
				'email'        => $contact->email,
				'status'       => $contact->status,
				'created'      => $created,
				'tags'         => array_map(
					function ( Tag $tag ) {
						return $tag->slug;
					},
					$contact->get_tags()
				),
				'skipped_tags' => $skipped,
			)
		);
		$response->set_status( $created ? 201 : 200 );

		return $response;
	}

	/**
	 * Sanitize the writable contact fields sent with the request.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.8.0
	 * @return array
	 */
	protected function sanitize_fields( $request ) {
		/**
		 * Filter the contact fields the subscribe API accepts.
		 *
		 * @param array $fields Map of field => sanitize callback.
		 *
		 * @since 2.8.0
		 */
		$fields = apply_filters(
			'sende_subscribe_api_fields',
			array(
				'first_name'    => 'sanitize_text_field',
				'last_name'     => 'sanitize_text_field',
				'phone'         => 'sanitize_text_field',
				'company'       => 'sanitize_text_field',
				'job_title'     => 'sanitize_text_field',
				'website'       => 'esc_url_raw',
				'country'       => 'sanitize_text_field',
				'date_of_birth' => 'sanitize_text_field',
				'source'        => 'sanitize_text_field',
				'notes'         => 'sanitize_textarea_field',
			)
		);

		$data = array();
		foreach ( $fields as $field => $sanitizer ) {
			if ( null === $request[ $field ] || is_array( $request[ $field ] ) ) {
				continue;
			}
			$value = call_user_func( $sanitizer, (string) $request[ $field ] );
			if ( '' !== $value ) {
				$data[ $field ] = $value;
			}
		}

		return $data;
	}

	/**
	 * Resolve tag slugs to IDs. Missing tags are created when the
	 * "auto-create" setting is on, otherwise reported as skipped.
	 *
	 * @param array|string|null $tags Tag slugs (array or comma separated).
	 *
	 * @since 2.8.0
	 * @return array{0: int[], 1: string[]} Tag IDs and skipped slugs.
	 */
	protected function resolve_tags( $tags ) {
		if ( empty( $tags ) ) {
			return array( array(), array() );
		}

		$tags    = is_array( $tags ) ? $tags : explode( ',', (string) $tags );
		$create  = (bool) sende_get_settings( 'subscribe_api_create_tags', false );
		$ids     = array();
		$skipped = array();

		foreach ( $tags as $value ) {
			if ( ! is_scalar( $value ) ) {
				continue;
			}
			$value = trim( sanitize_text_field( (string) $value ) );
			$slug  = sanitize_title( $value );
			if ( '' === $slug ) {
				continue;
			}

			$tag = Tag::find_by_slug( $slug );
			if ( ! $tag && $create ) {
				$tag = Tag::insert(
					array(
						'name' => $value,
						'slug' => $slug,
					)
				);
				$tag = is_wp_error( $tag ) ? null : $tag;
			}

			if ( $tag ) {
				$ids[] = $tag->get_id();
			} else {
				$skipped[] = $slug;
			}
		}

		return array( array_values( array_unique( $ids ) ), array_values( array_unique( $skipped ) ) );
	}
}
