<?php
/**
 * Admin member management AJAX handlers.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Admin_Member_Ajax
 */
class DOA_Admin_Member_Ajax {

	/**
	 * Register AJAX actions.
	 */
	public static function init() {
		$actions = array(
			'doa_admin_get_members'      => 'get_members',
			'doa_admin_get_member'       => 'get_member',
			'doa_admin_suspend_member'   => 'suspend_member',
			'doa_admin_reactivate_member' => 'reactivate_member',
			'doa_admin_delete_member'    => 'delete_member',
		);

		foreach ( $actions as $action => $method ) {
			add_action( 'wp_ajax_' . $action, array( __CLASS__, $method ) );
		}
	}

	/**
	 * List members with search, filter, and pagination.
	 */
	public static function get_members() {
		self::verify_admin_request( 'doa_admin_get_members' );

		$status = isset( $_POST['status'] ) ? sanitize_text_field( wp_unslash( $_POST['status'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$search = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$page   = isset( $_POST['page'] ) ? absint( $_POST['page'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		$result = DOA_Members::query_admin(
			array(
				'status' => $status,
				'search' => $search,
				'page'   => $page,
			)
		);

		$members = array();

		foreach ( $result['members'] as $member ) {
			$members[] = DOA_Members::format_admin_list_item( $member );
		}

		wp_send_json_success(
			array(
				'members'    => $members,
				'pagination' => array(
					'page'  => $page,
					'total' => $result['total'],
					'pages' => $result['pages'],
				),
			)
		);
	}

	/**
	 * Get single member details.
	 */
	public static function get_member() {
		self::verify_admin_request( 'doa_admin_get_member' );

		$member_id = isset( $_POST['member_id'] ) ? absint( $_POST['member_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( $member_id < 1 ) {
			wp_send_json_error(
				array(
					'message' => __( 'Invalid member ID.', 'dr-organics-academy' ),
				),
				400
			);
		}

		$details = DOA_Members::get_admin_details( $member_id );

		if ( ! $details ) {
			wp_send_json_error(
				array(
					'message' => __( 'Member not found.', 'dr-organics-academy' ),
				),
				404
			);
		}

		wp_send_json_success(
			array(
				'member' => $details,
			)
		);
	}

	/**
	 * Suspend a member account.
	 */
	public static function suspend_member() {
		self::verify_admin_request( 'doa_admin_suspend_member' );

		$member_id = isset( $_POST['member_id'] ) ? absint( $_POST['member_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( $member_id < 1 ) {
			wp_send_json_error(
				array(
					'message' => __( 'Invalid member ID.', 'dr-organics-academy' ),
				),
				400
			);
		}

		$updated = DOA_Members::update( $member_id, array( 'status' => 'suspended' ) );

		if ( ! $updated ) {
			wp_send_json_error(
				array(
					'message' => __( 'Could not suspend member.', 'dr-organics-academy' ),
				),
				500
			);
		}

		wp_send_json_success(
			array(
				'member' => DOA_Members::format_admin_list_item( DOA_Members::get_by_id( $member_id ) ),
			)
		);
	}

	/**
	 * Reactivate a suspended member.
	 */
	public static function reactivate_member() {
		self::verify_admin_request( 'doa_admin_reactivate_member' );

		$member_id = isset( $_POST['member_id'] ) ? absint( $_POST['member_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( $member_id < 1 ) {
			wp_send_json_error(
				array(
					'message' => __( 'Invalid member ID.', 'dr-organics-academy' ),
				),
				400
			);
		}

		$updated = DOA_Members::update( $member_id, array( 'status' => 'active' ) );

		if ( ! $updated ) {
			wp_send_json_error(
				array(
					'message' => __( 'Could not reactivate member.', 'dr-organics-academy' ),
				),
				500
			);
		}

		wp_send_json_success(
			array(
				'member' => DOA_Members::format_admin_list_item( DOA_Members::get_by_id( $member_id ) ),
			)
		);
	}

	/**
	 * Delete member and related records.
	 */
	public static function delete_member() {
		self::verify_admin_request( 'doa_admin_delete_member' );

		$member_id = isset( $_POST['member_id'] ) ? absint( $_POST['member_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( $member_id < 1 ) {
			wp_send_json_error(
				array(
					'message' => __( 'Invalid member ID.', 'dr-organics-academy' ),
				),
				400
			);
		}

		$result = DOA_Members::delete_member( $member_id );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error(
				array(
					'message' => $result->get_error_message(),
				),
				400
			);
		}

		wp_send_json_success(
			array(
				'message' => __( 'Member deleted successfully.', 'dr-organics-academy' ),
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
