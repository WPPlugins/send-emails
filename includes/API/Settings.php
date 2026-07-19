<?php
/**
 * Settings REST controller.
 *
 * @since 2.0.0
 * @package SendEmails\API
 */

namespace SendEmails\API;

defined( 'ABSPATH' ) || exit;

/**
 * Class Settings.
 *
 * Reads and updates the sendemails_settings option.
 *
 * @since 2.0.0
 */
class Settings extends Controller {

	/**
	 * Route base.
	 *
	 * @var string
	 */
	protected $rest_base = 'settings';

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
				),
				array(
					'methods'             => \WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_items' ),
					'permission_callback' => array( $this, 'update_item_permissions_check' ),
				),
			)
		);
	}

	/**
	 * The settings schema: key => sanitizer.
	 *
	 * Extension point: Pro and integrations register extra keys here.
	 *
	 * @since 2.0.0
	 * @return array
	 */
	protected function get_settings_fields() {
		/**
		 * Filter the registered settings fields and their sanitizers.
		 *
		 * @param array $fields Map of setting key => sanitize callback.
		 *
		 * @since 2.0.0
		 */
		return apply_filters(
			'sende_settings_fields',
			array(
				'from_name'             => 'sanitize_text_field',
				'from_email'            => 'sanitize_email',
				'emails_per_hour'       => 'absint',
				'enable_open_tracking'  => 'rest_sanitize_boolean',
				'enable_click_tracking' => 'rest_sanitize_boolean',
				'delete_data'           => 'rest_sanitize_boolean',
			)
		);
	}

	/**
	 * Get all settings.
	 *
	 * @since 2.0.0
	 * @return \WP_REST_Response
	 */
	public function get_items( $request ) {
		$settings = array();
		foreach ( array_keys( $this->get_settings_fields() ) as $key ) {
			$settings[ $key ] = sende_get_settings( $key, '' );
		}

		return rest_ensure_response( $settings );
	}

	/**
	 * Update settings.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.0.0
	 * @return \WP_REST_Response
	 */
	public function update_items( $request ) {
		$stored = get_option( 'sendemails_settings', array() );

		foreach ( $this->get_settings_fields() as $key => $sanitizer ) {
			if ( null !== $request[ $key ] ) {
				$stored[ $key ] = call_user_func( $sanitizer, $request[ $key ] );
			}
		}

		update_option( 'sendemails_settings', $stored );

		return $this->get_items( $request );
	}
}
