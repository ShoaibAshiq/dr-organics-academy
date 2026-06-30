<?php
/**
 * Scheduled notification checks.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Notification_Cron
 */
class DOA_Notification_Cron {

	const HOOK = 'doa_daily_subscription_notifications';

	/**
	 * Register cron hooks.
	 */
	public static function init() {
		add_action( self::HOOK, array( __CLASS__, 'run_daily_checks' ) );
		add_action( 'init', array( __CLASS__, 'schedule_event' ) );
	}

	/**
	 * Ensure the daily event is scheduled.
	 */
	public static function schedule_event() {
		if ( wp_next_scheduled( self::HOOK ) ) {
			return;
		}

		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::HOOK );
	}

	/**
	 * Unschedule the daily event.
	 */
	public static function unschedule_event() {
		$timestamp = wp_next_scheduled( self::HOOK );

		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, self::HOOK );
		}
	}

	/**
	 * Send subscription-related auto notifications.
	 */
	public static function run_daily_checks() {
		foreach ( DOA_Subscriptions::get_expiring_in_three_days() as $subscription ) {
			$member_id = (int) $subscription->member_id;
			DOA_Notifications::notify_subscription_expiring( $member_id );

			$member = DOA_Members::get_by_id( $member_id );
			if ( $member ) {
				DOA_Email::send_subscription_expiring( $member, $subscription );
			}
		}

		$active_ids = DOA_Subscriptions::get_active_member_ids();

		foreach ( DOA_Subscriptions::get_recently_expired() as $subscription ) {
			$member_id = (int) $subscription->member_id;

			if ( in_array( $member_id, $active_ids, true ) ) {
				continue;
			}

			DOA_Notifications::notify_subscription_expired( $member_id );

			$member = DOA_Members::get_by_id( $member_id );
			if ( $member ) {
				DOA_Email::send_subscription_expired( $member );
			}
		}
	}
}
