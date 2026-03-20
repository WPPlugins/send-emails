<?php

namespace SendEmails;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Class PostTypes.
 * Responsible for registering custom post types.
 *
 * @since 1.1.0
 * @package SendEmails
 */
class PostTypes {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_cpt' ) );
	}

	/**
	 * Register custom post types.
	 * This will register the contact post type.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function register_cpt() {
		$labels = array(
			'name'               => _x( 'Contacts', 'post type general name', 'send-emails' ),
			'singular_name'      => _x( 'Contact', 'post type singular name', 'send-emails' ),
			'menu_name'          => _x( 'Contacts', 'admin menu', 'send-emails' ),
			'name_admin_bar'     => _x( 'Contact', 'add new on admin bar', 'send-emails' ),
			'add_new'            => _x( 'Add New', 'contact', 'send-emails' ),
			'add_new_item'       => __( 'Add New Contact', 'send-emails' ),
			'new_item'           => __( 'New Contact', 'send-emails' ),
			'edit_item'          => __( 'Edit Contact', 'send-emails' ),
			'view_item'          => __( 'View Contact', 'send-emails' ),
			'all_items'          => __( 'All Contacts', 'send-emails' ),
			'search_items'       => __( 'Search Contacts', 'send-emails' ),
			'parent_item_colon'  => __( 'Parent Contacts:', 'send-emails' ),
			'not_found'          => __( 'No contacts found.', 'send-emails' ),
			'not_found_in_trash' => __( 'No contacts found in Trash.', 'send-emails' ),
		);

		$args = array(
			'labels'              => apply_filters( 'sende_contact_post_type_labels', $labels ),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => false,
			'show_in_menu'        => false,
			'show_in_nav_menus'   => false,
			'query_var'           => false,
			'can_export'          => false,
			'rewrite'             => false,
			'capability_type'     => 'post',
			'has_archive'         => false,
			'hierarchical'        => false,
			'menu_position'       => null,
			'supports'            => array(),
		);

		register_post_type( 'sende_contact', apply_filters( 'sende_contact_post_type_args', $args ) );

		// Register a custom taxonomy 'tag' for contact post type.
		$tax_labels = array(
			'name'                  => _x( 'Contact Tags', 'taxonomy general name', 'send-emails' ),
			'singular_name'         => _x( 'Contact Tag', 'taxonomy singular name', 'send-emails' ),
			'menu_name'             => _x( 'Contact Tags', 'admin menu', 'send-emails' ),
			'all_items'             => __( 'All Contact Tags', 'send-emails' ),
			'edit_item'             => __( 'Edit Contact Tag', 'send-emails' ),
			'view_item'             => __( 'View Contact Tag', 'send-emails' ),
			'update_item'           => __( 'Update Contact Tag', 'send-emails' ),
			'add_new_item'          => __( 'Add New Contact Tag', 'send-emails' ),
			'new_item_name'         => __( 'New Contact Tag Name', 'send-emails' ),
			'search_items'          => __( 'Search Contact Tags', 'send-emails' ),
			'not_found'             => __( 'No contact tags found.', 'send-emails' ),
			'no_terms'              => __( 'No contact tags', 'send-emails' ),
			'items_list_navigation' => __( 'Contact Tags list navigation', 'send-emails' ),
			'items_list'            => __( 'Contact Tags list', 'send-emails' ),
			'back_to_items'         => __( '&larr; Go to Contact Tags', 'send-emails' ),
		);

		$tax_args = array(
			'labels'             => apply_filters( 'sende_contact_tag_taxonomy_labels', $tax_labels ),
			'public'             => false,
			'publicly_queryable' => false,
			'show_ui'            => true,
			'show_in_menu'       => false,
			'show_in_nav_menus'  => false,
			'show_in_rest'       => false,
			'show_tagcloud'      => false,
			'show_in_quick_edit' => false,
			'show_admin_column'  => false,
			'hierarchical'       => false,
			'rewrite'            => false,
			'query_var'          => false,
			'capabilities'       => array(
				'manage_terms' => 'manage_options',
				'edit_terms'   => 'manage_options',
				'delete_terms' => 'manage_options',
				'assign_terms' => 'manage_options',
			),
		);

		register_taxonomy( 'sende_contact_tag', 'sende_contact', apply_filters( 'sende_contact_tag_taxonomy_args', $tax_args ) );
	}
}
