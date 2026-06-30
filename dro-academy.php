<?php
/**
 * Plugin Name:       Dr Organics Academy
 * Plugin URI:        https://drorganicslivingsoil.co.uk/
 * Description:       Membership platform frontend for Dr Organics Academy — video library, admin dashboard, and member area.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Dr Organics
 * Author URI:        https://drorganicslivingsoil.co.uk/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       dr-organics-academy
 * Domain Path:       /languages
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin version.
 */
define( 'DOA_VERSION', '1.0.0' );

/**
 * Plugin main file path.
 */
define( 'DOA_PLUGIN_FILE', __FILE__ );

/**
 * Plugin directory path.
 */
define( 'DOA_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

/**
 * Plugin directory URL.
 */
define( 'DOA_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Plugin basename.
 */
define( 'DOA_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Option key — stores academy page post IDs.
 */
define( 'DOA_OPTION_PAGE_IDS', 'doa_page_ids' );

/**
 * Option key — stores installed plugin version.
 */
define( 'DOA_OPTION_VERSION', 'doa_version' );

/**
 * Post meta — marks pages created by this plugin.
 */
define( 'DOA_META_ACADEMY_PAGE', '_doa_academy_page' );

/**
 * Post meta — registry key for each academy page.
 */
define( 'DOA_META_PAGE_KEY', '_doa_page_key' );

/**
 * Option key — plugin settings (all tabs).
 */
define( 'DOA_OPTION_SETTINGS', 'doa_settings' );

/**
 * Admin capability required for DOA settings.
 */
define( 'DOA_ADMIN_CAPABILITY', 'manage_options' );

/**
 * Custom database table prefix (appended to $wpdb->prefix).
 */
define( 'DOA_DB_PREFIX', 'doa_' );

/**
 * Database schema version for migrations.
 */
define( 'DOA_DB_VERSION', '1.8.0' );

/**
 * Option key — stores installed database schema version.
 */
define( 'DOA_OPTION_DB_VERSION', 'doa_db_version' );

require_once DOA_PLUGIN_DIR . 'includes/class-doa-loader.php';

/**
 * Runs on plugin activation.
 */
function doa_activate() {
	DOA_Activator::activate();
}

/**
 * Runs on plugin deactivation.
 */
function doa_deactivate() {
	DOA_Deactivator::deactivate();
}

register_activation_hook( DOA_PLUGIN_FILE, 'doa_activate' );
register_deactivation_hook( DOA_PLUGIN_FILE, 'doa_deactivate' );

/**
 * Bootstrap the plugin after WordPress loads.
 */
function doa_run() {
	$plugin = DOA_Plugin::get_instance();
	$plugin->run();
}

add_action( 'plugins_loaded', 'doa_run' );
