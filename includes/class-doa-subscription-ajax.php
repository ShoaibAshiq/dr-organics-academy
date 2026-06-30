<?php
/**
 * AJAX handlers for subscription checkout.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Subscription_Ajax
 */
class DOA_Subscription_Ajax {

	/**
	 * Register AJAX actions.
	 */
	public static function init() {
		add_action( 'wp_ajax_doa_process_fake_payment', array( __CLASS__, 'process_fake_payment' ) );
		add_action( 'wp_ajax_doa_process_square_payment', array( __CLASS__, 'process_square_payment' ) );
		add_action( 'wp_ajax_doa_pre_warm_checkout', array( __CLASS__, 'pre_warm_checkout' ) );
	}

	/**
	 * Activate a subscription using the temporary fake payment flow.
	 */
	public static function process_fake_payment() {
		if ( ! doa_fake_payments_enabled() ) {
			wp_send_json_error(
				array(
					'message' => __( 'Test payments are not enabled.', 'dr-organics-academy' ),
				),
				403
			);
		}

		DOA_Security::verify_member_ajax(
			'doa_process_fake_payment',
			array(
				'require_subscription'   => false,
				'require_active_account' => true,
			)
		);

		$member = doa_get_current_member();

		if ( ! $member ) {
			wp_send_json_error(
				array(
					'message' => __( 'Academy membership not found.', 'dr-organics-academy' ),
				),
				403
			);
		}

		if ( DOA_Subscriptions::has_active_subscription( (int) $member->id ) ) {
			wp_send_json_success(
				array(
					'message'  => __( 'Your subscription is already active.', 'dr-organics-academy' ),
					'redirect' => doa_page_url( 'dashboard' ),
				)
			);
		}

		$result = DOA_Subscriptions::create_for_member( (int) $member->id );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error(
				array(
					'message' => $result->get_error_message(),
				)
			);
		}

		wp_send_json_success(
			array(
				'message'  => __( 'Payment successful! Welcome to the Academy.', 'dr-organics-academy' ),
				'redirect' => doa_page_url( 'dashboard' ),
			)
		);
	}

	/**
	 * Activate a subscription using Square Web Payments.
	 */
	public static function process_square_payment() {
		if ( ! DOA_Square::is_payments_ready() ) {
			wp_send_json_error(
				array(
					'message' => __( 'Square payments are not configured yet.', 'dr-organics-academy' ),
				),
				403
			);
		}

		DOA_Security::verify_member_ajax(
			'doa_process_square_payment',
			array(
				'require_subscription'     => false,
				'require_active_account'   => true,
			)
		);

		$member = doa_get_current_member();

		if ( ! $member ) {
			wp_send_json_error(
				array(
					'message' => __( 'Academy membership not found.', 'dr-organics-academy' ),
				),
				403
			);
		}

		if ( DOA_Subscriptions::has_active_subscription( (int) $member->id ) ) {
			wp_send_json_success(
				array(
					'message'  => __( 'Your subscription is already active.', 'dr-organics-academy' ),
					'redirect' => doa_page_url( 'dashboard' ),
				)
			);
		}

		// Give the checkout handler 120 seconds — Square API calls are sequential and slow.
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 120 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.set_time_limit_set_time_limit
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in caller.
		$source_id = isset( $_POST['source_id'] ) ? sanitize_text_field( wp_unslash( $_POST['source_id'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in caller.
		$verification_token = isset( $_POST['verification_token'] ) ? sanitize_text_field( wp_unslash( $_POST['verification_token'] ) ) : '';

		$result = DOA_Square::process_member_checkout( (int) $member->id, $source_id, $verification_token );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error(
				array(
					'message' => $result->get_error_message(),
				)
			);
		}

		wp_send_json_success(
			array(
				'message'  => __( 'Payment successful! Welcome to the Academy.', 'dr-organics-academy' ),
				'redirect' => doa_page_url( 'dashboard' ),
			)
		);
	}

	/**
	 * Pre-warm the Square catalog plan so it is cached before the first checkout.
	 *
	 * This eliminates the 2 extra API calls that happen the very first time a
	 * subscription plan variation is created in Square. Called silently on
	 * subscription page load so the catalog is ready when the user clicks Pay Now.
	 */
	public static function pre_warm_checkout() {
		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => 'Not logged in.' ), 401 );
		}

		check_ajax_referer( 'doa_pre_warm_checkout', 'nonce' );

		if ( ! DOA_Square::is_payments_ready() ) {
			wp_send_json_error( array( 'message' => 'Square not ready.' ) );
		}

		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 60 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.set_time_limit_set_time_limit
		}

		$result = DOA_Square::ensure_subscription_plan_variation();

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success( array( 'warmed' => true ) );
	}
}
