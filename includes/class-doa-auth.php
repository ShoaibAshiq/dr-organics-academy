<?php
/**
 * Registration, login, and password reset logic.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Auth
 */
class DOA_Auth {

	/**
	 * Minimum password length.
	 */
	const MIN_PASSWORD_LENGTH = 8;

	/**
	 * Register hooks.
	 */
	public static function init() {
		DOA_Auth_Ajax::init();
		DOA_Access_Control::init();

		add_filter( 'doa_rendered_template', array( __CLASS__, 'prepare_auth_template' ), 10, 2 );
	}

	/**
	 * Guest-only academy page keys.
	 *
	 * @return string[]
	 */
	public static function get_guest_page_keys() {
		return DOA_Access_Control::get_guest_only_page_keys();
	}

	/**
	 * Public pages that do not require login.
	 *
	 * @return string[]
	 */
	public static function get_public_page_keys() {
		return DOA_Access_Control::get_public_page_keys();
	}

	/**
	 * Register a new academy member.
	 *
	 * @param array<string, mixed> $input Form data.
	 * @return array<string, mixed>
	 */
	public static function register( $input ) {
		if ( DOA_Login_Limiter::is_ip_action_blocked( 'register' ) ) {
			return self::error( DOA_Login_Limiter::get_lockout_message() );
		}

		$full_name = sanitize_text_field( $input['full_name'] ?? '' );
		$email     = sanitize_email( $input['email'] ?? '' );
		$password  = $input['password'] ?? '';
		$confirm   = $input['confirm_password'] ?? '';

		if ( '' === $full_name ) {
			return self::error( __( 'Please enter your full name.', 'dr-organics-academy' ) );
		}

		if ( '' === $email || ! is_email( $email ) ) {
			return self::error( __( 'Please enter a valid email address.', 'dr-organics-academy' ) );
		}

		if ( '' === $password ) {
			return self::error( __( 'Please enter a password.', 'dr-organics-academy' ) );
		}

		$strength = self::validate_password_strength( $password );
		if ( is_wp_error( $strength ) ) {
			return self::error( $strength->get_error_message() );
		}

		if ( $password !== $confirm ) {
			return self::error( __( 'Passwords do not match. Please try again.', 'dr-organics-academy' ) );
		}

		if ( empty( $input['terms'] ) ) {
			return self::error( __( 'Please agree to the Terms & Conditions to continue.', 'dr-organics-academy' ) );
		}

		if ( email_exists( $email ) || DOA_Members::email_exists( $email ) ) {
			DOA_Login_Limiter::record_ip_action_failure( 'register' );
			return self::error( __( 'An account with this email already exists.', 'dr-organics-academy' ) );
		}

		$username = self::generate_username( $email );
		$user_id  = wp_create_user( $username, $password, $email );

		if ( is_wp_error( $user_id ) ) {
			DOA_Login_Limiter::record_ip_action_failure( 'register' );
			return self::error( $user_id->get_error_message() );
		}

		wp_update_user(
			array(
				'ID'           => $user_id,
				'display_name' => $full_name,
				'first_name'   => $full_name,
				'role'         => 'subscriber',
			)
		);

		$member_id = DOA_Members::create(
			array(
				'user_id'   => $user_id,
				'full_name' => $full_name,
				'email'     => $email,
				'status'    => 'active',
			)
		);

		if ( ! $member_id ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
			wp_delete_user( $user_id );
			return self::error( __( 'Registration failed. Please try again.', 'dr-organics-academy' ) );
		}

		self::set_user_session( $user_id, false );

		$member = DOA_Members::get_by_id( $member_id );
		if ( $member ) {
			DOA_Email::send_welcome( $member );
			DOA_Email::send_admin_new_member( $member );
		}

		return self::success(
			__( 'Account created! Redirecting to complete your subscription…', 'dr-organics-academy' ),
			array(
				'redirect' => doa_page_url( 'subscription' ),
			)
		);
	}

