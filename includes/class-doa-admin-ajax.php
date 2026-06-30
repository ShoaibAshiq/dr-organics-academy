<?php
/**
 * Admin dashboard AJAX handlers.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Admin_Ajax
 */
class DOA_Admin_Ajax {

	/**
	 * Register AJAX actions.
	 */
	public static function init() {
		$actions = array(
			'doa_admin_get_dashboard' => 'get_dashboard',
			'doa_admin_get_analytics'   => 'get_analytics',
			'doa_admin_get_alerts'      => 'get_alerts',
		);

		foreach ( $actions as $action => $method ) {
			add_action( 'wp_ajax_' . $action, array( __CLASS__, $method ) );
		}
	}

	/**
	 * Fetch admin overview dashboard data.
	 */
	public static function get_dashboard() {
		self::verify_admin_request( 'doa_admin_get_dashboard' );

		wp_send_json_success(
			array(
				'stats'           => DOA_Admin_Stats::get_overview(),
				'recent_members'  => DOA_Admin_Stats::get_recent_members( 5 ),
				'recent_payments' => DOA_Admin_Stats::get_recent_payments( 5 ),
				'page_urls'       => self::get_admin_page_urls(),
			)
		);
	}

	/**
	 * Fetch admin alert dropdown items.
	 */
	public static function get_alerts() {
		self::verify_admin_request( 'doa_admin_get_alerts' );

		wp_send_json_success(
			array(
				'alerts'    => DOA_Admin_Stats::get_alerts(),
				'page_urls' => self::get_admin_page_urls(),
			)
		);
	}

	/**
	 * Fetch extended analytics.
	 */
	public static function get_analytics() {
		self::verify_admin_request( 'doa_admin_get_analytics' );

		wp_send_json_success(
			array(
				'analytics' => DOA_Admin_Stats::get_analytics(),
			)
		);
	}

	/**
	 * Admin page URLs from settings.
	 *
	 * @return array<string, string>
	 */
	private static function get_admin_page_urls() {
		$keys = array(
			'admin_upload_video',
			'admin_video_library',
			'admin_videos',
			'admin_comments',
			'admin_members',
			'admin_subscriptions',
			'admin_notifications',
			'admin_dashboard',
		);

		$urls = array();

		foreach ( $keys as $key ) {
			$urls[ $key ] = doa_page_url( $key );
		}

		return $urls;
	}

	/**
	 * Verify nonce and admin capability.
	 *
	 * @param string $action Nonce action.
	 */
	private static function verify_admin_request( $action ) {
		if ( ! current_user_can( DOA_ADMIN_CAPABILITY ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'You do not have permission to perform this action.', 'dr-organics-academy' ),
				),
				403
			);
		}

		$nonce = isset( $_REQUEST['nonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['nonce'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( ! wp_verify_nonce( $nonce, $action ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Security check failed. Please refresh the page.', 'dr-organics-academy' ),
				),
				403
			);
		}
	}
}
