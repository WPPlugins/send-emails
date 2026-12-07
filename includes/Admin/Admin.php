<?php

namespace SendEmails\Admin;

use SendEmails\Models\Campaign;
use SendEmails\Models\Contact;
use SendEmails\Models\Email;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * The main admin class.
 *
 * Registers the top-level menu and settings page, and enqueues the React
 * admin app that renders every plugin screen.
 *
 * @since 1.0.0
 * @package SendEmails/Admin
 */
class Admin {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_menu', array( $this, 'add_settings_page' ), 99 );
		add_action( 'admin_menu', array( $this, 'add_go_pro_page' ), PHP_INT_MAX );
		add_filter( 'plugin_action_links_' . plugin_basename( SENDEMAILS_FILE ), array( $this, 'plugin_action_links' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
	}

	/**
	 * Whether Send Emails Pro is active.
	 *
	 * @since 2.9.2
	 * @return bool
	 */
	public static function is_pro_active() {
		return defined( 'SENDEMAILS_PRO_VERSION' );
	}

	/**
	 * Get the Pro sales page URL with UTM parameters.
	 *
	 * @param string $medium The utm_medium value.
	 * @param string $campaign The utm_campaign value.
	 *
	 * @since 2.9.2
	 * @return string
	 */
	public static function get_pro_url( $medium, $campaign ) {
		return add_query_arg(
			array(
				'utm_source'   => 'plugin',
				'utm_medium'   => $medium,
				'utm_campaign' => $campaign,
				'utm_id'       => 'send-emails',
			),
			'https://beautifulplugins.com/plugins/send-emails-pro/'
		);
	}

	/**
	 * Add "Settings" and (while Pro is inactive) "Go Pro" links on the Plugins screen.
	 *
	 * @param array $links The plugin action links.
	 *
	 * @since 2.9.2
	 * @return array
	 */
	public function plugin_action_links( $links ) {
		$action_links = array(
			'settings' => sprintf(
				'<a href="%1$s">%2$s</a>',
				esc_url( admin_url( 'admin.php?page=sende-settings' ) ),
				esc_html__( 'Settings', 'send-emails' )
			),
		);

		$action_links = array_merge( $action_links, $links );

		if ( ! self::is_pro_active() ) {
			$action_links['go_pro'] = sprintf(
				'<a href="%1$s" target="_blank" style="color: #39b54a; font-weight: bold;">%2$s</a>',
				esc_url( self::get_pro_url( 'plugin-action', 'go-pro' ) ),
				esc_html__( 'Go Pro', 'send-emails' )
			);
		}

		return $action_links;
	}

	/**
	 * Add the "Upgrade to Pro" submenu item (last) while Pro is inactive.
	 *
	 * @since 2.9.2
	 * @return void
	 */
	public function add_go_pro_page() {
		if ( self::is_pro_active() ) {
			return;
		}

		$hook = add_submenu_page(
			'send-emails',
			__( 'Upgrade to Pro', 'send-emails' ),
			'<span style="color:#00ed77;"><span class="dashicons dashicons-star-filled" style="font-size: 17px"></span> ' . esc_html__( 'Upgrade to Pro', 'send-emails' ) . '</span>',
			sende_get_capability(),
			'sende-go-pro',
			'__return_null'
		);

		if ( $hook ) {
			// Redirect before any admin output is sent.
			add_action( 'load-' . $hook, array( $this, 'go_pro_redirect' ) );
		}
	}

	/**
	 * Redirect the "Upgrade to Pro" submenu page to the Pro sales page.
	 *
	 * @since 2.9.2
	 * @return void
	 */
	public function go_pro_redirect() {
		add_filter(
			'allowed_redirect_hosts',
			static function ( $hosts ) {
				$hosts[] = 'beautifulplugins.com';
				return $hosts;
			}
		);
		wp_safe_redirect( self::get_pro_url( 'admin-menu', 'upgrade' ) );
		exit;
	}

	/**
	 * The admin page hooks the React app is loaded on.
	 *
	 * @since 2.0.0
	 * @return array
	 */
	public static function get_screen_ids() {
		/**
		 * Filter the plugin admin screen IDs.
		 *
		 * Extension point: add-ons registering their own pages under the
		 * Send Emails menu add their hook names here so the app loads.
		 *
		 * @param array $screen_ids The screen IDs.
		 *
		 * @since 2.0.0
		 */
		return apply_filters(
			'sende_admin_screen_ids',
			array(
				'toplevel_page_send-emails',
				'send-emails_page_sende-compose',
				'send-emails_page_sende-campaigns',
				'send-emails_page_sende-templates',
				'send-emails_page_sende-contacts',
				'send-emails_page_sende-tags',
				'send-emails_page_sende-automations',
				'send-emails_page_sende-logs',
				'send-emails_page_sende-integrations',
				'send-emails_page_sende-settings',
			)
		);
	}

	/**
	 * Add admin menu.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function add_menu() {
		add_menu_page(
			__( 'Send Emails', 'send-emails' ),
			__( 'Send Emails', 'send-emails' ),
			sende_get_capability(),
			'send-emails',
			array( $this, 'dashboard_page' ),
			'dashicons-email-alt',
			30
		);

		// Rename the auto-created first submenu item to "Dashboard".
		add_submenu_page(
			'send-emails',
			__( 'Dashboard', 'send-emails' ),
			__( 'Dashboard', 'send-emails' ),
			sende_get_capability(),
			'send-emails',
			array( $this, 'dashboard_page' )
		);
	}

	/**
	 * Add the settings page as the last submenu item.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function add_settings_page() {
		add_submenu_page(
			'send-emails',
			__( 'Settings', 'send-emails' ),
			__( 'Settings', 'send-emails' ),
			sende_get_capability(),
			'sende-settings',
			array( $this, 'settings_page' )
		);
	}

	/**
	 * Render the dashboard page root.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public function dashboard_page() {
		self::render_app( 'dashboard' );
	}

	/**
	 * Render the settings page root.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function settings_page() {
		self::render_app( 'settings' );
	}

	/**
	 * Print the React app root element.
	 *
	 * @param string $page The app page to render.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public static function render_app( $page ) {
		printf( '<div id="sende-admin-root" class="sende-admin-wrap" data-page="%s"></div>', esc_attr( $page ) );
	}

	/**
	 * Enqueue admin scripts and styles.
	 *
	 * @param string $hook The current admin page hook.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function enqueue_scripts( $hook ) {
		if ( ! in_array( $hook, self::get_screen_ids(), true ) ) {
			return;
		}

		$asset_file = SENDEMAILS_ASSETS_PATH . 'js/admin-app.asset.php';
		$asset      = file_exists( $asset_file )
			? require $asset_file
			: array(
				'dependencies' => array(),
				'version'      => SENDEMAILS_VERSION,
			);

		wp_enqueue_script(
			'sende-admin-app',
			SENDEMAILS_ASSETS_URL . 'js/admin-app.js',
			$asset['dependencies'],
			$asset['version'],
			true
		);

		/**
		 * Filter the screens that load the email editor (core TinyMCE +
		 * media library) used by the EmailEditor component.
		 *
		 * @param string[] $screen_ids Screen IDs.
		 *
		 * @since 2.7.0
		 */
		$editor_screens = apply_filters(
			'sende_admin_editor_screen_ids',
			array( 'send-emails_page_sende-compose', 'send-emails_page_sende-campaigns', 'send-emails_page_sende-automations', 'send-emails_page_sende-templates' )
		);
		if ( in_array( $hook, $editor_screens, true ) ) {
			wp_enqueue_editor();
			wp_enqueue_media();
		}

		wp_enqueue_style( 'wp-components' );
		wp_enqueue_style(
			'sende-dataviews',
			SENDEMAILS_ASSETS_URL . 'css/dataviews.css',
			array( 'wp-components' ),
			$asset['version']
		);
		wp_style_add_data( 'sende-dataviews', 'rtl', 'replace' );
		wp_enqueue_style(
			'sende-admin-app',
			SENDEMAILS_ASSETS_URL . 'js/style-admin-app.css',
			array( 'wp-components', 'sende-dataviews' ),
			$asset['version']
		);

		wp_set_script_translations( 'sende-admin-app', 'send-emails', SENDEMAILS_PATH . 'languages' );

		/**
		 * Filter the boot data passed to the React admin app.
		 *
		 * Extension point: add-ons append their own data here and read it
		 * from window.sendeAdmin in JS.
		 *
		 * @param array $data The boot data.
		 *
		 * @since 2.0.0
		 */
		// Forming Forms (recommended form builder): activate it when already
		// installed, otherwise the wordpress.org installer (or its info screen
		// for users who may not install plugins).
		$forming_file = 'forming-form-builder/forming-form-builder.php';
		if ( file_exists( WP_PLUGIN_DIR . '/' . $forming_file ) && current_user_can( 'activate_plugins' ) ) {
			$forming = array(
				'action' => 'activate',
				'url'    => add_query_arg(
					array(
						'action'   => 'activate',
						'plugin'   => rawurlencode( $forming_file ),
						'_wpnonce' => wp_create_nonce( 'activate-plugin_' . $forming_file ),
					),
					self_admin_url( 'plugins.php' )
				),
			);
		} elseif ( current_user_can( 'install_plugins' ) ) {
			$forming = array(
				'action' => 'install',
				'url'    => add_query_arg(
					array(
						'action'   => 'install-plugin',
						'plugin'   => 'forming-form-builder',
						'_wpnonce' => wp_create_nonce( 'install-plugin_forming-form-builder' ),
					),
					self_admin_url( 'update.php' )
				),
			);
		} else {
			$forming = array(
				'action' => 'view',
				'url'    => self_admin_url( 'plugin-install.php?tab=plugin-information&plugin=forming-form-builder' ),
			);
		}

		$data = apply_filters(
			'sende_admin_app_data',
			array(
				'version'               => SENDEMAILS_VERSION,
				'statuses'              => Contact::get_statuses(),
				'engagementLevels'      => \SendEmails\Emails\Engagement::get_levels(),
				'emailTemplates'        => \SendEmails\Emails\Templates::get_boot_data(),
				'templatesUrl'          => admin_url( 'admin.php?page=sende-templates' ),
				'siteName'              => get_bloginfo( 'name' ),
				'subscribeApiEnabled'   => (bool) sende_get_settings( 'enable_subscribe_api', false ),
				'pluginInstallUrl'      => current_user_can( 'install_plugins' ) ? self_admin_url( 'plugin-install.php' ) : '',
				'emailStatuses'         => Email::get_statuses(),
				'campaignStatuses'      => Campaign::get_statuses(),
				'mergeTags'             => array_keys( \SendEmails\Emails\MergeTags::get_values() ),
				'mappableFields'        => \SendEmails\Integrations\FormIntegration::get_mappable_fields(),
				'automation'            => array(
					'triggers'   => \SendEmails\Automations\Engine::get_triggers(),
					'steps'      => \SendEmails\Automations\Engine::get_step_types(),
					'conditions' => \SendEmails\Automations\Engine::get_condition_types(),
					'statuses'   => \SendEmails\Models\AutomationRun::get_statuses(),
				),
				'forming'               => $forming,
				'countries'             => sende_get_countries(),
				'composeUrl'            => admin_url( 'admin.php?page=sende-compose' ),
				// Header nav. Items sharing a `group` render as one dropdown (labels in
				// menuGroups) at the position of the group's first item.
				'menu'                  => array(
					array(
						'page'  => 'dashboard',
						'label' => __( 'Dashboard', 'send-emails' ),
						'url'   => admin_url( 'admin.php?page=send-emails' ),
					),
					array(
						'page'  => 'campaigns',
						'label' => __( 'Campaigns', 'send-emails' ),
						'url'   => admin_url( 'admin.php?page=sende-campaigns' ),
						'group' => 'emails',
					),
					array(
						'page'  => 'automations',
						'label' => __( 'Automations', 'send-emails' ),
						'url'   => admin_url( 'admin.php?page=sende-automations' ),
						'group' => 'emails',
					),
					array(
						'page'  => 'compose',
						'label' => __( 'Compose', 'send-emails' ),
						'url'   => admin_url( 'admin.php?page=sende-compose' ),
						'group' => 'emails',
					),
					array(
						'page'  => 'templates',
						'label' => __( 'Templates', 'send-emails' ),
						'url'   => admin_url( 'admin.php?page=sende-templates' ),
					),
					array(
						'page'  => 'contacts',
						'label' => __( 'Contacts', 'send-emails' ),
						'url'   => admin_url( 'admin.php?page=sende-contacts' ),
						'group' => 'audience',
					),
					array(
						'page'  => 'tags',
						'label' => __( 'Tags', 'send-emails' ),
						'url'   => admin_url( 'admin.php?page=sende-tags' ),
						'group' => 'audience',
					),
					array(
						'page'  => 'logs',
						'label' => __( 'Logs', 'send-emails' ),
						'url'   => admin_url( 'admin.php?page=sende-logs' ),
					),
					array(
						'page'  => 'settings',
						'label' => __( 'Settings', 'send-emails' ),
						'url'   => admin_url( 'admin.php?page=sende-settings' ),
						'group' => 'settings',
					),
					array(
						'page'  => 'integrations',
						'label' => __( 'Integrations', 'send-emails' ),
						'url'   => admin_url( 'admin.php?page=sende-integrations' ),
						'group' => 'settings',
					),
				),
				'menuGroups'            => array(
					'emails'   => __( 'Emails', 'send-emails' ),
					'audience' => __( 'Audience', 'send-emails' ),
					'settings' => __( 'Settings', 'send-emails' ),
				),
				// Header "+ New" menu; pages open their editor for ?action=new.
				'newActions'            => array(
					array(
						'label' => __( 'Campaign', 'send-emails' ),
						'url'   => admin_url( 'admin.php?page=sende-campaigns&action=new' ),
					),
					array(
						'label' => __( 'Automation', 'send-emails' ),
						'url'   => admin_url( 'admin.php?page=sende-automations&action=new' ),
					),
					array(
						'label' => __( 'Email', 'send-emails' ),
						'url'   => admin_url( 'admin.php?page=sende-compose' ),
					),
					array(
						'label' => __( 'Template', 'send-emails' ),
						'url'   => admin_url( 'admin.php?page=sende-templates&action=new' ),
					),
					array(
						'label' => __( 'Contact', 'send-emails' ),
						'url'   => admin_url( 'admin.php?page=sende-contacts&action=new' ),
					),
				),
				'supportUrl'            => 'https://beautifulplugins.com/support/',
				'upgradeUrl'            => 'https://beautifulplugins.com/plugins/send-emails-pro/',
				/**
				 * Filter the admin pages that show the right-hand sidebar
				 * (Pro promo, support, other plugins). Keep list pages out.
				 *
				 * @param string[] $pages Page slugs.
				 *
				 * @since 2.7.0
				 */
				'sidebarPages'          => array_values( (array) apply_filters( 'sende_admin_sidebar_pages', array( 'settings' ) ) ),
				'links'                 => array(
					'pro'     => add_query_arg(
						array(
							'utm_source'   => 'plugin',
							'utm_medium'   => 'sidebar',
							'utm_campaign' => 'go-pro',
						),
						'https://beautifulplugins.com/plugins/send-emails-pro/'
					),
					'docs'    => 'https://beautifulplugins.com/docs/send-emails/',
					'support' => 'https://beautifulplugins.com/support/',
					'review'  => 'https://wordpress.org/support/plugin/send-emails/reviews/#new-post',
				),
			)
		);

		wp_add_inline_script(
			'sende-admin-app',
			'window.sendeAdmin = ' . wp_json_encode( $data ) . ';',
			'before'
		);
	}
}
