<?php
/**
 * Bootstrap video library and Bunny.net integration.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Video
 */
class DOA_Video {

	/**
	 * Register hooks.
	 */
	public static function init() {
		DOA_Video_Ajax::init();
		DOA_Admin_Video_Ajax::init();
		DOA_Admin_Category_Ajax::init();
		DOA_Video_Templates::init();
	}
}
