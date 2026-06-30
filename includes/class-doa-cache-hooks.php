<?php
/**
 * Cache invalidation hooks for DOA settings and WordPress cache flush.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Cache_Hooks
 */
class DOA_Cache_Hooks {

	/**
	 * Register cache invalidation hooks.
	 */
	public static function init() {
		add_action( 'update_option_' . DOA_OPTION_SETTINGS, array( __CLASS__, 'on_settings_changed' ), 10, 2 );
		add_action( 'add_option_' . DOA_OPTION_SETTINGS, array( __CLASS__, 'on_settings_added' ), 10, 2 );
		add_action( 'wp_cache_flush', array( __CLASS__, 'on_wp_cache_flush' ) );
		add_action( 'plugins_loaded', array( __CLASS__, 'maybe_clear_cache_on_upgrade' ), 15 );
		add_action( 'upgrader_process_complete', array( __CLASS__, 'on_plugin_upgraded' ), 10, 2 );
	}

	/**
	 * Clear plugin cache when settings are updated.
	 *
	 * @param mixed $old_value Previous option value.
	 * @param mixed $value     New option value.
	 */
	public static function on_settings_changed( $old_value, $value ) {
		unset( $old_value, $value );
		doa_clear_all_cache();
	}

	/**
	 * Clear plugin cache when settings are first added.
	 *
	 * @param string $option Option name.
	 * @param mixed  $value  Option value.
	 */
	public static function on_settings_added( $option, $value ) {
		unset( $option, $value );
		doa_clear_all_cache();
	}

	/**
	 * Clear plugin cache when WordPress object cache is flushed.
	 */
	public static function on_wp_cache_flush() {
		doa_clear_all_cache();
	}

	/**
	 * Clear cache when the plugin files are updated to a new version.
	 */
	public static function maybe_clear_cache_on_upgrade() {
		$stored = get_option( DOA_OPTION_VERSION, '' );

		if ( ! is_string( $stored ) ) {
			$stored = '';
		}

		if ( $stored === DOA_VERSION ) {
			return;
		}

		if ( '' !== $stored ) {
			doa_clear_all_cache();
		}

		update_option( DOA_OPTION_VERSION, DOA_VERSION );
	}

	/**
	 * Clear cache after the plugin is updated via the WordPress updater.
	 *
	 * @param WP_Upgrader $upgrader Upgrader instance.
	 * @param array       $options  Upgrade context.
	 */
	public static function on_plugin_upgraded( $upgrader, $options ) {
		unset( $upgrader );

		if ( empty( $options['action'] ) || 'update' !== $options['action'] ) {
			return;
		}

		if ( empty( $options['type'] ) || 'plugin' !== $options['type'] ) {
			return;
		}

		if ( empty( $options['plugins'] ) || ! is_array( $options['plugins'] ) ) {
			return;
		}

		if ( ! in_array( DOA_PLUGIN_BASENAME, $options['plugins'], true ) ) {
			return;
		}

		doa_clear_all_cache();
		update_option( DOA_OPTION_VERSION, DOA_VERSION );
	}
}
