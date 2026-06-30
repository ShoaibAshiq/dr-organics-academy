<?php
/**
 * Admin subscription management AJAX handlers.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Admin_Subscription_Ajax
 */
class DOA_Admin_Subscription_Ajax {

	/**
	 * Register AJAX actions.
	 */
	public static function init() {
		$actions = array(
			'doa_admin_get_subscriptions'       => 'get_subscriptions',
			'doa_admin_cancel_subscription'     => 'cancel_subscription',
			'doa_admin_extend_subscription'       => 'extend_subscription',
			'doa_admin_member_payment_history'    => 'payment_history',
			'doa_admin_export_subscriptions'      => 'export_subscriptions',
			'doa_admin_subscription_page_stats'   => 'page_stats',
		);

		foreach ( $actions as $action => $method ) {
			add_action( 'wp_ajax_' . $action, array( __CLASS__, $method ) );
		}
	}

	/**
	 * List subscriptions with filters and pagination.
	 */
	public static function get_subscriptions() {
		self::verify_admin_request( 'doa_admin_get_subscriptions' );

		$status = isset( $_POST['status'] ) ? sanitize_text_field( wp_unslash( $_POST['status'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$search = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$page   = isset( $_POST['page'] ) ? absint( $_POST['page'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		$result = DOA_Subscriptions::query_admin(
			array(
				'status' => $status,
				'search' => $search,
				'page'   => $page,
			)
		);

		$subscriptions = array();

		foreach ( $result['subscriptions'] as $subscription ) {
			$subscriptions[] = DOA_Subscriptions::format_admin_list_item( $subscription );
		}

		wp_send_json_success(
			array(
				'subscriptions' => $subscriptions,
				'pagination'    => array(
					'page'  => $page,
					'total' => $result['total'],
					'pages' => $result['pages'],
				),
			)
		);
	}

	/**
	 * Cancel a subscription.
	 */
	public static function cancel_subscription() {
		self::verify_admin_request( 'doa_admin_cancel_subscription' );

		$subscription_id = isset( $_POST['subscription_id'] ) ? absint( $_POST['subscription_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( $subscription_id < 1 ) {
			wp_send_json_error(
				array(
					'message' => __( 'Invalid subscription ID.', 'dr-organics-academy' ),
				),
				400
			);
		}

		$result = DOA_Subscriptions::cancel( $subscription_id );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error(
				array(
					'message' => $result->get_error_message(),
				),
				400
			);
		}

		$subscription = DOA_Subscriptions::get_by_id( $subscription_id );

		wp_send_json_success(
			array(
				'subscription' => $subscription ? DOA_Subscriptions::format_admin_list_item( $subscription ) : null,
			)
		);
	}

	/**
	 * Extend subscription end date.
	 */
	public static function extend_subscription() {
		self::verify_admin_request( 'doa_admin_extend_subscription' );

		$subscription_id = isset( $_POST['subscription_id'] ) ? absint( $_POST['subscription_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$days            = isset( $_POST['days'] ) ? absint( $_POST['days'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( $subscription_id < 1 ) {
			wp_send_json_error(
				array(
					'message' => __( 'Invalid subscription ID.', 'dr-organics-academy' ),
				),
				400
			);
		}

		$result = DOA_Subscriptions::extend( $subscription_id, $days );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error(
				array(
					'message' => $result->get_error_message(),
				),
				400
			);
		}

		$subscription = DOA_Subscriptions::get_by_id( $subscription_id );

		wp_send_json_success(
			array(
				'subscription' => $subscription ? DOA_Subscriptions::format_admin_list_item( $subscription ) : null,
			)
		);
	}

	/**
	 * Payment history for a member.
	 */
	public static function payment_history() {
		self::verify_admin_request( 'doa_admin_member_payment_history' );

		$member_id = isset( $_POST['member_id'] ) ? absint( $_POST['member_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( $member_id < 1 ) {
			wp_send_json_error(
				array(
					'message' => __( 'Invalid member ID.', 'dr-organics-academy' ),
				),
				400
			);
		}

		wp_send_json_success(
			array(
				'history' => DOA_Subscriptions::get_payment_history_for_member( $member_id ),
			)
		);
	}

	/**
	 * Export subscriptions as CSV payload.
	 */
	public static function export_subscriptions() {
		self::verify_admin_request( 'doa_admin_export_subscriptions' );

		$status = isset( $_POST['status'] ) ? sanitize_text_field( wp_unslash( $_POST['status'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$search = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		$rows = DOA_Subscriptions::get_csv_rows(
			array(
				'status' => $status,
				'search' => $search,
			)
		);

		$handle = fopen( 'php://temp', 'r+' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen

		if ( false === $handle ) {
			wp_send_json_error(
				array(
					'message' => __( 'Could not generate export.', 'dr-organics-academy' ),
				),
				500
			);
		}

		foreach ( $rows as $row ) {
			fputcsv( $handle, $row );
		}

		rewind( $handle );
		$csv = stream_get_contents( $handle );
		fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

		wp_send_json_success(
			array(
				'filename' => 'doa-subscriptions-' . gmdate( 'Y-m-d' ) . '.csv',
				'csv'      => $csv,
			)
		);
	}

	/**
	 * Stats for subscriptions admin page.
	 */
	public static function page_stats() {
		self::verify_admin_request( 'doa_admin_subscription_page_stats' );

		$overview  = DOA_Admin_Stats::get_overview();
		$analytics = DOA_Admin_Stats::get_analytics();

		wp_send_json_success(
			array(
				'revenue_month'        => $overview['revenue_month_label'],
				'active_subscriptions' => $overview['active_subscriptions'],
				'failed_payments'      => DOA_Subscriptions::count_failed_payments(),
				'analytics'            => $analytics,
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
