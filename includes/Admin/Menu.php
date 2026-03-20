<?php

namespace SendEmails\Admin;

use SendEmails\Admin\ListTables\ContactsTable;

defined( 'ABSPATH' ) || exit;

/**
 * Class Menu
 *
 * @since 1.0.0
 * @package SendEmails\Admin
 */
class Menu {

	/**
	 * Constructor
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_contacts_menu' ) );
		add_action( 'admin_menu', array( $this, 'add_tags_menu' ) );
		add_filter( 'parent_file', array( $this, 'fix_taxonomy_highlight' ) );
		add_filter( 'submenu_file', array( $this, 'fix_taxonomy_submenu_file' ) );
	}

	/**
	 * Add contacts menu.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function add_contacts_menu() {
		$load = add_submenu_page(
			'send-emails',
			__( 'Contacts', 'send-emails' ),
			__( 'Contacts', 'send-emails' ),
			'manage_options',
			'sende-contacts',
			array( $this, 'contacts_page' ),
		);

		// Load screen options.
		add_action( 'load-' . $load, array( __CLASS__, 'load_pages' ) );
	}

	/**
	 * Load pages & set screen options.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function load_pages() {
		$screen = get_current_screen();

		if ( 'send-emails_page_sende-contacts' === $screen->id ) {
			add_screen_option(
				'per_page',
				array(
					'label'   => __( 'Contacts per page', 'send-emails' ),
					'default' => 20,
					'option'  => 'sende_contacts_per_page',
				)
			);
		}
	}

	/**
	 * Render contacts page.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function contacts_page() {
		$edit    = self::is_edit_screen();
		$contact = ! empty( $edit ) ? sende_get_contact( $edit ) : '';

		if ( ! empty( $edit ) && empty( $contact ) ) {
			wp_safe_redirect( remove_query_arg( 'edit' ) );
			exit();
		}

		if ( self::is_add_screen() ) {
			include __DIR__ . '/views/add-contact.php';
		} elseif ( $edit ) {
			include __DIR__ . '/views/edit-contact.php';
		} else {
			$list_table = new ContactsTable();
			$list_table->prepare_items();
			include __DIR__ . '/views/contacts.php';
		}
	}

	/**
	 * Add tags submenu
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function add_tags_menu() {
		add_submenu_page(
			'send-emails',
			__( 'Tags', 'send-emails' ),
			__( '└ Tags', 'send-emails' ),
			'manage_options',
			'edit-tags.php?taxonomy=sende_contact_tag&post_type=sende_contact',
		);
	}

	/**
	 * Fix the submenu highlight for custom taxonomy pages.
	 *
	 * @param string $parent_file The parent menu slug.
	 *
	 * @return mixed|string
	 */
	public function fix_taxonomy_highlight( $parent_file ) {
		global $current_screen;

		if ( 'sende_contact_tag' === $current_screen->taxonomy ) {
			$parent_file = 'send-emails';
		}

		return $parent_file;
	}

	/**
	 * Fix the submenu file for custom taxonomy pages.
	 *
	 * @param string $submenu_file The submenu slug.
	 *
	 * @return mixed|string
	 */
	public function fix_taxonomy_submenu_file( $submenu_file ) {
		global $current_screen;

		if ( 'sende_contact_tag' === $current_screen->taxonomy ) {
			$submenu_file = 'edit-tags.php?taxonomy=sende_contact_tag&post_type=sende_contact';
		}

		return $submenu_file;
	}

	/**
	 * Check whether current page is add screen or not.
	 *
	 * @since 1.0.0
	 * @return bool True if add screen, false otherwise.
	 */
	public static function is_add_screen() {
		return filter_input( INPUT_GET, 'add' ) !== null;
	}

	/**
	 * Check whether current page is edit screen or not.
	 *
	 * @since 1.0.0
	 * @return false|int The ID if edit screen, false otherwise.
	 */
	public static function is_edit_screen() {
		return filter_input( INPUT_GET, 'edit', FILTER_VALIDATE_INT );
	}
}
