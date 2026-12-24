<?php
/**
 * Installer class.
 *
 * @since 2.0.0
 * @package SendEmails
 */

namespace SendEmails;

use SendEmails\Models\Contact;
use SendEmails\Models\Tag;

defined( 'ABSPATH' ) || exit;

/**
 * Class Installer.
 *
 * Handles table creation, database versioning and the v1.x CPT to
 * custom-table migration (batched in the background via WP-Cron).
 *
 * @since 2.0.0
 */
class Installer {

	/**
	 * Database version option name.
	 *
	 * @since 2.0.0
	 */
	const DB_VERSION_OPTION = 'sende_db_version';

	/**
	 * Current database version.
	 *
	 * @since 2.0.0
	 */
	const DB_VERSION = '2.8.1';

	/**
	 * Migration cron hook.
	 *
	 * @since 2.0.0
	 */
	const MIGRATION_HOOK = 'sende_migrate_cpt_contacts';

	/**
	 * Number of contacts migrated per cron tick.
	 *
	 * @since 2.0.0
	 */
	const MIGRATION_BATCH_SIZE = 50;

	/**
	 * Legacy data cleanup cron hook.
	 *
	 * @since 2.7.0
	 * @var string
	 */
	const CLEANUP_HOOK = 'sende_cleanup_legacy_contacts';

	/**
	 * Number of legacy posts deleted per cleanup tick.
	 *
	 * @since 2.7.0
	 * @var int
	 */
	const CLEANUP_BATCH_SIZE = 200;

	/**
	 * Legacy v1.x post type (no longer registered since 2.7.0).
	 *
	 * @since 2.7.0
	 * @var string
	 */
	const LEGACY_POST_TYPE = 'sende_contact';

	/**
	 * Legacy v1.x taxonomy (no longer registered since 2.7.0).
	 *
	 * @since 2.7.0
	 * @var string
	 */
	const LEGACY_TAXONOMY = 'sende_contact_tag';

	/**
	 * Constructor.
	 *
	 * @since 2.0.0
	 */
	public function __construct() {
		// Rename pre-2.6 options before anything reads the new names.
		self::maybe_rename_legacy_options();

		add_action( 'init', array( $this, 'check_update' ), 5 );
		add_action( self::MIGRATION_HOOK, array( $this, 'run_migration_batch' ) );
		add_action( self::CLEANUP_HOOK, array( $this, 'run_cleanup_batch' ) );
		add_action( 'admin_init', array( $this, 'maybe_run_fallback_batch' ) );
		add_action( 'admin_init', array( $this, 'maybe_run_fallback_cleanup' ) );
	}

