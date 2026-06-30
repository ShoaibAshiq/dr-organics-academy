<?php
/**
 * Video likes storage and lookups.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Video_Likes
 */
class DOA_Video_Likes {

	/**
	 * Count likes for a video.
	 *
	 * @param int $video_id Video ID.
	 * @return int
	 */
	public static function count( $video_id ) {
		global $wpdb;

		$video_id = absint( $video_id );

		if ( $video_id < 1 ) {
			return 0;
		}

		$table = doa_table( 'video_likes' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM `{$table}` WHERE video_id = %d",
				$video_id
			)
		);
	}

	/**
	 * Whether a member liked a video.
	 *
	 * @param int $video_id  Video ID.
	 * @param int $member_id Member ID.
	 * @return bool
	 */
	public static function member_has_liked( $video_id, $member_id ) {
		global $wpdb;

		$video_id  = absint( $video_id );
		$member_id = absint( $member_id );

		if ( $video_id < 1 || $member_id < 1 ) {
			return false;
		}

		$table = doa_table( 'video_likes' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		$found = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM `{$table}` WHERE video_id = %d AND member_id = %d LIMIT 1",
				$video_id,
				$member_id
			)
		);

		return ! empty( $found );
	}

	/**
	 * Toggle a member like on a video.
	 *
	 * @param int $video_id  Video ID.
	 * @param int $member_id Member ID.
	 * @return array{liked:bool,likes_count:int}|WP_Error
	 */
	public static function toggle( $video_id, $member_id ) {
		global $wpdb;

		$video_id  = absint( $video_id );
		$member_id = absint( $member_id );

		if ( $video_id < 1 || $member_id < 1 ) {
			return new WP_Error( 'doa_invalid_like', __( 'Invalid video like request.', 'dr-organics-academy' ) );
		}

		$table = doa_table( 'video_likes' );

		if ( self::member_has_liked( $video_id, $member_id ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->delete(
				$table,
				array(
					'video_id'  => $video_id,
					'member_id' => $member_id,
				),
				array( '%d', '%d' )
			);

			return array(
				'liked'       => false,
				'likes_count' => self::count( $video_id ),
			);
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->insert(
			$table,
			array(
				'video_id'   => $video_id,
				'member_id'  => $member_id,
				'created_at' => current_time( 'mysql' ),
			),
			array( '%d', '%d', '%s' )
		);

		return array(
			'liked'       => true,
			'likes_count' => self::count( $video_id ),
		);
	}
}
