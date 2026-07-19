<?php
/**
 * REST controller base class.
 *
 * @since 2.0.0
 * @package SendEmails\API
 */

namespace SendEmails\API;

defined( 'ABSPATH' ) || exit;

/**
 * Class Controller.
 *
 * Base class for all sende/v1 REST controllers.
 *
 * @since 2.0.0
 */
abstract class Controller extends \WP_REST_Controller {

	/**
	 * REST namespace.
	 *
	 * @var string
	 */
	protected $namespace = 'sende/v1';

	/**
	 * Check whether the current user can manage the plugin.
	 *
	 * @since 2.0.0
	 * @return true|\WP_Error
	 */
	public function check_permission() {
		if ( ! current_user_can( sende_get_capability() ) ) {
			return new \WP_Error(
				'rest_forbidden',
				__( 'Sorry, you are not allowed to do that.', 'send-emails' ),
				array( 'status' => rest_authorization_required_code() )
			);
		}

		return true;
	}

	/**
	 * Permission callback for collection and item routes.
	 *
	 * @since 2.0.0
	 * @return true|\WP_Error
	 */
	public function get_items_permissions_check( $request ) {
		return $this->check_permission();
	}

	/**
	 * Permission callback for single item routes.
	 *
	 * @since 2.0.0
	 * @return true|\WP_Error
	 */
	public function get_item_permissions_check( $request ) {
		return $this->check_permission();
	}

	/**
	 * Permission callback for create routes.
	 *
	 * @since 2.0.0
	 * @return true|\WP_Error
	 */
	public function create_item_permissions_check( $request ) {
		return $this->check_permission();
	}

	/**
	 * Permission callback for update routes.
	 *
	 * @since 2.0.0
	 * @return true|\WP_Error
	 */
	public function update_item_permissions_check( $request ) {
		return $this->check_permission();
	}

	/**
	 * Permission callback for delete routes.
	 *
	 * @since 2.0.0
	 * @return true|\WP_Error
	 */
	public function delete_item_permissions_check( $request ) {
		return $this->check_permission();
	}
}