	/**
	 * Install the plugin: create tables and set versions.
	 *
	 * Runs on activation and after version bumps.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public static function install() {
		self::create_tables();
		update_option( self::DB_VERSION_OPTION, self::DB_VERSION );
		update_option( 'sende_version', SENDEMAILS_VERSION );

		// Queue the v1.x CPT migration if there is anything to migrate.
		if ( self::needs_migration() && ! wp_next_scheduled( self::MIGRATION_HOOK ) ) {
			update_option( 'sende_migration_status', 'pending' );
			wp_schedule_single_event( time() + 10, self::MIGRATION_HOOK );
		}

		// Queue removal of already-migrated v1.x data (no-op while a migration runs).
		self::maybe_queue_cleanup();
	}

	/**
	 * Rename pre-2.6 options from the legacy `sendemails_*` prefix to the
	 * canonical `sende_*` prefix used everywhere else in the plugin.
	 *
	 * Runs once: the guard is the presence of the old version option and the
	 * absence of the new one. Values (including migration state) carry over
	 * unchanged so a half-finished CPT migration is never re-queued.
	 *
	 * @since 2.6.0
	 * @return void
	 */
	public static function maybe_rename_legacy_options() {
		if ( false === get_option( 'sendemails_version' ) || false !== get_option( 'sende_version' ) ) {
			return;
		}

		$map = array(
			'sendemails_version'            => 'sende_version',
			'sendemails_db_version'         => 'sende_db_version',
			'sendemails_settings'           => 'sende_settings',
			'sendemails_flash_notices'      => 'sende_flash_notices',
			'sendemails_migration_status'   => 'sende_migration_status',
			'sendemails_tags_migrated'      => 'sende_tags_migrated',
			'sendemails_attributed_revenue' => 'sende_attributed_revenue',
			'sendemails_integrations'       => 'sende_integrations',
		);

		// Options written with autoload disabled keep it disabled.
		$no_autoload = array( 'sendemails_attributed_revenue', 'sendemails_integrations' );

		foreach ( $map as $old => $new ) {
			$value = get_option( $old );
			if ( false !== $value && false === get_option( $new ) ) {
				if ( in_array( $old, $no_autoload, true ) ) {
					update_option( $new, $value, false );
				} else {
					update_option( $new, $value );
				}
			}
			delete_option( $old );
		}

		// Carry over any in-flight import session state.
		global $wpdb;
		$wpdb->query( "UPDATE {$wpdb->options} SET option_name = REPLACE( option_name, 'sendemails_import_', 'sende_import_' ) WHERE option_name LIKE 'sendemails\\_import\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		wp_cache_delete( 'alloptions', 'options' );
	}

	/**
	 * Check for database updates on init.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function check_update() {
		$db_version = get_option( self::DB_VERSION_OPTION );

		if ( version_compare( (string) $db_version, self::DB_VERSION, '<' ) ) {
			self::install();

			// 2.8.0 added the contact engagement columns: fill them from the log.
			if ( $db_version && version_compare( (string) $db_version, '2.8.0', '<' ) ) {
				Emails\Engagement::backfill();
			}
		}

		self::maybe_set_installed_at();

		// Re-schedule a stalled migration (lost single event, cleared cron, …).
		if ( in_array( get_option( 'sende_migration_status' ), array( 'pending', 'running' ), true ) && ! wp_next_scheduled( self::MIGRATION_HOOK ) ) {
			wp_schedule_single_event( time() + 30, self::MIGRATION_HOOK );
		}

		// Re-schedule a stalled legacy cleanup.
		if ( 'pending' === get_option( 'sende_legacy_cleanup' ) && ! self::is_migrating() && ! wp_next_scheduled( self::CLEANUP_HOOK ) ) {
			wp_schedule_single_event( time() + 60, self::CLEANUP_HOOK );
		}
	}

	/**
	 * Remember when the plugin was first used (the review request waits a week).
	 *
	 * Sites that installed before 2.9.5 get the date of their first logged
	 * email, or today when nothing was sent yet.
	 *
	 * @since 2.9.5
	 * @return void
	 */
	public static function maybe_set_installed_at() {
		if ( get_option( 'sende_installed_at' ) ) {
			return;
		}

		global $wpdb;
		$first = $wpdb->get_var( "SELECT MIN(created_at) FROM {$wpdb->prefix}sende_emails" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$time  = $first ? (int) get_gmt_from_date( $first, 'U' ) : 0;

		update_option( 'sende_installed_at', $time > 0 ? min( $time, time() ) : time() );
	}

	/**
	 * Run a migration batch inline on admin requests as a WP-Cron fallback.
	 *
	 * Users update from any 1.x version and many hosts have broken or
	 * disabled cron, so the migration must never depend on cron alone. One
	 * batch per minute while an admin is in wp-admin guarantees progress;
	 * the transient throttles parallel requests.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public function maybe_run_fallback_batch() {
		if ( wp_doing_ajax() || wp_doing_cron() ) {
			return;
		}

		if ( ! in_array( get_option( 'sende_migration_status' ), array( 'pending', 'running' ), true ) ) {
			return;
		}

		if ( get_transient( 'sende_migration_lock' ) ) {
			return;
		}

		set_transient( 'sende_migration_lock', 1, MINUTE_IN_SECONDS );
		$this->run_migration_batch();
	}

	/**
	 * Create the plugin tables.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public static function create_tables() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$wpdb->hide_errors();
		$collate = $wpdb->has_cap( 'collation' ) ? $wpdb->get_charset_collate() : '';

		$tables = "
CREATE TABLE {$wpdb->prefix}sende_contacts (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
email varchar(191) NOT NULL,
first_name varchar(100) NOT NULL DEFAULT '',
last_name varchar(100) NOT NULL DEFAULT '',
phone varchar(50) NOT NULL DEFAULT '',
company varchar(191) NOT NULL DEFAULT '',
job_title varchar(191) NOT NULL DEFAULT '',
website varchar(191) NOT NULL DEFAULT '',
country varchar(10) NOT NULL DEFAULT '',
date_of_birth date DEFAULT NULL,
status varchar(20) NOT NULL DEFAULT 'subscribed',
source varchar(50) NOT NULL DEFAULT 'manual',
notes longtext,
user_id bigint(20) unsigned NOT NULL DEFAULT 0,
uuid varchar(36) NOT NULL,
engagement varchar(20) NOT NULL DEFAULT 'new',
unengaged_count smallint(5) unsigned NOT NULL DEFAULT 0,
last_sent_at datetime DEFAULT NULL,
last_opened_at datetime DEFAULT NULL,
last_clicked_at datetime DEFAULT NULL,
created_at datetime DEFAULT NULL,
updated_at datetime DEFAULT NULL,
PRIMARY KEY  (id),
UNIQUE KEY email (email),
UNIQUE KEY uuid (uuid),
KEY status (status),
KEY engagement (engagement),
KEY source (source),
KEY user_id (user_id),
KEY created_at (created_at)
) $collate;
CREATE TABLE {$wpdb->prefix}sende_contactmeta (
meta_id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
sende_contact_id bigint(20) unsigned NOT NULL DEFAULT 0,
meta_key varchar(191) DEFAULT NULL,
meta_value longtext,
PRIMARY KEY  (meta_id),
KEY sende_contact_id (sende_contact_id),
KEY meta_key (meta_key(191))
) $collate;
CREATE TABLE {$wpdb->prefix}sende_tags (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
name varchar(191) NOT NULL,
slug varchar(191) NOT NULL,
description text,
created_at datetime DEFAULT NULL,
updated_at datetime DEFAULT NULL,
PRIMARY KEY  (id),
UNIQUE KEY slug (slug)
) $collate;
CREATE TABLE {$wpdb->prefix}sende_contact_tags (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
contact_id bigint(20) unsigned NOT NULL,
tag_id bigint(20) unsigned NOT NULL,
PRIMARY KEY  (id),
UNIQUE KEY contact_tag (contact_id,tag_id),
KEY tag_id (tag_id)
) $collate;
CREATE TABLE {$wpdb->prefix}sende_emails (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
campaign_id bigint(20) unsigned NOT NULL DEFAULT 0,
automation_id bigint(20) unsigned NOT NULL DEFAULT 0,
contact_id bigint(20) unsigned NOT NULL DEFAULT 0,
recipient varchar(191) NOT NULL DEFAULT '',
subject varchar(255) NOT NULL DEFAULT '',
body longtext,
headers longtext,
attachments longtext,
status varchar(20) NOT NULL DEFAULT 'queued',
opens int(11) unsigned NOT NULL DEFAULT 0,
clicks int(11) unsigned NOT NULL DEFAULT 0,
error text,
token varchar(64) NOT NULL,
sent_at datetime DEFAULT NULL,
created_at datetime DEFAULT NULL,
updated_at datetime DEFAULT NULL,
PRIMARY KEY  (id),
UNIQUE KEY token (token),
KEY campaign_id (campaign_id),
KEY automation_id (automation_id),
KEY contact_id (contact_id),
KEY recipient (recipient),
KEY status (status),
KEY sent_at (sent_at),
KEY created_at (created_at)
) $collate;
CREATE TABLE {$wpdb->prefix}sende_campaigns (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
name varchar(191) NOT NULL DEFAULT '',
subject varchar(255) NOT NULL DEFAULT '',
body longtext,
recipients longtext,
status varchar(20) NOT NULL DEFAULT 'draft',
scheduled_at datetime DEFAULT NULL,
sent_at datetime DEFAULT NULL,
created_at datetime DEFAULT NULL,
updated_at datetime DEFAULT NULL,
PRIMARY KEY  (id),
KEY status (status),
KEY scheduled_at (scheduled_at),
KEY created_at (created_at)
) $collate;
CREATE TABLE {$wpdb->prefix}sende_automations (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
name varchar(191) NOT NULL DEFAULT '',
trigger_type varchar(50) NOT NULL DEFAULT '',
definition longtext,
status varchar(20) NOT NULL DEFAULT 'inactive',
created_at datetime DEFAULT NULL,
updated_at datetime DEFAULT NULL,
PRIMARY KEY  (id),
KEY status (status),
KEY trigger_type (trigger_type)
) $collate;
CREATE TABLE {$wpdb->prefix}sende_automation_runs (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
automation_id bigint(20) unsigned NOT NULL DEFAULT 0,
contact_id bigint(20) unsigned NOT NULL DEFAULT 0,
current_step int(11) unsigned NOT NULL DEFAULT 0,
status varchar(20) NOT NULL DEFAULT 'running',
error text,
next_run_at datetime DEFAULT NULL,
created_at datetime DEFAULT NULL,
updated_at datetime DEFAULT NULL,
PRIMARY KEY  (id),
KEY automation_id (automation_id),
KEY contact_id (contact_id),
KEY status (status),
KEY next_run_at (next_run_at)
) $collate;
CREATE TABLE {$wpdb->prefix}sende_emailmeta (
meta_id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
sende_email_id bigint(20) unsigned NOT NULL DEFAULT 0,
meta_key varchar(191) DEFAULT NULL,
meta_value longtext,
PRIMARY KEY  (meta_id),
KEY sende_email_id (sende_email_id),
KEY meta_key (meta_key(191))
) $collate;
CREATE TABLE {$wpdb->prefix}sende_templates (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
name varchar(191) NOT NULL DEFAULT '',
description text,
html longtext,
created_at datetime DEFAULT NULL,
updated_at datetime DEFAULT NULL,
PRIMARY KEY  (id),
KEY name (name)
) $collate;
CREATE TABLE {$wpdb->prefix}sende_campaignmeta (
meta_id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
sende_campaign_id bigint(20) unsigned NOT NULL DEFAULT 0,
meta_key varchar(191) DEFAULT NULL,
meta_value longtext,
PRIMARY KEY  (meta_id),
KEY sende_campaign_id (sende_campaign_id),
KEY meta_key (meta_key(191))
) $collate;
";

		dbDelta( $tables );
	}

	/**
	 * Register the contact meta table with $wpdb so the metadata API works.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public static function register_tables() {
		global $wpdb;

		$wpdb->sende_contactmeta  = $wpdb->prefix . 'sende_contactmeta';
		$wpdb->sende_emailmeta    = $wpdb->prefix . 'sende_emailmeta';
		$wpdb->sende_campaignmeta = $wpdb->prefix . 'sende_campaignmeta';
		$wpdb->tables[]           = 'sende_contactmeta';
		$wpdb->tables[]           = 'sende_emailmeta';
		$wpdb->tables[]           = 'sende_campaignmeta';
	}

	/**
	 * Whether there are v1.x CPT contacts or taxonomy tags left to migrate.
	 *
	 * @since 2.0.0
	 * @return bool
	 */
	public static function needs_migration() {
		global $wpdb;

		$count = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			"SELECT COUNT(*) FROM {$wpdb->posts} p
			 WHERE p.post_type = 'sende_contact'
			 AND NOT EXISTS ( SELECT 1 FROM {$wpdb->postmeta} pm WHERE pm.post_id = p.ID AND pm.meta_key = '_sende_migrated' )"
		);

		return $count > 0;
	}

	/**
	 * Migrate a batch of CPT contacts into the custom tables.
	 *
	 * Re-schedules itself until nothing is left, then marks the migration done.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function run_migration_batch() {
		global $wpdb;

		update_option( 'sende_migration_status', 'running' );

		// Migrate taxonomy terms to tags once, first.
		if ( ! get_option( 'sende_tags_migrated' ) ) {
			$this->migrate_tags();
			update_option( 'sende_tags_migrated', 1 );
		}

		$post_ids = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"SELECT p.ID FROM {$wpdb->posts} p
				 WHERE p.post_type = 'sende_contact'
				 AND NOT EXISTS ( SELECT 1 FROM {$wpdb->postmeta} pm WHERE pm.post_id = p.ID AND pm.meta_key = '_sende_migrated' )
				 ORDER BY p.ID ASC
				 LIMIT %d",
				self::MIGRATION_BATCH_SIZE
			)
		);

		foreach ( $post_ids as $post_id ) {
			$this->migrate_contact( (int) $post_id );
		}

		if ( self::needs_migration() ) {
			wp_schedule_single_event( time() + 15, self::MIGRATION_HOOK );
		} else {
			update_option( 'sende_migration_status', 'done' );

			/**
			 * Fires when the v1.x CPT migration is finished.
			 *
			 * @since 2.0.0
			 */
			do_action( 'sende_cpt_migration_done' );

			self::maybe_queue_cleanup();
		}
	}

	/**
	 * Migrate taxonomy terms into the sende_tags table.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	protected function migrate_tags() {
		global $wpdb;

		// Read terms with SQL: the legacy taxonomy is no longer registered.
		$terms = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"SELECT t.name, t.slug, tt.description FROM {$wpdb->terms} t
				 INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = t.term_id
				 WHERE tt.taxonomy = %s",
				self::LEGACY_TAXONOMY
			)
		);

		foreach ( (array) $terms as $term ) {
			if ( Tag::find_by_slug( $term->slug ) ) {
				continue;
			}
			Tag::insert(
				array(
					'name'        => $term->name,
					'slug'        => $term->slug,
					'description' => $term->description,
				)
			);
		}
	}

	/**
	 * Migrate a single CPT contact into the sende_contacts table.
	 *
	 * The source post is flagged with _sende_migrated so the migration is
	 * resumable; flagged posts are removed later by the legacy cleanup.
	 *
	 * @param int $post_id The contact post ID.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	protected function migrate_contact( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post || self::LEGACY_POST_TYPE !== $post->post_type ) {
			return;
		}

		$email = sanitize_email( $post->post_title );

		// Flag first so invalid rows are not retried forever.
		update_post_meta( $post_id, '_sende_migrated', time() );

		if ( empty( $email ) || ! is_email( $email ) ) {
			return;
		}

		$contact = Contact::find_by_email( $email );
		if ( ! $contact ) {
			$contact = Contact::insert(
				array(
					'email'         => $email,
					'first_name'    => get_post_meta( $post_id, '_sende_first_name', true ),
					'last_name'     => get_post_meta( $post_id, '_sende_last_name', true ),
					'phone'         => get_post_meta( $post_id, '_sende_phone', true ),
					'company'       => get_post_meta( $post_id, '_sende_company', true ),
					'job_title'     => get_post_meta( $post_id, '_sende_job_title', true ),
					'website'       => get_post_meta( $post_id, '_sende_website', true ),
					'country'       => get_post_meta( $post_id, '_sende_country', true ),
					'date_of_birth' => get_post_meta( $post_id, '_sende_date_of_birth', true ),
					'status'        => get_post_meta( $post_id, '_sende_subscription_status', true ),
					'source'        => get_post_meta( $post_id, '_sende_source', true ),
					'notes'         => $post->post_content,
					'created_at'    => $post->post_date_gmt,
				)
			);

			if ( is_wp_error( $contact ) ) {
				return;
			}
		}

		// Map taxonomy terms to the new tags (SQL: the taxonomy is not registered).
		global $wpdb;
		$slugs = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"SELECT t.slug FROM {$wpdb->term_relationships} tr
				 INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
				 INNER JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
				 WHERE tr.object_id = %d AND tt.taxonomy = %s",
				$post_id,
				self::LEGACY_TAXONOMY
			)
		);

		$tag_ids = array();
		foreach ( (array) $slugs as $slug ) {
			$tag = Tag::find_by_slug( $slug );
			if ( $tag ) {
				$tag_ids[] = $tag->get_id();
			}
		}
		if ( ! empty( $tag_ids ) ) {
			$contact->set_tag_ids( array_merge( $contact->get_tag_ids(), $tag_ids ) );
		}
	}

	/**
	 * Whether the v1.x migration is still in progress.
	 *
	 * @since 2.7.0
	 * @return bool
	 */
	public static function is_migrating() {
		return in_array( get_option( 'sende_migration_status' ), array( 'pending', 'running' ), true );
	}

	/**
	 * Whether any legacy v1.x posts or taxonomy terms are left in the database.
	 *
	 * @since 2.7.0
	 * @return bool
	 */
	public static function has_legacy_data() {
		global $wpdb;

		$post = $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 1", self::LEGACY_POST_TYPE ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( $post ) {
			return true;
		}

		$term = $wpdb->get_var( $wpdb->prepare( "SELECT term_taxonomy_id FROM {$wpdb->term_taxonomy} WHERE taxonomy = %s LIMIT 1", self::LEGACY_TAXONOMY ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return ! empty( $term );
	}

	/**
	 * Queue the background removal of migrated v1.x data.
	 *
	 * Called after install/upgrade and when the migration finishes. Waits
	 * while a migration is still running (it re-queues itself when done).
	 *
	 * @since 2.7.0
	 * @return void
	 */
	public static function maybe_queue_cleanup() {
		if ( self::is_migrating() ) {
			return;
		}

		/**
		 * Filter whether migrated v1.x contact posts and tag terms are deleted.
		 *
		 * Return false to keep the legacy rows (e.g. to take a manual backup first).
		 *
		 * @param bool $cleanup Whether to clean up. Default true.
		 *
		 * @since 2.7.0
		 */
		if ( ! apply_filters( 'sende_cleanup_legacy_data', true ) || ! self::has_legacy_data() ) {
			update_option( 'sende_legacy_cleanup', 'done' );
			return;
		}

		update_option( 'sende_legacy_cleanup', 'pending' );
		if ( ! wp_next_scheduled( self::CLEANUP_HOOK ) ) {
			wp_schedule_single_event( time() + 30, self::CLEANUP_HOOK );
		}
	}

	/**
	 * Delete a batch of migrated v1.x contact posts, then the legacy terms.
	 *
	 * Only posts flagged `_sende_migrated` are removed, so data that has not
	 * been migrated is never lost. Re-schedules itself until nothing is left.
	 *
	 * @since 2.7.0
	 * @return void
	 */
	public function run_cleanup_batch() {
		global $wpdb;

		if ( 'pending' !== get_option( 'sende_legacy_cleanup' ) || self::is_migrating() ) {
			return;
		}

		$post_ids = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"SELECT p.ID FROM {$wpdb->posts} p
				 INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '_sende_migrated'
				 WHERE p.post_type = %s
				 ORDER BY p.ID ASC
				 LIMIT %d",
				self::LEGACY_POST_TYPE,
				self::CLEANUP_BATCH_SIZE
			)
		);

		if ( ! empty( $post_ids ) ) {
			$ids = implode( ',', array_map( 'absint', $post_ids ) );
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE post_id IN ( {$ids} )" );
			$wpdb->query( "DELETE FROM {$wpdb->term_relationships} WHERE object_id IN ( {$ids} )" );
			$wpdb->query( "DELETE FROM {$wpdb->posts} WHERE ID IN ( {$ids} )" );
			// phpcs:enable
			foreach ( $post_ids as $post_id ) {
				clean_post_cache( (int) $post_id );
			}

			wp_schedule_single_event( time() + 15, self::CLEANUP_HOOK );
			return;
		}

		// Unmigrated posts still exist (e.g. re-added by an old snippet): keep their terms.
		$remaining = $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 1", self::LEGACY_POST_TYPE ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( ! $remaining ) {
			self::delete_legacy_terms();
		}

		update_option( 'sende_legacy_cleanup', 'done' );

		/**
		 * Fires when migrated v1.x data has been removed.
		 *
		 * @since 2.7.0
		 */
		do_action( 'sende_legacy_cleanup_done' );
	}

	/**
	 * Delete every term of the legacy taxonomy with SQL.
	 *
	 * @since 2.7.0
	 * @return void
	 */
	public static function delete_legacy_terms() {
		global $wpdb;

		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT term_id, term_taxonomy_id FROM {$wpdb->term_taxonomy} WHERE taxonomy = %s", self::LEGACY_TAXONOMY ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( empty( $rows ) ) {
			return;
		}

		$tt_ids   = implode( ',', array_map( 'absint', wp_list_pluck( $rows, 'term_taxonomy_id' ) ) );
		$term_ids = implode( ',', array_map( 'absint', wp_list_pluck( $rows, 'term_id' ) ) );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( "DELETE FROM {$wpdb->term_relationships} WHERE term_taxonomy_id IN ( {$tt_ids} )" );
		$wpdb->query( "DELETE FROM {$wpdb->term_taxonomy} WHERE term_taxonomy_id IN ( {$tt_ids} )" );
		// Shared terms (pre-4.3 split-term edge case) stay while another taxonomy uses them.
		$wpdb->query( "DELETE FROM {$wpdb->termmeta} WHERE term_id IN ( {$term_ids} ) AND term_id NOT IN ( SELECT term_id FROM {$wpdb->term_taxonomy} )" );
		$wpdb->query( "DELETE FROM {$wpdb->terms} WHERE term_id IN ( {$term_ids} ) AND term_id NOT IN ( SELECT term_id FROM {$wpdb->term_taxonomy} )" );
		// phpcs:enable

		wp_cache_set_last_changed( 'terms' );
	}

	/**
	 * Run a cleanup batch inline on admin requests as a WP-Cron fallback.
	 *
	 * @since 2.7.0
	 * @return void
	 */
	public function maybe_run_fallback_cleanup() {
		if ( wp_doing_ajax() || wp_doing_cron() || 'pending' !== get_option( 'sende_legacy_cleanup' ) || self::is_migrating() ) {
			return;
		}

		if ( get_transient( 'sende_cleanup_lock' ) ) {
			return;
		}

		set_transient( 'sende_cleanup_lock', 1, MINUTE_IN_SECONDS );
		$this->run_cleanup_batch();
	}
}
