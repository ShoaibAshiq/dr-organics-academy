<?php
/**
 * Creates and upgrades custom plugin database tables.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Database
 */
class DOA_Database {

	/**
	 * Logical table keys used across the plugin.
	 *
	 * @return array<string, string>
	 */
	public static function get_tables() {
		return array(
			'members'         => doa_table( 'members' ),
			'categories'      => doa_table( 'categories' ),
			'videos'          => doa_table( 'videos' ),
			'subscriptions'   => doa_table( 'subscriptions' ),
			'comments'        => doa_table( 'comments' ),
			'video_likes'     => doa_table( 'video_likes' ),
			'notifications'   => doa_table( 'notifications' ),
			'password_resets' => doa_table( 'password_resets' ),
			'email_queue'     => doa_table( 'email_queue' ),
			'email_logs'      => doa_table( 'email_logs' ),
			'email_unsubscribes' => doa_table( 'email_unsubscribes' ),
			'failed_logins'      => doa_table( 'failed_logins' ),
		);
	}

	/**
	 * Install or upgrade database tables on activation.
	 */
	public static function install() {
		$installed_version = get_option( DOA_OPTION_DB_VERSION, '' );

		if ( DOA_DB_VERSION === $installed_version && self::tables_exist() ) {
			return;
		}

		self::create_tables();
		self::maybe_seed_categories();

		update_option( DOA_OPTION_DB_VERSION, DOA_DB_VERSION );

		if ( '' !== $installed_version && $installed_version !== DOA_DB_VERSION ) {
			doa_clear_all_cache();
		}
	}

