<?php
/**
 * Password reset token storage.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Password_Resets
 */
class DOA_Password_Resets {

	const EXPIRY_SECONDS = 3600;

	/**
	 * Create a reset token for an academy account.
	 *
	 * @param array<string, mixed>|object $account Member row or account array.
	 * @return string|false Plain token for the email link.
	 */
	public static function create_token( $account ) {
		global $wpdb;

		if ( is_object( $account ) ) {
			$account = array(
				'member_id' => (int) ( $account->id ?? 0 ),
				'email'     => sanitize_email( $account->email ?? '' ),
			);
		}

		if ( ! is_array( $account ) ) {
			return false;
		}

		$member_id = absint( $account['member_id'] ?? 0 );
		$email     = sanitize_email( $account['email'] ?? '' );

		if ( '' === $email || ! is_email( $email ) ) {
			return false;
		}

		if ( $member_id > 0 ) {
			self::invalidate_existing( $member_id );
		} else {
			self::invalidate_existing_for_email( $email );
		}

		$plain_token = wp_generate_password( 48, false, false );
		$token_hash  = wp_hash_password( $plain_token );
		$now         = current_time( 'mysql' );
		$expires_at  = gmdate( 'Y-m-d H:i:s', time() + self::EXPIRY_SECONDS );

		$inserted = $wpdb->insert(
			doa_table( 'password_resets' ),
			array(
				'member_id'  => $member_id,
				'email'      => $email,
				'token_hash' => $token_hash,
				'expires_at' => $expires_at,
				'used'       => 0,
				'created_at' => $now,
			),
			array( '%d', '%s', '%s', '%s', '%d', '%s' )
		);

		if ( false === $inserted ) {
			return false;
		}

		return $plain_token;
	}

	/**
	 * Invalidate unused tokens for a member.
	 *
	 * @param int $member_id Member ID.
	 */
	public static function invalidate_existing( $member_id ) {
		global $wpdb;

		$wpdb->update(
			doa_table( 'password_resets' ),
			array( 'used' => 1 ),
			array(
				'member_id' => absint( $member_id ),
				'used'      => 0,
			),
			array( '%d' ),
			array( '%d', '%d' )
		);
	}

	/**
	 * Invalidate unused tokens for an email address.
	 *
	 * @param string $email Email address.
	 */
	public static function invalidate_existing_for_email( $email ) {
		global $wpdb;

		$email = sanitize_email( $email );

		if ( '' === $email ) {
			return;
		}

		$wpdb->update(
			doa_table( 'password_resets' ),
			array( 'used' => 1 ),
			array(
				'email' => $email,
				'used'  => 0,
			),
			array( '%d' ),
			array( '%s', '%d' )
		);
	}

	/**
	 * Validate a plain token and return the reset row.
	 *
	 * @param string $plain_token Token from the reset URL.
	 * @return object|null
	 */
	public static function validate_token( $plain_token ) {
		global $wpdb;

		$plain_token = sanitize_text_field( $plain_token );

		if ( '' === $plain_token ) {
			return null;
		}

		$table = doa_table( 'password_resets' );
		$now   = current_time( 'mysql' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM `{$table}` WHERE used = 0 AND expires_at > %s ORDER BY id DESC LIMIT 20",
				$now
			)
		);

		if ( empty( $rows ) ) {
			return null;
		}

		foreach ( $rows as $row ) {
			if ( wp_check_password( $plain_token, $row->token_hash ) ) {
				return $row;
			}
		}

		return null;
	}

	/**
	 * Mark a reset token as used.
	 *
	 * @param int $reset_id Reset row ID.
	 */
	public static function mark_used( $reset_id ) {
		global $wpdb;

		$wpdb->update(
			doa_table( 'password_resets' ),
			array( 'used' => 1 ),
			array( 'id' => absint( $reset_id ) ),
			array( '%d' ),
			array( '%d' )
		);
	}
}
