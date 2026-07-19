<?php
/**
 * Uninstall handler.
 *
 * Removes all plugin data (custom tables, options, legacy CPT rows) but only
 * when the user opted in via the "Delete data on uninstall" setting.
 *
 * @since 2.0.0
 * @package SendEmails
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$sende_settings = get_option( 'sende_settings', array() );

// Pre-2.6 installs that never loaded 2.6+ still hold the legacy option name.
if ( empty( $sende_settings ) ) {
	$sende_settings = get_option( 'sendemails_settings', array() );
}

// Bail unless the user explicitly opted in to data removal.
if ( empty( $sende_settings['delete_data'] ) ) {
	return;
}

global $wpdb;

// Drop the custom tables.
$sende_tables = array(
	'sende_contacts',
	'sende_contactmeta',
	'sende_tags',
	'sende_contact_tags',
	'sende_emails',
	'sende_emailmeta',
	'sende_campaigns',
	'sende_automations',
	'sende_automation_runs',
);

foreach ( $sende_tables as $sende_table ) {
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}{$sende_table}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

// Remove legacy v1.x CPT contacts and their meta.
$sende_post_ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'sende_contact'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
foreach ( $sende_post_ids as $sende_post_id ) {
	wp_delete_post( (int) $sende_post_id, true );
}

// Remove legacy taxonomy terms.
$sende_terms = get_terms(
	array(
		'taxonomy'   => 'sende_contact_tag',
		'hide_empty' => false,
		'fields'     => 'ids',
	)
);
if ( ! is_wp_error( $sende_terms ) ) {
	foreach ( $sende_terms as $sende_term_id ) {
		wp_delete_term( (int) $sende_term_id, 'sende_contact_tag' );
	}
}

// Delete plugin options (current names plus the pre-2.6 `sendemails_*` names).
$sende_options = array(
	'sende_version',
	'sende_db_version',
	'sende_settings',
	'sende_flash_notices',
	'sende_migration_status',
	'sende_tags_migrated',
	'sende_attributed_revenue',
	'sende_integrations',
	'sendemails_version',
	'sendemails_db_version',
	'sendemails_settings',
	'sendemails_flash_notices',
	'sendemails_migration_status',
	'sendemails_tags_migrated',
	'sendemails_attributed_revenue',
	'sendemails_integrations',
);

foreach ( $sende_options as $sende_option ) {
	delete_option( $sende_option );
}

// Remove any leftover import session state.
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'sende\\_import\\_%' OR option_name LIKE 'sendemails\\_import\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

// Clear scheduled migration events.
wp_clear_scheduled_hook( 'sende_migrate_cpt_contacts' );
