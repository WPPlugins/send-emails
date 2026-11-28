<?php
/**
 * Email templates REST controller.
 *
 * @since 2.8.0
 * @package SendEmails\API
 */

namespace SendEmails\API;

use SendEmails\Emails\Templates as Library;
use SendEmails\Models\Template;

defined( 'ABSPATH' ) || exit;

/**
 * Class Templates.
 *
 * - GET    /sende/v1/templates        Built-in + saved templates.
 * - POST   /sende/v1/templates        Create a saved template.
 * - POST   /sende/v1/templates/{id}   Update a saved template.
 * - DELETE /sende/v1/templates/{id}   Delete a saved template.
 *
 * Built-in designs are read-only; "duplicate" in the UI creates a saved
 * copy.
 *
 * @since 2.8.0
 */
class Templates extends Controller {

	/**
	 * Route base.
	 *
	 * @var string
	 */
	protected $rest_base = 'templates';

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
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_items' ),
					'permission_callback' => array( $this, 'get_items_permissions_check' ),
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
	}

	/**
	 * Built-in and saved templates.
	 *
	 * @param \WP_REST_Request $request Request.
	 *
	 * @since 2.8.0
	 * @return \WP_REST_Response
	 */
	public function get_items( $request ) {
		return rest_ensure_response( Library::get_boot_data() );
	}

	/**
	 * Create a saved template.
	 *
	 * @param \WP_REST_Request $request Request.
	 *
	 * @since 2.8.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function create_item( $request ) {
		$response = $this->save( new Template(), $request );
		if ( ! is_wp_error( $response ) ) {
			$response->set_status( 201 );
		}

		return $response;
	}

	/**
	 * Update a saved template.
	 *
	 * @param \WP_REST_Request $request Request.
	 *
	 * @since 2.8.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function update_item( $request ) {
		$template = Template::find( (int) $request['id'] );

		return $template ? $this->save( $template, $request ) : $this->not_found();
	}

	/**
	 * Delete a saved template.
	 *
	 * @param \WP_REST_Request $request Request.
	 *
	 * @since 2.8.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function delete_item( $request ) {
		$template = Template::find( (int) $request['id'] );
		if ( ! $template ) {
			return $this->not_found();
		}

		$template->delete();

		return rest_ensure_response( array( 'deleted' => true ) );
	}

	/**
	 * Sanitize, validate and save.
	 *
	 * @param Template         $template Template.
	 * @param \WP_REST_Request $request  Request.
	 *
	 * @since 2.8.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	protected function save( Template $template, $request ) {
		if ( null !== $request['name'] ) {
			$template->name = sanitize_text_field( (string) $request['name'] );
		}
		if ( null !== $request['description'] ) {
			$template->description = sanitize_textarea_field( (string) $request['description'] );
		}
		if ( null !== $request['html'] ) {
			$template->html = wp_kses_post( (string) $request['html'] );
		}

		$saved = $template->save();
		if ( is_wp_error( $saved ) ) {
			$saved->add_data( array( 'status' => 400 ) );
			return $saved;
		}

		/**
		 * Fires after a template is saved through the REST API.
		 *
		 * @param Template         $template The template.
		 * @param \WP_REST_Request $request  The request.
		 *
		 * @since 2.8.0
		 */
		do_action( 'sende_rest_template_saved', $template, $request );

		return rest_ensure_response( $template->to_editor() );
	}

	/**
	 * Not-found error.
	 *
	 * @since 2.8.0
	 * @return \WP_Error
	 */
	protected function not_found() {
		return new \WP_Error( 'not_found', __( 'Template not found.', 'send-emails' ), array( 'status' => 404 ) );
	}
}
