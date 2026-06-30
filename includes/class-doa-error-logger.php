<?php
/**
 * Error logging and admin alerts.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Error_Logger
 */
class DOA_Error_Logger {

	/**
	 * Log an error to the WordPress debug log.
	 *
	 * @param string               $context Context label.
	 * @param string|WP_Error      $message Error message.
	 * @param array<string, mixed> $data    Extra data.
	 * @param bool                 $critical Whether to alert admin.
	 */
	public static function log( $context, $message, $data = array(), $critical = false ) {
		if ( $message instanceof WP_Error ) {
			$message = $message->get_error_message();
		}

		$message = sanitize_text_field( $message );
		$context = sanitize_key( $context );

		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			$line = sprintf( '[DOA:%s] %s', $context, $message );

			if ( ! empty( $data ) ) {
				$line .= ' ' . wp_json_encode( $data );
			}

			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- intentional plugin logging.
			error_log( $line );
		}

		if ( $critical ) {
			self::maybe_alert_admin( $context, $message );
		}
	}

	/**
	 * Wrap API calls with try/catch style handling.
	 *
	 * @param string   $context  Context label.
	 * @param callable $callback Callback returning value or WP_Error.
	 * @param string   $public   User-facing fallback message.
	 * @return mixed
	 */
	public static function api_call( $context, $callback, $public = '' ) {
		try {
			$result = call_user_func( $callback );

			if ( is_wp_error( $result ) ) {
				self::log( $context, $result, array(), true );

				$detail = trim( (string) $result->get_error_message() );

				if ( '' !== $detail ) {
					return new WP_Error( $result->get_error_code(), $detail );
				}

				if ( '' !== $public ) {
					return new WP_Error( $result->get_error_code(), $public );
				}
			}

			return $result;
		} catch ( Exception $e ) {
			self::log( $context, $e->getMessage(), array(), true );

			return new WP_Error(
				'doa_exception',
				$public ? $public : __( 'Something went wrong. Please try again later.', 'dr-organics-academy' )
			);
		}
	}

	/**
	 * Send a throttled critical alert to the admin email.
	 *
	 * @param string $context Context.
	 * @param string $message Message.
	 */
	private static function maybe_alert_admin( $context, $message ) {
		$key = 'doa_critical_alert_' . md5( $context . $message );

		if ( get_transient( $key ) ) {
			return;
		}

		set_transient( $key, 1, HOUR_IN_SECONDS );

		$subject = sprintf(
			/* translators: %s: site name */
			__( '[%s] Dr Organics Academy critical error', 'dr-organics-academy' ),
			get_bloginfo( 'name' )
		);

		$body = sprintf(
			"Context: %s\nMessage: %s\nTime: %s\nSite: %s",
			$context,
			$message,
			gmdate( 'Y-m-d H:i:s' ),
			home_url( '/' )
		);

		wp_mail( DOA_Email::get_admin_recipient(), $subject, $body );
	}
}
