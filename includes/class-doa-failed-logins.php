<?php
/**
 * Failed login attempt logging.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Failed_Logins
 */
class DOA_Failed_Logins {

	/**
	 * Log a failed login attempt.
	 *
	 * @param string $email  Email attempted.
	 * @param string $action Action context.
	 */
	public static function log( $email, $action = 'login' ) {
		global $wpdb;

		$wpdb->insert(
			doa_table( 'failed_logins' ),
			array(
				'email'      => sanitize_email( $email ),
				'ip_address' => self::get_client_ip(),
				'user_agent' => self::get_user_agent(),
				'action'     => sanitize_key( $action ),
				'created_at' => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%s', '%s', '%s' )
		);
	}

	/**
	 * Get visitor IP.
	 *
	 * @return string
	 */
	private static function get_client_ip() {
		$ip = '';

		if ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
			$ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
		}

		return substr( $ip, 0, 45 );
	}

	/**
	 * Get user agent string.
	 *
	 * @return string
	 */
	private static function get_user_agent() {
		if ( empty( $_SERVER['HTTP_USER_AGENT'] ) ) {
			return '';
		}

		return substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 255 );
	}
}
