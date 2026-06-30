<?php
/**
 * Admin profile AJAX handlers.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Admin_Profile_Ajax
 */
class DOA_Admin_Profile_Ajax {

	/**
	 * Register AJAX actions.
	 */
	public static function init() {
		add_action( 'wp_ajax_doa_admin_get_profile', array( __CLASS__, 'get_profile' ) );
		add_action( 'wp_ajax_doa_admin_update_profile', array( __CLASS__, 'update_profile' ) );
	}

	/**
	 * Fetch admin profile data.
	 */
	public static function get_profile() {
		self::verify_admin_request( 'doa_admin_get_profile' );

		wp_send_json_success( DOA_Admin_Profile::get_data() );
	}

	/**
	 * Update admin profile data.
	 */
	public static function update_profile() {
		self::verify_admin_request( 'doa_admin_update_profile' );

		$result = DOA_Admin_Profile::update( wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( empty( $result['success'] ) ) {
			wp_send_json_error( $result );
		}

		wp_send_json_success( $result );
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
