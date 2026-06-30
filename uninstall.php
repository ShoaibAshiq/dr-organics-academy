<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

define( 'DOA_DB_PREFIX', 'doa_' );
define( 'DOA_OPTION_DB_VERSION', 'doa_db_version' );
define( 'DOA_OPTION_PAGE_IDS', 'doa_page_ids' );
define( 'DOA_META_ACADEMY_PAGE', '_doa_academy_page' );
define( 'DOA_PLUGIN_DIR', dirname( __FILE__ ) . '/' );

require_once DOA_PLUGIN_DIR . 'includes/functions.php';
require_once DOA_PLUGIN_DIR . 'includes/class-doa-database.php';

/**
 * Drop all custom plugin database tables.
 */
function doa_uninstall_drop_tables() {
	if ( class_exists( 'DOA_Database' ) ) {
		DOA_Database::drop_tables();
		return;
	}

	global $wpdb;

	foreach ( array(
		'failed_logins',
		'email_unsubscribes',
		'email_logs',
		'email_queue',
		'notifications',
		'password_resets',
		'comments',
		'video_likes',
		'subscriptions',
		'videos',
		'categories',
		'members',
	) as $suffix ) {
		$table_name = $wpdb->prefix . 'doa_' . $suffix;
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table names are plugin-controlled.
		$wpdb->query( "DROP TABLE IF EXISTS `{$table_name}`" );
	}
}

/**
 * Remove plugin options and transients for the current site.
 */
function doa_uninstall_delete_site_options() {
	global $wpdb;

	delete_option( 'doa_page_ids' );
	delete_option( 'doa_version' );
	delete_option( 'doa_settings' );
	delete_option( 'doa_db_version' );
	delete_option( 'droa_page_ids' );
	delete_option( 'droa_version' );

	// Catch any legacy or future doa_/droa_ options.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$option_names = $wpdb->get_col(
		"SELECT option_name FROM {$wpdb->options}
		WHERE option_name LIKE 'doa\_%' ESCAPE '\\\\'
		OR option_name LIKE 'droa\_%' ESCAPE '\\\\'
		OR option_name LIKE '\_transient\_doa\_%' ESCAPE '\\\\'
		OR option_name LIKE '\_transient\_timeout\_doa\_%' ESCAPE '\\\\'
		OR option_name LIKE '\_site\_transient\_doa\_%' ESCAPE '\\\\'
		OR option_name LIKE '\_site\_transient\_timeout\_doa\_%' ESCAPE '\\\\'"
	);

	if ( is_array( $option_names ) ) {
		foreach ( $option_names as $option_name ) {
			delete_option( $option_name );
		}
	}
}

/**
 * Remove plugin options and transients.
 */
function doa_uninstall_delete_options() {
	if ( is_multisite() ) {
		$blog_ids = get_sites( array( 'fields' => 'ids' ) );
		foreach ( $blog_ids as $blog_id ) {
			switch_to_blog( (int) $blog_id );
			doa_uninstall_delete_site_options();
			restore_current_blog();
		}
		return;
	}

	doa_uninstall_delete_site_options();
}

/**
 * Delete all pages created by this plugin.
 */
function doa_uninstall_delete_pages() {
	$page_ids = get_option( DOA_OPTION_PAGE_IDS, array() );

	if ( is_array( $page_ids ) ) {
		foreach ( $page_ids as $page_id ) {
			$page_id = absint( $page_id );
			if ( $page_id > 0 ) {
				wp_delete_post( $page_id, true );
			}
		}
	}

	$meta_keys = array( DOA_META_ACADEMY_PAGE, '_droa_academy_page' );

	foreach ( $meta_keys as $meta_key ) {
		$pages = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_key'       => $meta_key,
				'meta_value'     => '1',
			)
		);

		foreach ( $pages as $page_id ) {
			wp_delete_post( (int) $page_id, true );
		}
	}
}

/**
 * Remove plugin post meta from any remaining content.
 */
function doa_uninstall_delete_post_meta() {
	global $wpdb;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->query(
		"DELETE FROM {$wpdb->postmeta}
		WHERE meta_key LIKE '_doa\_%' ESCAPE '\\\\'
		OR meta_key LIKE '_droa\_%' ESCAPE '\\\\'
		OR meta_key LIKE 'doa\_%' ESCAPE '\\\\'"
	);
}

/**
 * Remove plugin user meta.
 */
function doa_uninstall_delete_user_meta() {
	global $wpdb;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->query(
		"DELETE FROM {$wpdb->usermeta}
		WHERE meta_key LIKE 'doa\_%' ESCAPE '\\\\'
		OR meta_key LIKE 'droa\_%' ESCAPE '\\\\'"
	);
}

/**
 * Unschedule plugin cron hooks.
 */
function doa_uninstall_clear_cron() {
	$hooks = array(
		'doa_daily_subscription_notifications',
		'doa_process_email_queue',
	);

	foreach ( $hooks as $hook ) {
		$timestamp = wp_next_scheduled( $hook );
		while ( $timestamp ) {
			wp_unschedule_event( $timestamp, $hook );
			$timestamp = wp_next_scheduled( $hook );
		}
	}
}

/**
 * Remove plugin-uploaded media attachments.
 */
function doa_uninstall_delete_uploads() {
	$attachments = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_key'       => '_doa_academy_thumbnail',
			'meta_value'     => '1',
		)
	);

	if ( ! is_array( $attachments ) ) {
		return;
	}

	foreach ( $attachments as $attachment_id ) {
		wp_delete_attachment( (int) $attachment_id, true );
	}
}

doa_uninstall_clear_cron();
doa_uninstall_delete_pages();
doa_uninstall_delete_uploads();
doa_uninstall_drop_tables();
doa_uninstall_delete_post_meta();
doa_uninstall_delete_user_meta();
doa_uninstall_delete_options();
flush_rewrite_rules();
