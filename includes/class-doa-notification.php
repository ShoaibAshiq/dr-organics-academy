<?php
/**
 * Bootstrap notification system.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Notification
 */
class DOA_Notification {

	/**
	 * Register hooks.
	 */
	public static function init() {
		DOA_Notification_Ajax::init();
		DOA_Admin_Notification_Ajax::init();
		DOA_Notification_Templates::init();
		DOA_Notification_Cron::init();
	}
}
