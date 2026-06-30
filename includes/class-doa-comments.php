<?php
/**
 * Comment queries and CRUD.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Comments
 */
class DOA_Comments {

	const MAX_LENGTH = 500;
	const PER_PAGE   = 10;

	/**
	 * Allowed comment statuses.
	 *
	 * @return string[]
	 */
	public static function get_statuses() {
		return array( 'pending', 'approved', 'rejected' );
	}

	/**
	 * Get comment by ID.
	 *
	 * @param int $comment_id Comment ID.
	 * @return object|null
	 */
	public static function get_by_id( $comment_id ) {
		global $wpdb;

		$table = doa_table( 'comments' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		return $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM `{$table}` WHERE id = %d LIMIT 1",
				absint( $comment_id )
			)
		);
	}

	/**
	 * Insert a comment.
	 *
	 * @param array<string, mixed> $data Comment data.
	 * @return int|false
	 */
	public static function insert( $data ) {
		global $wpdb;

		$inserted = $wpdb->insert(
			doa_table( 'comments' ),
			array(
				'video_id'   => absint( $data['video_id'] ?? 0 ),
				'member_id'  => absint( $data['member_id'] ?? 0 ),
				'parent_id'  => absint( $data['parent_id'] ?? 0 ),
				'comment'    => sanitize_textarea_field( $data['comment'] ?? '' ),
				'status'     => sanitize_key( $data['status'] ?? 'pending' ),
				'created_at' => current_time( 'mysql' ),
			),
			array( '%d', '%d', '%d', '%s', '%s', '%s' )
		);

		return $inserted ? (int) $wpdb->insert_id : false;
	}

	/**
	 * Update comment status.
	 *
	 * @param int    $comment_id Comment ID.
	 * @param string $status     New status.
	 * @return bool
	 */
	public static function update_status( $comment_id, $status ) {
		global $wpdb;

		$status = sanitize_key( $status );

		if ( ! in_array( $status, self::get_statuses(), true ) ) {
			return false;
		}

		return false !== $wpdb->update(
			doa_table( 'comments' ),
			array( 'status' => $status ),
			array( 'id' => absint( $comment_id ) ),
			array( '%s' ),
			array( '%d' )
		);
	}

	/**
	 * Delete a comment and its direct replies.
	 *
	 * @param int $comment_id Comment ID.
	 * @return bool
	 */
	public static function delete( $comment_id ) {
		global $wpdb;

		$comment_id = absint( $comment_id );
		$table      = doa_table( 'comments' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM `{$table}` WHERE id = %d OR parent_id = %d",
				$comment_id,
				$comment_id
			)
		);

		return true;
	}

	/**
	 * Delete a single comment row only.
	 *
	 * @param int $comment_id Comment ID.
	 * @return bool
	 */
	public static function delete_single( $comment_id ) {
		global $wpdb;

		return false !== $wpdb->delete(
			doa_table( 'comments' ),
			array( 'id' => absint( $comment_id ) ),
			array( '%d' )
		);
	}

	/**
	 * Count pending comments.
	 *
	 * @return int
	 */
	public static function count_pending() {
		return self::count_by_status( 'pending' );
	}

	/**
	 * Count comments by status.
	 *
	 * @param string $status Comment status.
	 * @return int
	 */
	public static function count_by_status( $status ) {
		global $wpdb;

		$table = doa_table( 'comments' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM `{$table}` WHERE status = %s",
				sanitize_key( $status )
			)
		);
	}

	/**
	 * Query approved top-level comments for a video with pagination.
	 *
	 * @param int $video_id Video ID.
	 * @param int $page     Page number.
	 * @return array{comments: object[], total: int, pages: int}
	 */
	public static function get_approved_for_video( $video_id, $page = 1 ) {
		global $wpdb;

		$table    = doa_table( 'comments' );
		$per_page = self::PER_PAGE;
		$page     = max( 1, absint( $page ) );
		$offset   = ( $page - 1 ) * $per_page;

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		$total = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM `{$table}` WHERE video_id = %d AND parent_id = 0 AND status = %s",
				absint( $video_id ),
				'approved'
			)
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		$comments = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM `{$table}` WHERE video_id = %d AND parent_id = 0 AND status = %s ORDER BY created_at DESC LIMIT %d OFFSET %d",
				absint( $video_id ),
				'approved',
				$per_page,
				$offset
			)
		);

		return array(
			'comments' => is_array( $comments ) ? $comments : array(),
			'total'    => $total,
			'pages'    => (int) ceil( $total / $per_page ),
		);
	}

	/**
	 * Get approved replies for a parent comment.
	 *
	 * @param int $parent_id Parent comment ID.
	 * @return object[]
	 */
	public static function get_approved_replies( $parent_id ) {
		global $wpdb;

		$table = doa_table( 'comments' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM `{$table}` WHERE parent_id = %d AND status = %s ORDER BY created_at ASC",
				absint( $parent_id ),
				'approved'
			)
		);

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Admin comment query with filters.
	 *
	 * @param array<string, mixed> $args Query args.
	 * @return array{comments: object[], total: int, pages: int}
	 */
	public static function query_admin( $args = array() ) {
		global $wpdb;

		$defaults = array(
			'status'    => '',
			'video_id'  => 0,
			'member_id' => 0,
			'search'    => '',
			'page'      => 1,
			'per_page'  => 50,
		);

		$args   = wp_parse_args( $args, $defaults );
		$table  = doa_table( 'comments' );
		$where  = array( '1=1' );
		$params = array();

		if ( '' !== $args['status'] && 'all' !== $args['status'] ) {
			$where[]  = 'c.status = %s';
			$params[] = sanitize_key( $args['status'] );
		}

		if ( ! empty( $args['video_id'] ) ) {
			$where[]  = 'c.video_id = %d';
			$params[] = absint( $args['video_id'] );
		}

		if ( ! empty( $args['member_id'] ) ) {
			$where[]  = 'c.member_id = %d';
			$params[] = absint( $args['member_id'] );
		}

		if ( '' !== $args['search'] ) {
			$like     = '%' . $wpdb->esc_like( sanitize_text_field( $args['search'] ) ) . '%';
			$where[]  = '(c.comment LIKE %s OR m.full_name LIKE %s OR m.email LIKE %s OR v.title LIKE %s)';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}

		$where_sql = implode( ' AND ', $where );
		$per_page  = max( 1, absint( $args['per_page'] ) );
		$page      = max( 1, absint( $args['page'] ) );
		$offset    = ( $page - 1 ) * $per_page;

		$members_table = doa_table( 'members' );
		$videos_table  = doa_table( 'videos' );

		$from = "`{$table}` c
			LEFT JOIN `{$members_table}` m ON m.id = c.member_id
			LEFT JOIN `{$videos_table}` v ON v.id = c.video_id";

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- table names are plugin-controlled.
		$total = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$from} WHERE {$where_sql}",
				$params
			)
		);

		$list_params   = $params;
		$list_params[] = $per_page;
		$list_params[] = $offset;

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- table names are plugin-controlled.
		$comments = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT c.*, m.full_name AS member_name, m.email AS member_email, m.avatar AS member_avatar, v.title AS video_title
				FROM {$from}
				WHERE {$where_sql}
				ORDER BY c.created_at DESC
				LIMIT %d OFFSET %d",
				$list_params
			)
		);

		return array(
			'comments' => is_array( $comments ) ? $comments : array(),
			'total'    => $total,
			'pages'    => (int) ceil( $total / $per_page ),
		);
	}

	/**
	 * Validate comment text.
	 *
	 * @param string $comment Comment text.
	 * @return true|WP_Error
	 */
	public static function validate_text( $comment ) {
		$comment = trim( (string) $comment );

		if ( '' === $comment ) {
			return new WP_Error( 'doa_comment_empty', __( 'Comment cannot be empty.', 'dr-organics-academy' ) );
		}

		if ( mb_strlen( $comment ) > self::MAX_LENGTH ) {
			return new WP_Error(
				'doa_comment_too_long',
				sprintf(
					/* translators: %d: max characters */
					__( 'Comment must be %d characters or fewer.', 'dr-organics-academy' ),
					self::MAX_LENGTH
				)
			);
		}

		return true;
	}

	/**
	 * Whether a member may reply to a parent comment.
	 *
	 * @param object $parent Parent comment row.
	 * @param int    $video_id Expected video ID.
	 * @return true|WP_Error
	 */
	public static function validate_parent_for_reply( $parent, $video_id ) {
		if ( ! $parent ) {
			return new WP_Error( 'doa_parent_missing', __( 'The comment you are replying to was not found.', 'dr-organics-academy' ) );
		}

		if ( (int) $parent->video_id !== absint( $video_id ) ) {
			return new WP_Error( 'doa_parent_video_mismatch', __( 'Invalid reply target.', 'dr-organics-academy' ) );
		}

		if ( (int) $parent->parent_id > 0 ) {
			return new WP_Error( 'doa_reply_depth', __( 'Replies are limited to one level deep.', 'dr-organics-academy' ) );
		}

		return true;
	}

	/**
	 * Format a comment for member API output.
	 *
	 * @param object $comment       Comment row.
	 * @param int    $current_member Current member ID.
	 * @param bool   $include_replies Whether to load replies.
	 * @return array<string, mixed>
	 */
	public static function format_for_api( $comment, $current_member = 0, $include_replies = true ) {
		$member = DOA_Members::get_by_id( (int) $comment->member_id );

		$formatted = array(
			'id'         => (int) $comment->id,
			'parent_id'  => (int) $comment->parent_id,
			'comment'    => $comment->comment,
			'status'     => $comment->status,
			'time_ago'   => doa_human_time_diff( $comment->created_at ),
			'created_at' => $comment->created_at,
			'member'     => self::format_member( $member ),
			'can_delete' => (int) $comment->member_id === absint( $current_member ),
		);

		if ( $include_replies && 0 === (int) $comment->parent_id ) {
			$formatted['replies'] = array();

			foreach ( self::get_approved_replies( (int) $comment->id ) as $reply ) {
				$formatted['replies'][] = self::format_for_api( $reply, $current_member, false );
			}
		}

		return $formatted;
	}

	/**
	 * Format a comment for admin API output.
	 *
	 * @param object $comment Comment row with joined fields.
	 * @return array<string, mixed>
	 */
	public static function format_admin_for_api( $comment ) {
		$member = (object) array(
			'id'        => (int) $comment->member_id,
			'full_name' => $comment->member_name ?? '',
			'email'     => $comment->member_email ?? '',
			'avatar'    => $comment->member_avatar ?? '',
		);

		return array(
			'id'          => (int) $comment->id,
			'parent_id'   => (int) $comment->parent_id,
			'video_id'    => (int) $comment->video_id,
			'video_title' => $comment->video_title ?? '',
			'member_id'   => (int) $comment->member_id,
			'comment'     => $comment->comment,
			'status'      => $comment->status,
			'time_ago'    => doa_human_time_diff( $comment->created_at ),
			'created_at'  => $comment->created_at,
			'member'      => self::format_member( $member ),
			'is_reply'    => (int) $comment->parent_id > 0,
		);
	}

	/**
	 * Format member data for comment output.
	 *
	 * @param object|null $member Member row.
	 * @return array<string, string>
	 */
	private static function format_member( $member ) {
		if ( ! $member ) {
			return array(
				'name'     => __( 'Member', 'dr-organics-academy' ),
				'avatar'   => '',
				'initials' => 'DO',
			);
		}

		return array(
			'name'     => $member->full_name ? $member->full_name : $member->email,
			'avatar'   => $member->avatar ? $member->avatar : '',
			'initials' => doa_get_initials( $member->full_name ? $member->full_name : $member->email ),
		);
	}
}
