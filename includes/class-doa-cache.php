<?php
/**
 * Transient caching for plugin queries.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Cache
 */
class DOA_Cache {

	const TTL_SHORT    = 300;
	const TTL_MEDIUM   = 900;
	const TTL_LONG     = 3600;
	const TTL_SETTINGS = HOUR_IN_SECONDS;

	/**
	 * Transient keys cleared by doa_clear_all_cache() besides wildcard flush.
	 *
	 * @var string[]
	 */
	private static $known_keys = array(
		'settings_merged',
		'admin_stats_overview',
		'admin_stats_analytics',
		'categories_api',
	);

	/**
	 * Get or set a cached value.
	 *
	 * @param string   $key      Cache key suffix.
	 * @param callable $callback Value producer.
	 * @param int      $ttl      Expiration seconds.
	 * @return mixed
	 */
	public static function remember( $key, $callback, $ttl = self::TTL_MEDIUM ) {
		$cache_key = self::build_key( $key );
		$cached    = get_transient( $cache_key );

		if ( false !== $cached ) {
			return $cached;
		}

		$value = call_user_func( $callback );
		set_transient( $cache_key, $value, absint( $ttl ) );

		return $value;
	}

	/**
	 * Delete a cache entry.
	 *
	 * @param string $key Cache key suffix.
	 */
	public static function forget( $key ) {
		delete_transient( self::build_key( $key ) );
	}

	/**
	 * Flush all plugin transients on current site.
	 */
	public static function flush_all() {
		global $wpdb;

		self::forget_known_keys();

		$patterns = array(
			$wpdb->esc_like( '_transient_doa_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_doa_' ) . '%',
		);

		foreach ( $patterns as $like ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$option_names = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
					$like
				)
			);

			if ( ! is_array( $option_names ) ) {
				continue;
			}

			foreach ( $option_names as $option_name ) {
				if ( 0 === strpos( $option_name, '_transient_timeout_' ) ) {
					$key = str_replace( '_transient_timeout_', '', $option_name );
				} else {
					$key = str_replace( '_transient_', '', $option_name );
				}

				delete_transient( $key );
			}
		}
	}

	/**
	 * Forget commonly used plugin cache keys.
	 */
	public static function forget_known_keys() {
		foreach ( self::$known_keys as $key ) {
			self::forget( $key );
		}
	}

	/**
	 * Build a multisite-safe transient key.
	 *
	 * @param string $key Key suffix.
	 * @return string
	 */
	private static function build_key( $key ) {
		$blog_id = function_exists( 'get_current_blog_id' ) ? get_current_blog_id() : 1;

		return 'doa_' . absint( $blog_id ) . '_' . sanitize_key( $key );
	}
}
