<?php

namespace SendEmails;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * The main plugin class.
 *
 * @since 1.0.0
 * @package SendEmails
 */
class Plugin {

	/**
	 * Plugin file path.
	 *
	 * @var string
	 * @since 1.0.0
	 */
	protected $file;

	/**
	 * Plugin version.
	 *
	 * @var string
	 * @since 1.0.0
	 */
	protected $version = '1.0.0';

	/**
	 * The single instance of the class.
	 *
	 * @var self
	 * @since 1.0.0
	 */
	public static $instance;

	/**
	 * Gets the single instance of the class.
	 * This method is used to create a new instance of the class.
	 *
	 * @param string $file The plugin file path.
	 * @param string $version The plugin version.
	 *
	 * @since 1.0.0
	 * @return static
	 */
	final public static function create( $file, $version = '1.0.0' ) {
		if ( null === self::$instance ) {
			self::$instance = new static( $file, $version );
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 *
	 * @param string $file The plugin file path.
	 * @param string $version The plugin version.
	 *
	 * @since 1.0.0
	 */
	protected function __construct( $file, $version ) {
		$this->file    = $file;
		$this->version = $version;
		$this->define_constants();
		$this->includes();
		$this->init_hooks();
	}

	/**
	 * Define plugin constants.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	protected function define_constants() {
		// Define the plugin version.
		if ( ! defined( 'SENDEMAILS_VERSION' ) ) {
			define( 'SENDEMAILS_VERSION', $this->version );
		}

		// Define the plugin file.
		if ( ! defined( 'SENDEMAILS_FILE' ) ) {
			define( 'SENDEMAILS_FILE', $this->file );
		}

		// Define the plugin path.
		if ( ! defined( 'SENDEMAILS_PATH' ) ) {
			define( 'SENDEMAILS_PATH', plugin_dir_path( SENDEMAILS_FILE ) );
		}

		// Define the plugin URL.
		if ( ! defined( 'SENDEMAILS_URL' ) ) {
			define( 'SENDEMAILS_URL', plugin_dir_url( SENDEMAILS_FILE ) );
		}

		// Define the plugin assets path.
		if ( ! defined( 'SENDEMAILS_ASSETS_PATH' ) ) {
			define( 'SENDEMAILS_ASSETS_PATH', SENDEMAILS_PATH . 'assets/' );
		}

		// Define the plugin assets URL.
		if ( ! defined( 'SENDEMAILS_ASSETS_URL' ) ) {
			define( 'SENDEMAILS_ASSETS_URL', SENDEMAILS_URL . 'assets/' );
		}
	}

	/**
	 * Include the required files.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	protected function includes() {
		require_once __DIR__ . '/functions.php';
	}

	/**
	 * Initialize the plugin hooks.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	protected function init_hooks() {
		register_activation_hook( SENDEMAILS_FILE, array( $this, 'activate' ) );
		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'admin_notices', array( $this, 'display_flash_notices' ), 12 );
		add_action( 'init', array( $this, 'init' ), 0 );
	}

	/**
	 * Activate the plugin.
	 * This method is called when the plugin is activated.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function activate() {
		update_option( 'sendemails_version', SENDEMAILS_VERSION );

		// Default settings.
		$from_email       = 'email@' . wp_parse_url( get_site_url(), PHP_URL_HOST );
		$default_settings = array(
			'from_name'  => get_bloginfo( 'name' ),
			'from_email' => $from_email,
		);
		// Update the default settings.
		update_option( 'sendemails_settings', $default_settings );
	}

	/**
	 * Load the plugin text domain.
	 * This method is used to load the plugin text domain.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'send-emails', false, dirname( plugin_basename( SENDEMAILS_FILE ) ) . '/languages' );
	}

	/**
	 * Add a flash notice.
	 *
	 * @param string  $notice Notice message.
	 * @param string  $type This can be "info", "warning", "error" or "success", "success" as default.
	 * @param boolean $dismissible Whether the notice is-dismissible or not.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function flash_notice( $notice = '', $type = 'success', $dismissible = true ) {
		$notices          = get_option( 'sendemails_flash_notices', array() );
		$dismissible_text = ( $dismissible ) ? 'is-dismissible' : '';

		// Add new notice.
		array_push(
			$notices,
			array(
				'notice'      => wp_kses_post( $notice ),
				'type'        => sanitize_key( $type ),
				'dismissible' => $dismissible_text,
			)
		);

		// Update the notices array.
		update_option( 'sendemails_flash_notices', $notices );
	}

	/**
	 * Display flash notices after that, remove the option to prevent notices being displayed forever.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function display_flash_notices() {
		$notices = get_option( 'sendemails_flash_notices', array() );

		foreach ( $notices as $notice ) {
			echo wp_kses_post(
				sprintf(
					'<div class="notice notice-%1$s %2$s"><p>%3$s</p></div>',
					esc_attr( $notice['type'] ),
					esc_attr( $notice['dismissible'] ),
					esc_html( $notice['notice'] ),
				)
			);
		}

		// Reset options to prevent notices being displayed forever.
		if ( ! empty( $notices ) ) {
			delete_option( 'sendemails_flash_notices', array() );
		}
	}

	/**
	 * Initialize the plugin.
	 * This method is used to initialize the plugin.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function init() {
		new PostTypes();

		// Load the admin classes if it's an admin area.
		if ( is_admin() ) {
			new Admin\Admin();
			new Admin\Menu();
			new Admin\Actions();
		}
	}
}
