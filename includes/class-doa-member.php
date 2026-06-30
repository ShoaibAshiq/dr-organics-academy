<?php
/**
 * Bootstrap member dashboard and profile features.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Member
 */
class DOA_Member {

	/**
	 * Register hooks.
	 */
	public static function init() {
		DOA_Member_Ajax::init();
		DOA_Subscription_Ajax::init();
		DOA_Member_Templates::init();
	}
}
