<?php
/**
 * Tags REST controller.
 *
 * @since 2.0.0
 * @package SendEmails\API
 */

namespace SendEmails\API;

use SendEmails\Models\Tag;

defined( 'ABSPATH' ) || exit;

/**
 * Class Tags.
 *
 * CRUD for tags backed by the Tag model.
 *
 * @since 2.0.0
 */
class Tags extends Controller {

	/**
	 * Route base.
	 *
	 * @var string
	 */
	protected $rest_base = 'tags';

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
	 * Get tags.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.0.0
	 * @return \WP_REST_Response
	 */
	public function get_items( $request ) {
		$args = array(
			'search'   => $request['search'],
			'orderby'  => $request['orderby'] ? $request['orderby'] : 'name',
			'order'    => $request['order'] ? $request['order'] : 'ASC',
			'per_page' => null !== $request['per_page'] ? (int) $request['per_page'] : -1,
			'page'     => $request['page'] ? (int) $request['page'] : 1,
		);

		$items = array();
		foreach ( Tag::results( $args ) as $tag ) {
			$items[] = $this->prepare_item( $tag );
		}

		$total    = Tag::count( $args );
		$response = rest_ensure_response( $items );
		$response->header( 'X-WP-Total', (string) $total );

		return $response;
	}

	/**
	 * Create a tag.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.0.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function create_item( $request ) {
		$tag = Tag::insert(
			array(
				'name'        => sanitize_text_field( $request['name'] ),
				'slug'        => sanitize_title( $request['slug'] ),
				'description' => sanitize_textarea_field( (string) $request['description'] ),
			)
		);

		if ( is_wp_error( $tag ) ) {
			$tag->add_data( array( 'status' => 400 ) );
			return $tag;
		}

		return rest_ensure_response( $this->prepare_item( $tag ) );
	}

	/**
	 * Update a tag.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.0.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function update_item( $request ) {
		$tag = Tag::find( (int) $request['id'] );

		if ( ! $tag ) {
			return new \WP_Error( 'not_found', __( 'Tag not found.', 'send-emails' ), array( 'status' => 404 ) );
		}

		foreach ( array( 'name', 'slug', 'description' ) as $field ) {
			if ( null !== $request[ $field ] ) {
				$tag->$field = sanitize_text_field( $request[ $field ] );
			}
		}

		$saved = $tag->save();
		if ( is_wp_error( $saved ) ) {
			$saved->add_data( array( 'status' => 400 ) );
			return $saved;
		}

		return rest_ensure_response( $this->prepare_item( $tag ) );
	}

	/**
	 * Delete a tag.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.0.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function delete_item( $request ) {
		$tag = Tag::find( (int) $request['id'] );

		if ( ! $tag ) {
			return new \WP_Error( 'not_found', __( 'Tag not found.', 'send-emails' ), array( 'status' => 404 ) );
		}

		return rest_ensure_response( array( 'deleted' => $tag->delete() ) );
	}

	/**
	 * Prepare a tag for the response.
	 *
	 * @param Tag $tag The tag.
	 *
	 * @since 2.0.0
	 * @return array
	 */
	protected function prepare_item( $tag ) {
		$data          = $tag->to_array();
		$data['count'] = $tag->get_contact_count();

		/**
		 * Filter the tag REST response data.
		 *
		 * @param array $data The response data.
		 * @param Tag   $tag The tag.
		 *
		 * @since 2.0.0
		 */
		return apply_filters( 'sende_rest_prepare_tag', $data, $tag );
	}
}
