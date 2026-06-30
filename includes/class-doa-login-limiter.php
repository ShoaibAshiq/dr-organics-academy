<?php
/**
 * Login and auth rate limiting via transients.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Login_Limiter
 */
class DOA_Login_Limiter {

	const MAX_ATTEMPTS    = 5;
	const LOCKOUT_SECONDS = 1800;

	/**
	 * Build a transient key for an email + IP pair.
	 *
	 * @param string $email  Email address.
	 * @param string $action Action key.
	 * @return string
	 */
	private static function get_key( $email, $action = 'login' ) {
		$email = strtolower( sanitize_email( $email ) );
		$ip    = self::get_client_ip();

		return 'doa_rate_' . sanitize_key( $action ) . '_' . md5( $email . '|' . $ip );
	}

	/**
	 * Get the visitor IP address.
	 *
	 * @return string
	 */
	private static function get_client_ip() {
		$ip = '';

		if ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
			$ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
		}

		return $ip;
	}

	/**
	 * Whether login is temporarily blocked for this email.
	 *
	 * @param string $email Email address.
	 * @return bool
	 */
	public static function is_blocked( $email ) {
		return self::is_action_blocked( $email, 'login' );
	}

	/**
	 * Whether an action is blocked for an email/IP pair.
	 *
	 * @param string $email  Email address.
	 * @param string $action Action key.
	 * @return bool
	 */
	public static function is_action_blocked( $email, $action = 'login' ) {
		$state = get_transient( self::get_key( $email, $action ) );

		if ( ! is_array( $state ) ) {
			return false;
		}

		return isset( $state['attempts'] ) && (int) $state['attempts'] >= self::MAX_ATTEMPTS;
	}

	/**
	 * Record a failed login attempt.
	 *
	 * @param string $email Email address.
	 */
	public static function record_failure( $email ) {
		self::record_action_failure( $email, 'login' );
		DOA_Failed_Logins::log( $email, 'login' );
	}

	/**
	 * Record a failed auth action.
	 *
	 * @param string $email  Email address.
	 * @param string $action Action key.
	 */
	public static function record_action_failure( $email, $action ) {
		$key   = self::get_key( $email, $action );
		$state = get_transient( $key );

		if ( ! is_array( $state ) ) {
			$state = array( 'attempts' => 0 );
		}

		$state['attempts'] = (int) $state['attempts'] + 1;

		set_transient( $key, $state, self::LOCKOUT_SECONDS );
	}

	/**
	 * Clear failed attempts after successful login.
	 *
	 * @param string $email Email address.
	 */
	public static function clear( $email ) {
		self::clear_action( $email, 'login' );
	}

	/**
	 * Clear rate limit state for an action.
	 *
	 * @param string $email  Email address.
	 * @param string $action Action key.
	 */
	public static function clear_action( $email, $action ) {
		delete_transient( self::get_key( $email, $action ) );
	}

	/**
	 * Remaining attempts before lockout.
	 *
	 * @param string $email Email address.
	 * @return int
	 */
	public static function remaining_attempts( $email ) {
		return self::remaining_action_attempts( $email, 'login' );
	}

	/**
	 * Remaining attempts for an action.
	 *
	 * @param string $email  Email address.
	 * @param string $action Action key.
	 * @return int
	 */
	public static function remaining_action_attempts( $email, $action ) {
		$state = get_transient( self::get_key( $email, $action ) );

		if ( ! is_array( $state ) || empty( $state['attempts'] ) ) {
			return self::MAX_ATTEMPTS;
		}

		return max( 0, self::MAX_ATTEMPTS - (int) $state['attempts'] );
	}

	/**
	 * Whether an IP is blocked for an action.
	 *
	 * @param string $action Action key.
	 * @return bool
	 */
	public static function is_ip_action_blocked( $action ) {
		$state = get_transient( self::get_ip_key( $action ) );

		if ( ! is_array( $state ) ) {
			return false;
		}

		return isset( $state['attempts'] ) && (int) $state['attempts'] >= self::MAX_ATTEMPTS;
	}

	/**
	 * Record a failed attempt for an IP/action pair.
	 *
	 * @param string $action Action key.
	 */
	public static function record_ip_action_failure( $action ) {
		$key   = self::get_ip_key( $action );
		$state = get_transient( $key );

		if ( ! is_array( $state ) ) {
			$state = array( 'attempts' => 0 );
		}

		$state['attempts'] = (int) $state['attempts'] + 1;
		set_transient( $key, $state, self::LOCKOUT_SECONDS );
	}

	/**
	 * Build IP-only transient key.
	 *
	 * @param string $action Action key.
	 * @return string
	 */
	private static function get_ip_key( $action ) {
		return 'doa_rate_ip_' . sanitize_key( $action ) . '_' . md5( self::get_client_ip() );
	}

	/**
	 * Lockout message for blocked users.
	 *
	 * @return string
	 */
	public static function get_lockout_message() {
		return __( 'Too many failed attempts. Please try again in 30 minutes.', 'dr-organics-academy' );
	}
}
