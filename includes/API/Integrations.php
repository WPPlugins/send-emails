<?php
/**
 * Integrations REST controller.
 *
 * @since 2.3.0
 * @package SendEmails\API
 */

namespace SendEmails\API;

use SendEmails\Integrations\FormIntegration;
use SendEmails\Integrations\Integrations as Registry;

defined( 'ABSPATH' ) || exit;

/**
 * Class Integrations.
 *
 * Lists the form integrations with their detection state and manages their
 * settings (enabled, tags, opt-in field, field mapping).
 *
 * @since 2.3.0
 */
class Integrations extends Controller {

	/**
	 * Route base.
	 *
	 * @var string
	 */
	protected $rest_base = 'integrations';

	/**
	 * Register routes.
	 *
	 * @since 2.3.0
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
			)
		);

		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/(?P<id>[a-z0-9_-]+)',
			array(
				'methods'             => \WP_REST_Server::EDITABLE,
				'callback'            => array( $this, 'update_item' ),
				'permission_callback' => array( $this, 'update_item_permissions_check' ),
			)
		);
	}

	/**
	 * List all integrations.
	 *
	 * @since 2.3.0
	 * @return \WP_REST_Response
	 */
	public function get_items( $request ) {
		$items = array();

		foreach ( Registry::instance()->get_all() as $integration ) {
			$items[] = $this->prepare_item( $integration );
		}

		return rest_ensure_response( $items );
	}

	/**
	 * Update an integration's settings.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.3.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function update_item( $request ) {
		$integration = Registry::instance()->get( sanitize_key( $request['id'] ) );

		if ( ! $integration ) {
			return new \WP_Error( 'not_found', __( 'Integration not found.', 'send-emails' ), array( 'status' => 404 ) );
		}

		$settings = $integration->get_settings();

		if ( null !== $request['enabled'] ) {
			$settings['enabled'] = rest_sanitize_boolean( $request['enabled'] );
		}
		if ( null !== $request['tag_ids'] ) {
			$settings['tag_ids'] = wp_parse_id_list( (array) $request['tag_ids'] );
		}
		if ( null !== $request['optin_field'] ) {
			$settings['optin_field'] = sanitize_text_field( $request['optin_field'] );
		}
		if ( null !== $request['field_map'] ) {
			$field_map = array();
			$mappable  = array_keys( FormIntegration::get_mappable_fields() );
			foreach ( (array) $request['field_map'] as $contact_field => $form_field ) {
				if ( in_array( $contact_field, $mappable, true ) && '' !== $form_field ) {
					$field_map[ $contact_field ] = sanitize_text_field( $form_field );
				}
			}
			$settings['field_map'] = $field_map;
		}

		$all                             = get_option( 'sende_integrations', array() );
		$all[ $integration->get_id() ]   = $settings;
		update_option( 'sende_integrations', $all, false );

		return rest_ensure_response( $this->prepare_item( $integration ) );
	}

	/**
	 * Prepare an integration for the response.
	 *
	 * @param FormIntegration $integration The integration.
	 *
	 * @since 2.3.0
	 * @return array
	 */
	protected function prepare_item( $integration ) {
		$settings = $integration->get_settings();

		return array(
			'id'          => $integration->get_id(),
			'name'        => $integration->get_name(),
			'available'   => $integration->is_available(),
			'deprecated'  => $integration->is_deprecated(),
			'enabled'     => ! empty( $settings['enabled'] ),
			'tag_ids'     => wp_parse_id_list( $settings['tag_ids'] ),
			'optin_field' => (string) $settings['optin_field'],
			'field_map'   => (array) $settings['field_map'],
		);
	}
}
