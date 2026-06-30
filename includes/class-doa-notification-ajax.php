<?php
/**
 * Member notification AJAX handlers.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Notification_Ajax
 */
class DOA_Notification_Ajax {

	/**
	 * Register AJAX actions.
	 */
	public static function init() {
		$actions = array(
			'doa_get_notifications'            => 'get_notifications',
			'doa_get_unread_notification_count' => 'get_unread_count',
			'doa_mark_notification_read'       => 'mark_read',
			'doa_mark_all_notifications_read'    => 'mark_all_read',
			'doa_delete_notification'            => 'delete_notification',
		);

		foreach ( $actions as $action => $method ) {
			add_action( 'wp_ajax_' . $action, array( __CLASS__, $method ) );
		}
	}

	/**
	 * Fetch paginated notifications for the current member.
	 */
	public static function get_notifications() {
		$member = self::verify_member_request( 'doa_get_notifications' );

		$page   = isset( $_POST['page'] ) ? absint( $_POST['page'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$type   = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$result = DOA_Notifications::get_for_member( (int) $member->id, $page, $type );
		$items  = array();

		foreach ( $result['notifications'] as $notification ) {
			$items[] = DOA_Notifications::format_for_api( $notification );
		}

		wp_send_json_success(
			array(
				'notifications' => $items,
				'unread_count'  => DOA_Notifications::count_unread( (int) $member->id ),
				'pagination'    => array(
					'page'     => $page,
					'per_page' => DOA_Notifications::PER_PAGE,
					'total'    => $result['total'],
					'pages'    => $result['pages'],
				),
			)
		);
	}

	/**
	 * Return unread notification count for badge polling.
	 */
	public static function get_unread_count() {
		$member = self::verify_member_request( 'doa_get_unread_notification_count' );

		$unread = DOA_Notifications::count_unread( (int) $member->id );
		$recent = array();

		foreach ( DOA_Notifications::get_unread_for_member( (int) $member->id, 3 ) as $notification ) {
			$recent[] = DOA_Notifications::format_for_api( $notification );
		}

		wp_send_json_success(
			array(
				'unread_count'  => $unread,
				'notifications' => $recent,
			)
		);
	}

	/**
	 * Mark one notification as read.
	 */
	public static function mark_read() {
		$member = self::verify_member_request( 'doa_mark_notification_read' );

		$notification_id = isset( $_POST['notification_id'] ) ? absint( $_POST['notification_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( $notification_id < 1 ) {
			wp_send_json_error(
				array(
					'message' => __( 'Notification not found.', 'dr-organics-academy' ),
				),
				404
			);
		}

		DOA_Notifications::mark_read( $notification_id, (int) $member->id );

		wp_send_json_success(
			array(
				'unread_count' => DOA_Notifications::count_unread( (int) $member->id ),
			)
		);
	}

	/**
	 * Mark all notifications as read.
	 */
	public static function mark_all_read() {
		$member = self::verify_member_request( 'doa_mark_all_notifications_read' );

		DOA_Notifications::mark_all_read( (int) $member->id );

		wp_send_json_success(
			array(
				'unread_count' => 0,
			)
		);
	}

	/**
	 * Delete a member notification.
	 */
	public static function delete_notification() {
		$member = self::verify_member_request( 'doa_delete_notification' );

		$notification_id = isset( $_POST['notification_id'] ) ? absint( $_POST['notification_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( $notification_id < 1 ) {
			wp_send_json_error(
				array(
					'message' => __( 'Notification not found.', 'dr-organics-academy' ),
				),
				404
			);
		}

		DOA_Notifications::delete_for_member( $notification_id, (int) $member->id );

		wp_send_json_success(
			array(
				'unread_count' => DOA_Notifications::count_unread( (int) $member->id ),
			)
		);
	}

	/**
	 * Verify nonce, login, and member record.
	 *
	 * @param string $action Nonce action.
	 * @return object
	 */
	private static function verify_member_request( $action ) {
		return DOA_Security::verify_member_ajax(
			$action,
			array(
				'require_subscription'   => false,
				'require_active_account' => true,
			)
		);
	}
}
