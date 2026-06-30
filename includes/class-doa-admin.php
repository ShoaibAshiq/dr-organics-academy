<?php
/**
 * Bootstrap admin panel backend modules.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Admin
 */
class DOA_Admin {

	/**
	 * Register hooks.
	 */
	public static function init() {
		DOA_Admin_Ajax::init();
		DOA_Admin_Profile_Ajax::init();
		DOA_Admin_Member_Ajax::init();
		DOA_Admin_Subscription_Ajax::init();
		DOA_Admin_Templates::init();
	}
}
