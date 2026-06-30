<?php
/**
 * Bootstrap comment system.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Comment
 */
class DOA_Comment {

	/**
	 * Register hooks.
	 */
	public static function init() {
		DOA_Comment_Ajax::init();
		DOA_Admin_Comment_Ajax::init();
		DOA_Comment_Templates::init();
	}
}
