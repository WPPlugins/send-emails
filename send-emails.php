<?php
/**
 * Plugin Name:       Send Emails
 * Plugin URI:        https://beautifulplugins.com/plugins/send-emails-pro/
 * Description:       Send Emails is a powerful and easy-to-use WordPress plugin that helps you manage email marketing directly from your WordPress dashboard.
 * Version:           2.5.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Tested up to:      7.0
 * Author:            BeautifulPlugins
 * Author URI:        https://beautifulplugins.com
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       send-emails
 * Domain Path:       /languages
 *
 * @package SendEmails
 */

use SendEmails\Plugin;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

// Autoload optimized classes.
require_once __DIR__ . '/vendor/autoload.php';

/**
 * Get the plugin instance.
 *
 * @since 1.0.0
 * @return Plugin The plugin instance.
 */
function send_emails() {
	return Plugin::create( __FILE__, '2.5.0' );
}

// Initialize the plugin.
send_emails();
