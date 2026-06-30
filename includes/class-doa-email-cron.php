<?php
/**
 * Email queue cron processor.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Email_Cron
 */
class DOA_Email_Cron {

	const HOOK = 'doa_process_email_queue';

	/**
	 * Register cron hooks.
	 */
	public static function init() {
		add_action( self::HOOK, array( __CLASS__, 'process_queue' ) );
		add_action( 'init', array( __CLASS__, 'schedule_event' ) );
	}

	/**
	 * Ensure queue processor is scheduled.
	 */
	public static function schedule_event() {
		if ( wp_next_scheduled( self::HOOK ) ) {
			return;
		}

		wp_schedule_event( time() + MINUTE_IN_SECONDS, 'doa_five_minutes', self::HOOK );
	}

	/**
	 * Unschedule queue processor.
	 */
	public static function unschedule_event() {
		$timestamp = wp_next_scheduled( self::HOOK );

		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, self::HOOK );
		}
	}

	/**
	 * Register custom cron interval.
	 */
	public static function register_intervals() {
		add_filter(
			'cron_schedules',
			function ( $schedules ) {
				$schedules['doa_five_minutes'] = array(
					'interval' => 5 * MINUTE_IN_SECONDS,
					'display'  => __( 'Every 5 Minutes', 'dr-organics-academy' ),
				);

				return $schedules;
			}
		);
	}

	/**
	 * Process queued emails.
	 */
	public static function process_queue() {
		DOA_Email_Queue::process_batch();
	}
}
