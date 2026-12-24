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
	'sende_campaignmeta',
	'sende_automations',
	'sende_automation_runs',
	'sende_templates',
);

foreach ( $sende_tables as $sende_table ) {
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}{$sende_table}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

// Remove legacy v1.x CPT contacts and their meta (left over if the cleanup never finished).
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query( "DELETE pm FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE p.post_type = 'sende_contact'" );
$wpdb->query( "DELETE tr FROM {$wpdb->term_relationships} tr INNER JOIN {$wpdb->posts} p ON p.ID = tr.object_id WHERE p.post_type = 'sende_contact'" );
$wpdb->query( "DELETE FROM {$wpdb->posts} WHERE post_type = 'sende_contact'" );

// Remove legacy taxonomy terms with SQL (the taxonomy is no longer registered).
$sende_term_ids = $wpdb->get_col( "SELECT term_id FROM {$wpdb->term_taxonomy} WHERE taxonomy = 'sende_contact_tag'" );
$wpdb->query( "DELETE tr FROM {$wpdb->term_relationships} tr INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id WHERE tt.taxonomy = 'sende_contact_tag'" );
$wpdb->query( "DELETE FROM {$wpdb->term_taxonomy} WHERE taxonomy = 'sende_contact_tag'" );
if ( ! empty( $sende_term_ids ) ) {
	$sende_term_ids = implode( ',', array_map( 'absint', $sende_term_ids ) );
	$wpdb->query( "DELETE FROM {$wpdb->termmeta} WHERE term_id IN ( {$sende_term_ids} ) AND term_id NOT IN ( SELECT term_id FROM {$wpdb->term_taxonomy} )" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$wpdb->query( "DELETE FROM {$wpdb->terms} WHERE term_id IN ( {$sende_term_ids} ) AND term_id NOT IN ( SELECT term_id FROM {$wpdb->term_taxonomy} )" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}
// phpcs:enable

// Delete plugin options (current names plus the pre-2.6 `sendemails_*` names).
$sende_options = array(
	'sende_version',
	'sende_db_version',
	'sende_settings',
	'sende_flash_notices',
	'sende_migration_status',
	'sende_tags_migrated',
	'sende_legacy_cleanup',
	'sende_attributed_revenue',
	'sende_integrations',
	'sende_api_key',
	'sende_installed_at',
	'sende_review_unlocked',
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
wp_clear_scheduled_hook( 'sende_cleanup_legacy_contacts' );

// Remove admin notice state (dismissed / remind-later flags).
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'sende\_notice\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
delete_transient( 'sende_notices_last_cleanup' );
