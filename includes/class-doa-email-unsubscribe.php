<?php
/**
 * Email unsubscribe handling (GDPR).
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Email_Unsubscribe
 */
class DOA_Email_Unsubscribe {

	/**
	 * Register public unsubscribe endpoint.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_handle_request' ) );
	}

	/**
	 * Whether a member has unsubscribed from marketing emails.
	 *
	 * @param int $member_id Member ID.
	 * @return bool
	 */
	public static function is_unsubscribed( $member_id ) {
		global $wpdb;

		$table = doa_table( 'email_unsubscribes' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		$found = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM `{$table}` WHERE member_id = %d LIMIT 1",
				absint( $member_id )
			)
		);

		return ! empty( $found );
	}

	/**
	 * Record an unsubscribe for a member.
	 *
	 * @param int    $member_id Member ID.
	 * @param string $email     Member email.
	 * @return bool
	 */
	public static function unsubscribe( $member_id, $email ) {
		global $wpdb;

		if ( self::is_unsubscribed( $member_id ) ) {
			return true;
		}

		$inserted = $wpdb->insert(
			doa_table( 'email_unsubscribes' ),
			array(
				'member_id'       => absint( $member_id ),
				'email'           => sanitize_email( $email ),
				'token'           => self::generate_token( $member_id, $email ),
				'unsubscribed_at' => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%s', '%s' )
		);

		return false !== $inserted;
	}

	/**
	 * Build an unsubscribe URL for a member.
	 *
	 * @param int $member_id Member ID.
	 * @return string
	 */
	public static function get_link( $member_id ) {
		$member = DOA_Members::get_by_id( $member_id );

		if ( ! $member || empty( $member->email ) ) {
			return home_url( '/' );
		}

		$token = self::generate_token( $member_id, $member->email );

		return add_query_arg(
			array(
				'doa_unsubscribe' => 1,
				'member_id'       => absint( $member_id ),
				'token'           => rawurlencode( $token ),
			),
			home_url( '/' )
		);
	}

	/**
	 * Generate a signed unsubscribe token.
	 *
	 * @param int    $member_id Member ID.
	 * @param string $email     Email address.
	 * @return string
	 */
	public static function generate_token( $member_id, $email ) {
		return wp_hash( absint( $member_id ) . '|' . sanitize_email( $email ) . '|doa_unsubscribe' );
	}

	/**
	 * Verify unsubscribe token.
	 *
	 * @param int    $member_id Member ID.
	 * @param string $email     Email address.
	 * @param string $token     Provided token.
	 * @return bool
	 */
	public static function verify_token( $member_id, $email, $token ) {
		if ( '' === $token ) {
			return false;
		}

		return hash_equals( self::generate_token( $member_id, $email ), sanitize_text_field( $token ) );
	}

	/**
	 * Handle front-end unsubscribe requests.
	 */
	public static function maybe_handle_request() {
		if ( empty( $_GET['doa_unsubscribe'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$member_id = isset( $_GET['member_id'] ) ? absint( $_GET['member_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$token     = isset( $_GET['token'] ) ? sanitize_text_field( wp_unslash( $_GET['token'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( $member_id < 1 ) {
			wp_die( esc_html__( 'Invalid unsubscribe request.', 'dr-organics-academy' ), '', array( 'response' => 400 ) );
		}

		$member = DOA_Members::get_by_id( $member_id );

		if ( ! $member || ! self::verify_token( $member_id, $member->email, $token ) ) {
			wp_die( esc_html__( 'Invalid or expired unsubscribe link.', 'dr-organics-academy' ), '', array( 'response' => 403 ) );
		}

		self::unsubscribe( $member_id, $member->email );

		wp_die(
			esc_html__( 'You have been unsubscribed from marketing emails. You will still receive essential account and billing messages.', 'dr-organics-academy' ),
			esc_html__( 'Unsubscribed', 'dr-organics-academy' ),
			array( 'response' => 200 )
		);
	}
}
