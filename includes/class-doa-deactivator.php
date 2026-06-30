<?php
/**
 * Plugin deactivation.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Deactivator
 */
class DOA_Deactivator {

	/**
	 * Flush rewrite rules on deactivation.
	 */
	public static function deactivate() {
		DOA_Notification_Cron::unschedule_event();
		DOA_Email_Cron::unschedule_event();
		flush_rewrite_rules();
	}
}