	/**
	 * Log a member in.
	 *
	 * @param array<string, mixed> $input Form data.
	 * @return array<string, mixed>
	 */
	public static function login( $input ) {
		$email    = sanitize_email( $input['email'] ?? '' );
		$password = $input['password'] ?? '';
		$remember = ! empty( $input['remember'] );

		if ( '' === $email || ! is_email( $email ) ) {
			return self::error( __( 'Please enter a valid email address.', 'dr-organics-academy' ) );
		}

		if ( '' === $password ) {
			return self::error( __( 'Please enter your password.', 'dr-organics-academy' ) );
		}

		if ( DOA_Login_Limiter::is_blocked( $email ) ) {
			return self::error( DOA_Login_Limiter::get_lockout_message() );
		}

		$user = get_user_by( 'email', $email );

		if ( ! $user || ! wp_check_password( $password, $user->user_pass, $user->ID ) ) {
			DOA_Login_Limiter::record_failure( $email );
			$remaining = DOA_Login_Limiter::remaining_attempts( $email );

			if ( 0 === $remaining ) {
				return self::error( DOA_Login_Limiter::get_lockout_message() );
			}

			return self::error( __( 'Invalid email or password. Please try again.', 'dr-organics-academy' ) );
		}

		$member = DOA_Members::get_by_user_id( $user->ID );

		if ( ! $member ) {
			if ( user_can( $user, DOA_ADMIN_CAPABILITY ) ) {
				DOA_Login_Limiter::clear( $email );
				DOA_Security::regenerate_session( $user->ID );
				self::set_user_session( $user->ID, $remember );

				return self::success(
					__( 'Login successful. Redirecting…', 'dr-organics-academy' ),
					array(
						'redirect' => doa_page_url( 'admin_dashboard' ),
					)
				);
			}

			return self::error( __( 'No academy membership found for this account.', 'dr-organics-academy' ) );
		}

		if ( ! DOA_Members::is_active( $member ) ) {
			return self::error( __( 'Your account has been suspended. Please contact support.', 'dr-organics-academy' ) );
		}

		DOA_Login_Limiter::clear( $email );
		DOA_Security::regenerate_session( $user->ID );
		self::set_user_session( $user->ID, $remember );

		$redirect = doa_page_url( 'dashboard' );
		if ( user_can( $user, DOA_ADMIN_CAPABILITY ) ) {
			$redirect = doa_page_url( 'admin_dashboard' );
		} elseif ( ! DOA_Subscriptions::has_active_subscription( (int) $member->id ) ) {
			$redirect = doa_page_url( 'subscription' );
		}

		return self::success(
			__( 'Login successful. Redirecting…', 'dr-organics-academy' ),
			array(
				'redirect' => $redirect,
			)
		);
	}

	/**
	 * Send a password reset email.
	 *
	 * @param array<string, mixed> $input Form data.
	 * @return array<string, mixed>
	 */
	public static function forgot_password( $input ) {
		$email = sanitize_email( $input['email'] ?? '' );

		if ( '' === $email || ! is_email( $email ) ) {
			return self::error( __( 'Please enter a valid email address.', 'dr-organics-academy' ) );
		}

		if ( DOA_Login_Limiter::is_action_blocked( $email, 'forgot_password' ) ) {
			return self::error( DOA_Login_Limiter::get_lockout_message() );
		}

		$account = self::resolve_reset_account( $email );

		if ( ! $account ) {
			DOA_Login_Limiter::clear_action( $email, 'forgot_password' );

			return self::success(
				__( 'If an account exists for that email, a reset link has been sent.', 'dr-organics-academy' ),
				array( 'email' => $email )
			);
		}

		$token = DOA_Password_Resets::create_token( $account );

		if ( ! $token ) {
			DOA_Login_Limiter::record_action_failure( $email, 'forgot_password' );

			return self::error( __( 'Unable to generate a reset link. Please try again.', 'dr-organics-academy' ) );
		}

		$reset_url = add_query_arg(
			array(
				'token' => rawurlencode( $token ),
			),
			doa_page_url( 'reset_password' )
		);

		$sent = DOA_Email::send_password_reset(
			$account['email'],
			$account['full_name'],
			$reset_url,
			(int) $account['member_id']
		);

		if ( ! $sent ) {
			DOA_Login_Limiter::record_action_failure( $email, 'forgot_password' );

			$error = DOA_Email::get_last_mail_error();
			$message = $error
				? sprintf(
					/* translators: %s: mail error details */
					__( 'Unable to send the reset email: %s', 'dr-organics-academy' ),
					$error
				)
				: __( 'Unable to send the reset email. Please contact support or try again later.', 'dr-organics-academy' );

			return self::error( $message );
		}

		DOA_Login_Limiter::clear_action( $email, 'forgot_password' );

		return self::success(
			__( 'We have sent a password reset link to your email.', 'dr-organics-academy' ),
			array( 'email' => $email )
		);
	}

