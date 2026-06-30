<?php
/**
 * Main plugin bootstrap class (singleton).
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Plugin
 */
final class DOA_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var DOA_Plugin|null
	 */
	private static $instance = null;

	/**
	 * @var DOA_Assets
	 */
	private $assets;

	/**
	 * @var DOA_Shortcodes
	 */
	private $shortcodes;

	/**
	 * Get singleton instance.
	 *
	 * @return DOA_Plugin
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->assets     = new DOA_Assets();
		$this->shortcodes = new DOA_Shortcodes();
	}

	/**
	 * Register hooks.
	 */
	public function run() {
		add_action( 'init', array( $this, 'doa_load_textdomain' ) );
		add_action( 'init', array( 'DOA_Pages_Registry', 'doa_sync_pages' ), 3 );
		add_filter( 'template_include', array( 'DOA_Template', 'doa_maybe_use_wrapper' ) );

		$this->assets->doa_init();
		$this->shortcodes->doa_init();

		DOA_Access_Control::init();

		DOA_Branding::init();
		DOA_Branding_Ajax::init();

		add_action( 'plugins_loaded', array( 'DOA_Database', 'install' ), 5 );
		DOA_Cache_Hooks::init();
		DOA_Auth::init();
		DOA_Member::init();
		DOA_Video::init();
		DOA_Comment::init();
		DOA_Notification::init();
		DOA_Admin::init();
		DOA_Email::init();
		DOA_Security::init();
		DOA_Style_Isolation::init();
		DOA_Square_Webhook::init();
		DOA_Bunny_Webhook::init();

		if ( is_admin() ) {
			DOA_Admin_Settings::get_instance()->init();
			DOA_Admin_Menu::init();
		}

		DOA_Public_Menu::init();
		DOA_Sidebar_Nav::init();
	}

	/**
	 * Load plugin text domain.
	 */
	public function doa_load_textdomain() {
		load_plugin_textdomain(
			'dr-organics-academy',
			false,
			dirname( DOA_PLUGIN_BASENAME ) . '/languages'
		);
	}
}
