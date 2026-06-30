<?php
/**
 * Email send logging.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Email_Logger
 */
class DOA_Email_Logger {

	/**
	 * Log an email attempt.
	 *
	 * @param array<string, mixed> $data Log data.
	 * @return int|false
	 */
	public static function log( $data ) {
		global $wpdb;

		$now = current_time( 'mysql' );

		$inserted = $wpdb->insert(
			doa_table( 'email_logs' ),
			array(
				'to_email'      => sanitize_email( $data['to_email'] ?? '' ),
				'subject'       => sanitize_text_field( $data['subject'] ?? '' ),
				'template_key'  => sanitize_key( $data['template_key'] ?? '' ),
				'status'        => sanitize_key( $data['status'] ?? 'sent' ),
				'error_message' => sanitize_textarea_field( $data['error_message'] ?? '' ),
				'member_id'     => absint( $data['member_id'] ?? 0 ),
				'sent_at'       => 'sent' === ( $data['status'] ?? '' ) ? $now : null,
				'created_at'    => $now,
			),
			array( '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s' )
		);

		if ( false === $inserted ) {
			return false;
		}

		return (int) $wpdb->insert_id;
	}

	/**
	 * Recent logs for admin review.
	 *
	 * @param int $limit Limit.
	 * @return object[]
	 */
	public static function get_recent( $limit = 20 ) {
		global $wpdb;

		$table = doa_table( 'email_logs' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM `{$table}` ORDER BY created_at DESC LIMIT %d",
				absint( $limit )
			)
		);

		return is_array( $rows ) ? $rows : array();
	}
}