	/**
	 * Resolve an academy account eligible for password reset.
	 *
	 * @param string $email Email address.
	 * @return array{member_id:int,email:string,full_name:string,user_id:int}|null
	 */
	private static function resolve_reset_account( $email ) {
		$member = DOA_Members::get_by_email( $email );

		if ( $member ) {
			return array(
				'member_id' => (int) $member->id,
				'email'     => sanitize_email( $member->email ),
				'full_name' => (string) ( $member->full_name ?? '' ),
				'user_id'   => (int) ( $member->user_id ?? 0 ),
			);
		}

		$user = get_user_by( 'email', $email );

		if ( ! $user ) {
			return null;
		}

		$linked_member = DOA_Members::get_by_user_id( (int) $user->ID );

		if ( $linked_member ) {
			return array(
				'member_id' => (int) $linked_member->id,
				'email'     => sanitize_email( $linked_member->email ),
				'full_name' => (string) ( $linked_member->full_name ?? $user->display_name ),
				'user_id'   => (int) $user->ID,
			);
		}

		if ( user_can( $user, DOA_ADMIN_CAPABILITY ) ) {
			return array(
				'member_id' => 0,
				'email'     => sanitize_email( $user->user_email ),
				'full_name' => (string) $user->display_name,
				'user_id'   => (int) $user->ID,
			);
		}

		return null;
	}

	/**
	 * Reset a password using a valid token.
	 *
	 * @param array<string, mixed> $input Form data.
	 * @return array<string, mixed>
	 */
	public static function reset_password( $input ) {
		$token   = sanitize_text_field( $input['token'] ?? '' );
		$pass    = $input['new_password'] ?? '';
		$confirm = $input['confirm_password'] ?? '';

		if ( '' === $token ) {
			return self::error( __( 'Invalid or expired reset link.', 'dr-organics-academy' ) );
		}

		$reset_row = DOA_Password_Resets::validate_token( $token );

		if ( ! $reset_row ) {
			return self::error( __( 'Invalid or expired reset link. Please request a new one.', 'dr-organics-academy' ) );
		}

		if ( '' === $pass ) {
			return self::error( __( 'Please enter a new password.', 'dr-organics-academy' ) );
		}

		$strength = self::validate_password_strength( $pass );
		if ( is_wp_error( $strength ) ) {
			return self::error( $strength->get_error_message() );
		}

		if ( $pass !== $confirm ) {
			return self::error( __( 'Passwords do not match. Please try again.', 'dr-organics-academy' ) );
		}

		$member = DOA_Members::get_by_id( (int) $reset_row->member_id );
		$user_id = 0;

		if ( $member && ! empty( $member->user_id ) ) {
			$user_id = (int) $member->user_id;
		} elseif ( 0 === (int) $reset_row->member_id ) {
			$user = get_user_by( 'email', $reset_row->email );

			if ( $user ) {
				$user_id = (int) $user->ID;
			}
		}

		if ( $user_id < 1 ) {
			return self::error( __( 'Unable to locate your account. Please contact support.', 'dr-organics-academy' ) );
		}

		wp_set_password( $pass, $user_id );
		DOA_Password_Resets::mark_used( (int) $reset_row->id );
		DOA_Security::regenerate_session( $user_id );

		return self::success(
			__( 'Password updated! Redirecting to login…', 'dr-organics-academy' ),
			array(
				'redirect' => doa_page_url( 'login' ),
			)
		);
	}

