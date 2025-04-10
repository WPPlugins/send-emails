<?php
/**
 * Plugin Name:       Send Emails
 * Plugin URI:        https://beautifulplugins.com/send-emails/
 * Description:       Send Emails is a powerful and easy-to-use WordPress plugin that helps you manage email marketing directly from your WordPress dashboard.
 * Version:           1.0.1
 * Requires at least: 5.0
 * Requires PHP:      7.4
 * Author:            BeautifulPlugins
 * Author URI:        https://beautifulplugins.com
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       send-emails
 * Domain Path:       /languages
 * Tested up to:      6.7
 *
 * @package SendEmails
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 */

use SendEmails\Plugin;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Optimized autoload classes.
 *
 * @since 1.0.0
 */
require_once __DIR__ . '/vendor/autoload.php';

/**
 * Get the plugin instance.
 *
 * @since 1.0.0
 * @return Plugin
 */
function sendemails_init() {
	return Plugin::create( __FILE__, '1.0.1' );
}

// Initialize the plugin.
sendemails_init();
