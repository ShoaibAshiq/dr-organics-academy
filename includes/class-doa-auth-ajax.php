<?php
/**
 * AJAX endpoints for auth forms.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Auth_Ajax
 */
class DOA_Auth_Ajax {

	/**
	 * Register AJAX actions.
	 */
	public static function init() {
		$actions = array(
			'doa_register'        => 'register',
			'doa_login'           => 'login',
			'doa_logout'          => 'logout',
			'doa_forgot_password' => 'forgot_password',
			'doa_reset_password'  => 'reset_password',
		);

		foreach ( $actions as $action => $method ) {
			add_action( 'wp_ajax_' . $action, array( __CLASS__, $method ) );
			add_action( 'wp_ajax_nopriv_' . $action, array( __CLASS__, $method ) );
		}
	}

	/**
	 * Handle registration AJAX.
	 */
	public static function register() {
		self::verify_nonce( 'doa_register' );
		$result = DOA_Auth::register( wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		self::respond( $result );
	}

	/**
	 * Handle login AJAX.
	 */
	public static function login() {
		self::verify_nonce( 'doa_login' );
		$result = DOA_Auth::login( wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		self::respond( $result );
	}

	/**
	 * Handle logout AJAX.
	 */
	public static function logout() {
		if ( ! is_user_logged_in() ) {
			wp_send_json_success(
				array(
					'message'  => __( 'You are already logged out.', 'dr-organics-academy' ),
					'redirect' => doa_page_url( 'login' ),
				)
			);
		}

		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( ! wp_verify_nonce( $nonce, 'doa_logout' ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Security check failed. Please refresh the page and try again.', 'dr-organics-academy' ),
				),
				403
			);
		}

		wp_logout();

		wp_send_json_success(
			array(
				'message'  => __( 'Logged out successfully.', 'dr-organics-academy' ),
				'redirect' => doa_page_url( 'login' ),
			)
		);
	}

	/**
	 * Handle forgot-password AJAX.
	 */
	public static function forgot_password() {
		self::verify_nonce( 'doa_forgot_password' );
		$result = DOA_Auth::forgot_password( wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		self::respond( $result );
	}

	/**
	 * Handle reset-password AJAX.
	 */
	public static function reset_password() {
		self::verify_nonce( 'doa_reset_password' );

		$input = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( empty( $input['token'] ) && ! empty( $input['doa_reset_token'] ) ) {
			$input['token'] = $input['doa_reset_token'];
		}

		$result = DOA_Auth::reset_password( $input );
		self::respond( $result );
	}

	/**
	 * Verify a form nonce.
	 *
	 * @param string $action Nonce action.
	 */
	private static function verify_nonce( $action ) {
		$nonce = isset( $_POST[ $action . '_nonce' ] )
			? sanitize_text_field( wp_unslash( $_POST[ $action . '_nonce' ] ) )
			: '';

		if ( ! wp_verify_nonce( $nonce, $action ) ) {
			wp_send_json(
				array(
					'success' => false,
					'message' => __( 'Security check failed. Please refresh the page and try again.', 'dr-organics-academy' ),
				),
				403
			);
		}
	}

	/**
	 * Send a JSON response and exit.
	 *
	 * @param array<string, mixed> $result Result array.
	 */
	private static function respond( $result ) {
		if ( ! empty( $result['success'] ) ) {
			wp_send_json_success( $result );
		}

		wp_send_json_error( $result );
	}
}