	/**
	 * Validate password strength.
	 *
	 * @param string $password Password.
	 * @return true|WP_Error
	 */
	public static function validate_password_strength( $password ) {
		if ( strlen( $password ) < self::MIN_PASSWORD_LENGTH ) {
			return new WP_Error(
				'doa_weak_password',
				sprintf(
					/* translators: %d: minimum password length */
					__( 'Password must be at least %d characters long.', 'dr-organics-academy' ),
					self::MIN_PASSWORD_LENGTH
				)
			);
		}

		if ( ! preg_match( '/[A-Za-z]/', $password ) || ! preg_match( '/[0-9]/', $password ) ) {
			return new WP_Error(
				'doa_weak_password',
				__( 'Password must include at least one letter and one number.', 'dr-organics-academy' )
			);
		}

		return true;
	}

	/**
	 * Inject auth fields and remember-me into rendered templates.
	 *
	 * @param string $html              Rendered HTML.
	 * @param string $template_filename Template filename.
	 * @return string
	 */
	public static function prepare_auth_template( $html, $template_filename ) {
		if ( 'login.html' === $template_filename ) {
			$html = self::inject_remember_me( $html );
			$html = self::inject_nonce_field( $html, 'dro-login-form', 'doa_login' );
			$html = str_replace( 'href="forgot-password.html"', 'href="' . esc_url( doa_page_url( 'forgot_password' ) ) . '"', $html );
			$html = str_replace( 'href="register.html"', 'href="' . esc_url( doa_page_url( 'register' ) ) . '"', $html );
		}

		if ( 'register.html' === $template_filename ) {
			$html = self::inject_nonce_field( $html, 'dro-register-form', 'doa_register' );
			$html = str_replace( 'href="terms.html"', 'href="' . esc_url( doa_page_url( 'terms' ) ) . '"', $html );
			$html = str_replace( 'href="privacy.html"', 'href="' . esc_url( doa_page_url( 'privacy' ) ) . '"', $html );
			$html = str_replace( 'href="login.html"', 'href="' . esc_url( doa_page_url( 'login' ) ) . '"', $html );
		}

		if ( 'forgot-password.html' === $template_filename ) {
			$html = self::inject_nonce_field( $html, 'dro-fp-form', 'doa_forgot_password' );
		}

		if ( 'reset-password.html' === $template_filename ) {
			$html = self::inject_nonce_field( $html, 'dro-reset-form', 'doa_reset_password' );

			$token = isset( $_GET['token'] ) ? sanitize_text_field( wp_unslash( $_GET['token'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

			if ( '' !== $token ) {
				$html = self::inject_hidden_input( $html, 'dro-reset-form', 'token', $token );
			} else {
				$html = self::inject_invalid_reset_notice( $html );
			}
		}

		return $html;
	}

	/**
	 * Create a logged-in session.
	 *
	 * @param int  $user_id  WordPress user ID.
	 * @param bool $remember Remember me flag.
	 */
	private static function set_user_session( $user_id, $remember ) {
		$user = get_userdata( $user_id );

		if ( ! $user ) {
			return;
		}

		wp_set_current_user( $user_id );
		wp_set_auth_cookie( $user_id, $remember );
		do_action( 'wp_login', $user->user_login, $user );
	}

	/**
	 * Generate a unique WordPress username from an email.
	 *
	 * @param string $email Email address.
	 * @return string
	 */
	private static function generate_username( $email ) {
		$base = sanitize_user( strstr( $email, '@', true ), true );

		if ( '' === $base ) {
			$base = 'member';
		}

		$username = $base;
		$suffix   = 1;

		while ( username_exists( $username ) ) {
			$username = $base . $suffix;
			++$suffix;
		}

		return $username;
	}

	/**
	 * Inject remember-me checkbox into the login form.
	 *
	 * @param string $html Login template HTML.
	 * @return string
	 */
	private static function inject_remember_me( $html ) {
		$markup = '<div class="dro-remember-row form-check">' .
			'<input type="checkbox" class="form-check-input" id="doa-remember" name="remember" value="1">' .
			'<label class="form-check-label" for="doa-remember">' . esc_html__( 'Remember me', 'dr-organics-academy' ) . '</label>' .
			'</div>';

		if ( false !== strpos( $html, 'dro-remember-row' ) ) {
			return $html;
		}

		$search = '<div class="dro-forgot-row">';

		if ( false !== strpos( $html, $search ) ) {
			return str_replace( $search, $markup . $search, $html );
		}

		return $html;
	}

	/**
	 * Inject a nonce field into a form.
	 *
	 * @param string $html         Template HTML.
	 * @param string $form_marker  Form class or ID marker.
	 * @param string $nonce_action Nonce action name.
	 * @return string
	 */
	private static function inject_nonce_field( $html, $form_marker, $nonce_action ) {
		$field_name = $nonce_action . '_nonce';
		$nonce      = wp_create_nonce( $nonce_action );
		$hidden     = '<input type="hidden" name="' . esc_attr( $field_name ) . '" value="' . esc_attr( $nonce ) . '">';

		return self::inject_after_form_open( $html, $form_marker, $hidden );
	}

	/**
	 * Inject a hidden input into a form.
	 *
	 * @param string $html        Template HTML.
	 * @param string $form_marker Form class or ID marker.
	 * @param string $name        Input name.
	 * @param string $value       Input value.
	 * @return string
	 */
	private static function inject_hidden_input( $html, $form_marker, $name, $value ) {
		$hidden = '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';

		return self::inject_after_form_open( $html, $form_marker, $hidden );
	}

	/**
	 * Insert markup immediately after a form opening tag.
	 *
	 * @param string $html        Template HTML.
	 * @param string $form_marker Class or ID substring to locate the form.
	 * @param string $markup      Markup to inject.
	 * @return string
	 */
	private static function inject_after_form_open( $html, $form_marker, $markup ) {
		if ( false !== strpos( $html, $markup ) ) {
			return $html;
		}

		$pattern = '/(<form[^>]*' . preg_quote( $form_marker, '/' ) . '[^>]*>)/i';
		$updated = preg_replace( $pattern, '$1' . $markup, $html, 1 );

		return is_string( $updated ) ? $updated : $html;
	}

	/**
	 * Show an error when reset token is missing from the URL.
	 *
	 * @param string $html Template HTML.
	 * @return string
	 */
	private static function inject_invalid_reset_notice( $html ) {
		$notice = '<div class="dro-fp-error" style="display:block;" role="alert">' .
			'<i class="fas fa-exclamation-circle"></i>' .
			'<span>' . esc_html__( 'Invalid or expired reset link. Please request a new one.', 'dr-organics-academy' ) . '</span>' .
			'</div>';

		return str_replace( '<form id="dro-reset-form"', $notice . '<form id="dro-reset-form" data-doa-invalid-token="1"', $html );
	}

	/**
	 * Build an error response array.
	 *
	 * @param string $message Error message.
	 * @return array<string, mixed>
	 */
	private static function error( $message ) {
		return array(
			'success' => false,
			'message' => $message,
		);
	}

	/**
	 * Build a success response array.
	 *
	 * @param string               $message Success message.
	 * @param array<string, mixed> $data    Extra response data.
	 * @return array<string, mixed>
	 */
	private static function success( $message, $data = array() ) {
		return array_merge(
			array(
				'success' => true,
				'message' => $message,
			),
			$data
		);
	}
}
