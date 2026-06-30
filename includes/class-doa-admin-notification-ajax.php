<?php
/**
 * Admin notification AJAX handlers.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Admin_Notification_Ajax
 */
class DOA_Admin_Notification_Ajax {

	/**
	 * Register AJAX actions.
	 */
	public static function init() {
		$actions = array(
			'doa_admin_send_notification'    => 'send_notification',
			'doa_admin_get_notification_history' => 'get_history',
			'doa_admin_delete_notification_batch' => 'delete_batch',
			'doa_admin_get_notification_members' => 'get_members',
		);

		foreach ( $actions as $action => $method ) {
			add_action( 'wp_ajax_' . $action, array( __CLASS__, $method ) );
		}
	}

	/**
	 * Send a notification to the selected audience.
	 */
	public static function send_notification() {
		self::verify_admin_request( 'doa_admin_send_notification' );

		$audience  = isset( $_POST['audience'] ) ? sanitize_key( wp_unslash( $_POST['audience'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$member_id = isset( $_POST['member_id'] ) ? absint( $_POST['member_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$payload   = array(
			'title'       => isset( $_POST['title'] ) ? wp_unslash( $_POST['title'] ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing
			'message'     => isset( $_POST['message'] ) ? wp_unslash( $_POST['message'] ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing
			'type'        => isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : 'info', // phpcs:ignore WordPress.Security.NonceVerification.Missing
			'queue_email' => true,
		);

		$valid = DOA_Notifications::validate_payload( $payload );

		if ( is_wp_error( $valid ) ) {
			wp_send_json_error(
				array(
					'message' => $valid->get_error_message(),
				),
				400
			);
		}

		if ( ! in_array( $audience, array( 'all', 'single', 'active_subscription', 'expired_subscription' ), true ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Invalid audience selected.', 'dr-organics-academy' ),
				),
				400
			);
		}

		if ( 'single' === $audience && $member_id < 1 ) {
			wp_send_json_error(
				array(
					'message' => __( 'Please select a member.', 'dr-organics-academy' ),
				),
				400
			);
		}

		$member_ids = DOA_Notifications::resolve_audience_member_ids( $audience, $member_id );

		if ( empty( $member_ids ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'No members matched the selected audience.', 'dr-organics-academy' ),
				),
				400
			);
		}

		$sent = DOA_Notifications::send_to_members( $member_ids, $payload );

		wp_send_json_success(
			array(
				'message' => sprintf(
					/* translators: %d: recipient count */
					_n(
						'Notification sent to %d member.',
						'Notification sent to %d members.',
						$sent,
						'dr-organics-academy'
					),
					$sent
				),
				'sent'    => $sent,
				'history' => DOA_Notifications::get_admin_history(),
			)
		);
	}

	/**
	 * Fetch admin notification history.
	 */
	public static function get_history() {
		self::verify_admin_request( 'doa_admin_get_notification_history' );

		wp_send_json_success(
			array(
				'history' => DOA_Notifications::get_admin_history(),
			)
		);
	}

	/**
	 * Delete a sent notification batch.
	 */
	public static function delete_batch() {
		self::verify_admin_request( 'doa_admin_delete_notification_batch' );

		$send_group = isset( $_POST['send_group'] ) ? sanitize_text_field( wp_unslash( $_POST['send_group'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( '' === $send_group ) {
			wp_send_json_error(
				array(
					'message' => __( 'Notification batch not found.', 'dr-organics-academy' ),
				),
				404
			);
		}

		DOA_Notifications::delete_send_group( $send_group );

		wp_send_json_success(
			array(
				'message' => __( 'Notification deleted.', 'dr-organics-academy' ),
				'history' => DOA_Notifications::get_admin_history(),
			)
		);
	}

	/**
	 * Fetch members for single-recipient select.
	 */
	public static function get_members() {
		self::verify_admin_request( 'doa_admin_get_notification_members' );

		wp_send_json_success(
			array(
				'members' => DOA_Members::get_all_for_select(),
			)
		);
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
