<?php
/**
 * Centralized security helpers.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Security
 */
class DOA_Security {

	const SESSION_TIMEOUT = 1800;

	/**
	 * Register security hooks.
	 */
	public static function init() {
		add_action( 'send_headers', array( __CLASS__, 'send_security_headers' ) );
		add_action( 'init', array( __CLASS__, 'check_session_timeout' ), 20 );
		DOA_Compatibility::init();
	}

	/**
	 * Send security headers on academy pages.
	 */
	public static function send_security_headers() {
		if ( is_admin() || ! doa_is_academy_page() ) {
			return;
		}

		if ( headers_sent() ) {
			return;
		}

		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Frame-Options: SAMEORIGIN' );
		header( 'Referrer-Policy: strict-origin-when-cross-origin' );
		header( 'X-XSS-Protection: 1; mode=block' );

		header( 'Content-Security-Policy: ' . self::build_content_security_policy() );
	}

	/**
	 * Build CSP directives for academy pages, including third-party payment/video hosts.
	 *
	 * @return string
	 */
	private static function build_content_security_policy() {
		$script_src = "'self' 'unsafe-inline' https://fonts.googleapis.com";
		$style_src  = "'self' 'unsafe-inline' https://fonts.googleapis.com";
		$frame_src  = "'self' https://iframe.mediadelivery.net";
		$connect_src = "'self'";

		if ( self::should_allow_square_in_csp() ) {
			$square_script_hosts = 'https://sandbox.web.squarecdn.com https://web.squarecdn.com';
			$square_api_hosts    = 'https://connect.squareup.com https://connect.squareupsandbox.com https://pci-connect.squareup.com https://pci-connect.squareupsandbox.com';

			$script_src  .= ' ' . $square_script_hosts;
			$style_src   .= ' ' . $square_script_hosts;
			$frame_src   .= ' ' . $square_script_hosts;
			$connect_src .= ' ' . $square_api_hosts;
		}

		return implode(
			'; ',
			array(
				"default-src 'self'",
				"script-src {$script_src}",
				"style-src {$style_src}",
				"img-src 'self' data: https:",
				"font-src 'self' data: https://fonts.gstatic.com",
				"frame-src {$frame_src}",
				"connect-src {$connect_src}",
			)
		);
	}

	/**
	 * Whether Square Web Payments SDK hosts should be allowed in CSP.
	 *
	 * @return bool
	 */
	private static function should_allow_square_in_csp() {
		if ( ! class_exists( 'DOA_Square' ) ) {
			return false;
		}

		if ( DOA_Square::is_payments_ready() ) {
			return true;
		}

		return 'subscription' === doa_get_current_page_key();
	}

	/**
	 * Log out members after inactivity.
	 */
	public static function check_session_timeout() {
		if ( ! is_user_logged_in() || is_admin() ) {
			return;
		}

		if ( wp_doing_ajax() || wp_doing_cron() ) {
			self::touch_session_activity();
			return;
		}

		if ( ! doa_is_academy_page() ) {
			return;
		}

		$user_id  = get_current_user_id();
		$last     = (int) get_user_meta( $user_id, 'doa_last_activity', true );
		$now      = time();

		if ( $last > 0 && ( $now - $last ) > self::SESSION_TIMEOUT ) {
			wp_logout();
			wp_safe_redirect( doa_page_url( 'login' ) );
			exit;
		}

		self::touch_session_activity();
	}

	/**
	 * Update last activity timestamp for the current user.
	 */
	public static function touch_session_activity() {
		if ( ! is_user_logged_in() ) {
			return;
		}

		update_user_meta( get_current_user_id(), 'doa_last_activity', time() );
	}

	/**
	 * Regenerate auth session on login.
	 *
	 * @param int $user_id User ID.
	 */
	public static function regenerate_session( $user_id ) {
		$user_id = absint( $user_id );

		if ( $user_id < 1 ) {
			return;
		}

		$manager = WP_Session_Tokens::get_instance( $user_id );
		$manager->destroy_all();
		update_user_meta( $user_id, 'doa_last_activity', time() );
	}

	/**
	 * Verify admin AJAX request.
	 *
	 * @param string $action Nonce action.
	 */
	public static function verify_admin_ajax( $action ) {
		if ( ! current_user_can( DOA_ADMIN_CAPABILITY ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'You do not have permission to perform this action.', 'dr-organics-academy' ),
				),
				403
			);
		}

		self::verify_nonce_or_die( $action );
	}

	/**
	 * Verify member AJAX request.
	 *
	 * @param string $action                    Nonce action.
	 * @param array  $args                    Requirement flags.
	 * @return object Member row.
	 */
	public static function verify_member_ajax( $action, $args = array() ) {
		$defaults = array(
			'require_subscription' => false,
			'require_active_account' => true,
		);

		$args = wp_parse_args( $args, $defaults );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error(
				array(
					'message' => __( 'You must be logged in.', 'dr-organics-academy' ),
				),
				401
			);
		}

		self::verify_nonce_or_die( $action );
		self::touch_session_activity();

		$member = doa_get_current_member();

		if ( ! $member ) {
			wp_send_json_error(
				array(
					'message' => __( 'Academy membership not found.', 'dr-organics-academy' ),
				),
				403
			);
		}

		if ( $args['require_active_account'] && DOA_Members::is_suspended( $member ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Your account has been suspended.', 'dr-organics-academy' ),
				),
				403
			);
		}

		if ( $args['require_subscription'] && ! doa_user_has_active_access() ) {
			wp_send_json_error(
				array(
					'message' => __( 'Active membership is required.', 'dr-organics-academy' ),
				),
				403
			);
		}

		return $member;
	}

	/**
	 * Verify a request nonce or send JSON error.
	 *
	 * @param string $action Nonce action.
	 */
	public static function verify_nonce_or_die( $action ) {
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

	/**
	 * Verify form nonce from POST field.
	 *
	 * @param string $action    Nonce action.
	 * @param string $field_name POST field name.
	 * @return bool
	 */
	public static function verify_form_nonce( $action, $field_name ) {
		$nonce = isset( $_POST[ $field_name ] ) ? sanitize_text_field( wp_unslash( $_POST[ $field_name ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		return (bool) wp_verify_nonce( $nonce, $action );
	}

	/**
	 * Sanitize and escape user-facing error message.
	 *
	 * @param string $message Message.
	 * @return string
	 */
	public static function public_error_message( $message ) {
		return esc_html( sanitize_text_field( $message ) );
	}
}