	/**
	 * Whether all plugin tables already exist.
	 *
	 * @return bool
	 */
	public static function tables_exist() {
		global $wpdb;

		foreach ( self::get_tables() as $table_name ) {
			$found = $wpdb->get_var(
				$wpdb->prepare(
					'SHOW TABLES LIKE %s',
					$table_name
				)
			);

			if ( $found !== $table_name ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Create or update tables via dbDelta().
	 */
	public static function create_tables() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$tables          = self::get_tables();

		dbDelta( self::get_members_schema( $tables['members'], $charset_collate ) );
		dbDelta( self::get_categories_schema( $tables['categories'], $charset_collate ) );
		dbDelta( self::get_videos_schema( $tables['videos'], $charset_collate ) );
		dbDelta( self::get_subscriptions_schema( $tables['subscriptions'], $charset_collate ) );
		dbDelta( self::get_comments_schema( $tables['comments'], $charset_collate ) );
		dbDelta( self::get_video_likes_schema( $tables['video_likes'], $charset_collate ) );
		dbDelta( self::get_notifications_schema( $tables['notifications'], $charset_collate ) );
		dbDelta( self::get_password_resets_schema( $tables['password_resets'], $charset_collate ) );
		dbDelta( self::get_email_queue_schema( $tables['email_queue'], $charset_collate ) );
		dbDelta( self::get_email_logs_schema( $tables['email_logs'], $charset_collate ) );
		dbDelta( self::get_email_unsubscribes_schema( $tables['email_unsubscribes'], $charset_collate ) );
		dbDelta( self::get_failed_logins_schema( $tables['failed_logins'], $charset_collate ) );
	}

	/**
	 * Drop all plugin tables (used on uninstall).
	 */
	public static function drop_tables() {
		global $wpdb;

		$tables = array(
			doa_table( 'failed_logins' ),
			doa_table( 'email_unsubscribes' ),
			doa_table( 'email_logs' ),
			doa_table( 'email_queue' ),
			doa_table( 'notifications' ),
			doa_table( 'password_resets' ),
			doa_table( 'comments' ),
			doa_table( 'video_likes' ),
			doa_table( 'subscriptions' ),
			doa_table( 'videos' ),
			doa_table( 'categories' ),
			doa_table( 'members' ),
		);

		foreach ( $tables as $table_name ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table names are plugin-controlled.
			$wpdb->query( "DROP TABLE IF EXISTS `{$table_name}`" );
		}

		delete_option( DOA_OPTION_DB_VERSION );
	}

	/**
	 * Seed default video categories when the table is empty.
	 */
	private static function maybe_seed_categories() {
		global $wpdb;

		$table = doa_table( 'categories' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		$count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$table}`" );

		if ( $count > 0 ) {
			return;
		}

		$defaults = array(
			array(
				'name'       => 'Grow Guides',
				'slug'       => 'grow-guides',
				'color'      => 'green',
				'sort_order' => 1,
			),
			array(
				'name'       => 'Troubleshooting',
				'slug'       => 'troubleshooting',
				'color'      => 'orange',
				'sort_order' => 2,
			),
			array(
				'name'       => 'Feeding Schedules',
				'slug'       => 'feeding-schedules',
				'color'      => 'blue',
				'sort_order' => 3,
			),
		);

		$now = current_time( 'mysql' );

		foreach ( $defaults as $category ) {
			$wpdb->insert(
				$table,
				array(
					'name'       => $category['name'],
					'slug'       => $category['slug'],
					'color'      => $category['color'],
					'sort_order' => $category['sort_order'],
					'created_at' => $now,
				),
				array( '%s', '%s', '%s', '%d', '%s' )
			);
		}
	}

	/**
	 * @param string $table_name       Full table name.
	 * @param string $charset_collate  Charset/collation SQL fragment.
	 * @return string
	 */
	private static function get_members_schema( $table_name, $charset_collate ) {
		return "CREATE TABLE {$table_name} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			full_name varchar(255) NOT NULL DEFAULT '',
			email varchar(255) NOT NULL DEFAULT '',
			phone varchar(50) NOT NULL DEFAULT '',
			avatar varchar(500) NOT NULL DEFAULT '',
			status varchar(20) NOT NULL DEFAULT 'active',
			videos_watched int(11) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY user_id (user_id),
			KEY email (email),
			KEY status (status)
		) {$charset_collate};";
	}

	/**
	 * Video categories — used by upload, library, and filter pages.
	 *
	 * @param string $table_name       Full table name.
	 * @param string $charset_collate  Charset/collation SQL fragment.
	 * @return string
	 */
	private static function get_categories_schema( $table_name, $charset_collate ) {
		return "CREATE TABLE {$table_name} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(100) NOT NULL DEFAULT '',
			slug varchar(100) NOT NULL DEFAULT '',
			color varchar(20) NOT NULL DEFAULT 'green',
			sort_order int(11) NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY slug (slug),
			KEY sort_order (sort_order)
		) {$charset_collate};";
	}

	/**
	 * @param string $table_name       Full table name.
	 * @param string $charset_collate  Charset/collation SQL fragment.
	 * @return string
	 */
	private static function get_videos_schema( $table_name, $charset_collate ) {
		return "CREATE TABLE {$table_name} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			title varchar(255) NOT NULL DEFAULT '',
			description longtext NOT NULL,
			category varchar(100) NOT NULL DEFAULT '',
			bunny_video_id varchar(100) NOT NULL DEFAULT '',
			thumbnail varchar(500) NOT NULL DEFAULT '',
			duration varchar(50) NOT NULL DEFAULT '',
			views bigint(20) unsigned NOT NULL DEFAULT 0,
			status varchar(20) NOT NULL DEFAULT 'draft',
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY category (category),
			KEY bunny_video_id (bunny_video_id),
			KEY status (status),
			KEY created_at (created_at)
		) {$charset_collate};";
	}

	/**
	 * Video likes — one row per member per video.
	 *
	 * @param string $table_name       Full table name.
	 * @param string $charset_collate  Charset/collation SQL fragment.
	 * @return string
	 */
	private static function get_video_likes_schema( $table_name, $charset_collate ) {
		return "CREATE TABLE {$table_name} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			video_id bigint(20) unsigned NOT NULL DEFAULT 0,
			member_id bigint(20) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY video_member (video_id, member_id),
			KEY video_id (video_id),
			KEY member_id (member_id)
		) {$charset_collate};";
	}

	/**
	 * @param string $table_name       Full table name.
	 * @param string $charset_collate  Charset/collation SQL fragment.
	 * @return string
	 */
	private static function get_subscriptions_schema( $table_name, $charset_collate ) {
		return "CREATE TABLE {$table_name} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			member_id bigint(20) unsigned NOT NULL DEFAULT 0,
			plan_name varchar(100) NOT NULL DEFAULT '',
			price decimal(10,2) NOT NULL DEFAULT 0.00,
			currency varchar(10) NOT NULL DEFAULT 'GBP',
			status varchar(20) NOT NULL DEFAULT 'pending',
			start_date datetime NOT NULL,
			end_date datetime NOT NULL,
			square_subscription_id varchar(100) NOT NULL DEFAULT '',
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY member_id (member_id),
			KEY status (status),
			KEY square_subscription_id (square_subscription_id),
			KEY end_date (end_date)
		) {$charset_collate};";
	}

	/**
	 * @param string $table_name       Full table name.
	 * @param string $charset_collate  Charset/collation SQL fragment.
	 * @return string
	 */
	private static function get_comments_schema( $table_name, $charset_collate ) {
		return "CREATE TABLE {$table_name} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			video_id bigint(20) unsigned NOT NULL DEFAULT 0,
			member_id bigint(20) unsigned NOT NULL DEFAULT 0,
			parent_id bigint(20) unsigned NOT NULL DEFAULT 0,
			comment text NOT NULL,
			status varchar(20) NOT NULL DEFAULT 'pending',
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY video_id (video_id),
			KEY member_id (member_id),
			KEY parent_id (parent_id),
			KEY status (status),
			KEY created_at (created_at)
		) {$charset_collate};";
	}

	/**
	 * @param string $table_name       Full table name.
	 * @param string $charset_collate  Charset/collation SQL fragment.
	 * @return string
	 */
	private static function get_notifications_schema( $table_name, $charset_collate ) {
		return "CREATE TABLE {$table_name} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			member_id bigint(20) unsigned NOT NULL DEFAULT 0,
			title varchar(255) NOT NULL DEFAULT '',
			message text NOT NULL,
			type varchar(20) NOT NULL DEFAULT 'info',
			send_group varchar(36) NOT NULL DEFAULT '',
			is_read tinyint(1) NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY member_id (member_id),
			KEY type (type),
			KEY send_group (send_group),
			KEY is_read (is_read),
			KEY created_at (created_at)
		) {$charset_collate};";
	}

	/**
	 * @param string $table_name       Full table name.
	 * @param string $charset_collate  Charset/collation SQL fragment.
	 * @return string
	 */
	private static function get_password_resets_schema( $table_name, $charset_collate ) {
		return "CREATE TABLE {$table_name} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			member_id bigint(20) unsigned NOT NULL DEFAULT 0,
			email varchar(255) NOT NULL DEFAULT '',
			token_hash varchar(255) NOT NULL DEFAULT '',
			expires_at datetime NOT NULL,
			used tinyint(1) NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY member_id (member_id),
			KEY email (email),
			KEY token_hash (token_hash),
			KEY expires_at (expires_at)
		) {$charset_collate};";
	}

	/**
	 * @param string $table_name       Full table name.
	 * @param string $charset_collate  Charset/collation SQL fragment.
	 * @return string
	 */
	private static function get_email_queue_schema( $table_name, $charset_collate ) {
		return "CREATE TABLE {$table_name} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			to_email varchar(255) NOT NULL DEFAULT '',
			member_id bigint(20) unsigned NOT NULL DEFAULT 0,
			template_key varchar(50) NOT NULL DEFAULT '',
			payload longtext NOT NULL,
			status varchar(20) NOT NULL DEFAULT 'pending',
			attempts tinyint(3) unsigned NOT NULL DEFAULT 0,
			last_error text NOT NULL,
			scheduled_at datetime NOT NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY status (status),
			KEY scheduled_at (scheduled_at),
			KEY member_id (member_id),
			KEY template_key (template_key)
		) {$charset_collate};";
	}

	/**
	 * @param string $table_name       Full table name.
	 * @param string $charset_collate  Charset/collation SQL fragment.
	 * @return string
	 */
	private static function get_email_logs_schema( $table_name, $charset_collate ) {
		return "CREATE TABLE {$table_name} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			to_email varchar(255) NOT NULL DEFAULT '',
			subject varchar(255) NOT NULL DEFAULT '',
			template_key varchar(50) NOT NULL DEFAULT '',
			status varchar(20) NOT NULL DEFAULT 'sent',
			error_message text NOT NULL,
			member_id bigint(20) unsigned NOT NULL DEFAULT 0,
			sent_at datetime DEFAULT NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY to_email (to_email),
			KEY template_key (template_key),
			KEY status (status),
			KEY created_at (created_at)
		) {$charset_collate};";
	}

	/**
	 * @param string $table_name       Full table name.
	 * @param string $charset_collate  Charset/collation SQL fragment.
	 * @return string
	 */
	private static function get_email_unsubscribes_schema( $table_name, $charset_collate ) {
		return "CREATE TABLE {$table_name} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			member_id bigint(20) unsigned NOT NULL DEFAULT 0,
			email varchar(255) NOT NULL DEFAULT '',
			token varchar(255) NOT NULL DEFAULT '',
			unsubscribed_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY member_id (member_id),
			KEY email (email)
		) {$charset_collate};";
	}

	/**
	 * @param string $table_name       Full table name.
	 * @param string $charset_collate  Charset/collation SQL fragment.
	 * @return string
	 */
	private static function get_failed_logins_schema( $table_name, $charset_collate ) {
		return "CREATE TABLE {$table_name} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			email varchar(255) NOT NULL DEFAULT '',
			ip_address varchar(45) NOT NULL DEFAULT '',
			user_agent varchar(255) NOT NULL DEFAULT '',
			action varchar(20) NOT NULL DEFAULT 'login',
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY email (email),
			KEY ip_address (ip_address),
			KEY action (action),
			KEY created_at (created_at)
		) {$charset_collate};";
	}
}
