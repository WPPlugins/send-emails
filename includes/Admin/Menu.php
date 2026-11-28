<?php

namespace SendEmails\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Class Menu
 *
 * Registers the Compose, Contacts, Tags and Logs submenu pages, all
 * rendered by the React admin app. (Dashboard and Settings live in Admin.)
 *
 * @since 1.0.0
 * @package SendEmails\Admin
 */
class Menu {

	/**
	 * Constructor
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menus' ) );
	}

	/**
	 * Register the submenu pages in display order.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public function register_menus() {
		add_submenu_page(
			'send-emails',
			__( 'Campaigns', 'send-emails' ),
			__( 'Campaigns', 'send-emails' ),
			sende_get_capability(),
			'sende-campaigns',
			array( $this, 'campaigns_page' )
		);

		add_submenu_page(
			'send-emails',
			__( 'Automations', 'send-emails' ),
			__( 'Automations', 'send-emails' ),
			sende_get_capability(),
			'sende-automations',
			array( $this, 'automations_page' )
		);

		add_submenu_page(
			'send-emails',
			__( 'Compose', 'send-emails' ),
			__( 'Compose', 'send-emails' ),
			sende_get_capability(),
			'sende-compose',
			array( $this, 'compose_page' )
		);

		add_submenu_page(
			'send-emails',
			__( 'Email Templates', 'send-emails' ),
			__( 'Templates', 'send-emails' ),
			sende_get_capability(),
			'sende-templates',
			array( $this, 'templates_page' )
		);

		add_submenu_page(
			'send-emails',
			__( 'Contacts', 'send-emails' ),
			__( 'Contacts', 'send-emails' ),
			sende_get_capability(),
			'sende-contacts',
			array( $this, 'contacts_page' )
		);

		add_submenu_page(
			'send-emails',
			__( 'Tags', 'send-emails' ),
			__( '└ Tags', 'send-emails' ),
			sende_get_capability(),
			'sende-tags',
			array( $this, 'tags_page' )
		);

		add_submenu_page(
			'send-emails',
			__( 'Logs', 'send-emails' ),
			__( 'Logs', 'send-emails' ),
			sende_get_capability(),
			'sende-logs',
			array( $this, 'logs_page' )
		);

		add_submenu_page(
			'send-emails',
			__( 'Integrations', 'send-emails' ),
			__( 'Integrations', 'send-emails' ),
			sende_get_capability(),
			'sende-integrations',
			array( $this, 'integrations_page' )
		);
	}

	/**
	 * Render compose page.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public function compose_page() {
		Admin::render_app( 'compose' );
	}

	/**
	 * Render campaigns page.
	 *
	 * @since 2.2.0
	 * @return void
	 */
	public function campaigns_page() {
		Admin::render_app( 'campaigns' );
	}

	/**
	 * Render the email templates page.
	 *
	 * @since 2.8.0
	 * @return void
	 */
	public function templates_page() {
		Admin::render_app( 'templates' );
	}

	/**
	 * Render contacts page.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function contacts_page() {
		Admin::render_app( 'contacts' );
	}

	/**
	 * Render tags page.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function tags_page() {
		Admin::render_app( 'tags' );
	}

	/**
	 * Render automations page.
	 *
	 * @since 2.4.0
	 * @return void
	 */
	public function automations_page() {
		Admin::render_app( 'automations' );
	}

	/**
	 * Render email logs page.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public function logs_page() {
		Admin::render_app( 'logs' );
	}

	/**
	 * Render integrations page.
	 *
	 * @since 2.3.0
	 * @return void
	 */
	public function integrations_page() {
		Admin::render_app( 'integrations' );
	}
}
