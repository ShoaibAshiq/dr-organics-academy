<?php
/**
 * Comment rate limiting.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Comment_Limiter
 */
class DOA_Comment_Limiter {

	const MAX_COMMENTS = 5;
	const WINDOW_SECONDS = HOUR_IN_SECONDS;

	/**
	 * Whether the member has exceeded the hourly comment limit.
	 *
	 * @param int $member_id Member ID.
	 * @return bool
	 */
	public static function is_limited( $member_id ) {
		return self::count_recent( $member_id ) >= self::MAX_COMMENTS;
	}

	/**
	 * Count comments posted by a member in the last hour.
	 *
	 * @param int $member_id Member ID.
	 * @return int
	 */
	public static function count_recent( $member_id ) {
		global $wpdb;

		$table = doa_table( 'comments' );
		$since = gmdate( 'Y-m-d H:i:s', time() - self::WINDOW_SECONDS );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM `{$table}` WHERE member_id = %d AND created_at >= %s",
				absint( $member_id ),
				$since
			)
		);
	}

	/**
	 * Remaining comments allowed in the current window.
	 *
	 * @param int $member_id Member ID.
	 * @return int
	 */
	public static function remaining( $member_id ) {
		return max( 0, self::MAX_COMMENTS - self::count_recent( $member_id ) );
	}
}
