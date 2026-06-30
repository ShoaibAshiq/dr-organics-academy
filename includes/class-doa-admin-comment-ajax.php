<?php
/**
 * Admin comment moderation AJAX handlers.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Admin_Comment_Ajax
 */
class DOA_Admin_Comment_Ajax {

	/**
	 * Register AJAX actions.
	 */
	public static function init() {
		$actions = array(
			'doa_admin_get_comments'         => 'get_comments',
			'doa_admin_approve_comment'      => 'approve_comment',
			'doa_admin_reject_comment'       => 'reject_comment',
			'doa_admin_delete_comment'       => 'delete_comment',
			'doa_admin_bulk_comments'        => 'bulk_action',
			'doa_admin_pending_comment_count' => 'pending_count',
			'doa_admin_comment_filters'      => 'get_filters',
		);

		foreach ( $actions as $action => $method ) {
			add_action( 'wp_ajax_' . $action, array( __CLASS__, $method ) );
		}
	}

	/**
	 * Fetch comments for moderation.
	 */
	public static function get_comments() {
		self::verify_admin_request( 'doa_admin_get_comments' );

		$status    = isset( $_POST['status'] ) ? sanitize_text_field( wp_unslash( $_POST['status'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$video_id  = isset( $_POST['video_id'] ) ? absint( $_POST['video_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$member_id = isset( $_POST['member_id'] ) ? absint( $_POST['member_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$search    = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$page      = isset( $_POST['page'] ) ? absint( $_POST['page'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		$result = DOA_Comments::query_admin(
			array(
				'status'    => $status,
				'video_id'  => $video_id,
				'member_id' => $member_id,
				'search'    => $search,
				'page'      => $page,
			)
		);

		$comments = array();

		foreach ( $result['comments'] as $comment ) {
			$comments[] = DOA_Comments::format_admin_for_api( $comment );
		}

		wp_send_json_success(
			array(
				'comments'       => $comments,
				'pending_count'  => DOA_Comments::count_pending(),
				'pagination'     => array(
					'page'  => $page,
					'total' => $result['total'],
					'pages' => $result['pages'],
				),
			)
		);
	}

	/**
	 * Approve a comment and notify the member.
	 */
	public static function approve_comment() {
		self::verify_admin_request( 'doa_admin_approve_comment' );

		$comment = self::get_comment_or_fail();

		if ( 'approved' === $comment->status ) {
			wp_send_json_success(
				array(
					'message' => __( 'Comment is already approved.', 'dr-organics-academy' ),
					'comment' => DOA_Comments::format_admin_for_api( $comment ),
				)
			);
		}

		DOA_Comments::update_status( (int) $comment->id, 'approved' );

		$member = DOA_Members::get_by_id( (int) $comment->member_id );
		$video  = DOA_Videos::get_by_id( (int) $comment->video_id );

		if ( $member && $video ) {
			DOA_Email::notify_member_comment_approved( $comment, $member, $video );
			DOA_Notifications::notify_comment_approved( (int) $member->id );
		}

		$updated = DOA_Comments::get_by_id( (int) $comment->id );

		wp_send_json_success(
			array(
				'message'       => __( 'Comment approved.', 'dr-organics-academy' ),
				'pending_count' => DOA_Comments::count_pending(),
				'comment'       => self::format_admin_row( $updated ),
			)
		);
	}

	/**
	 * Reject a comment.
	 */
	public static function reject_comment() {
		self::verify_admin_request( 'doa_admin_reject_comment' );

		$comment = self::get_comment_or_fail();

		DOA_Comments::update_status( (int) $comment->id, 'rejected' );

		$member = DOA_Members::get_by_id( (int) $comment->member_id );
		$video  = DOA_Videos::get_by_id( (int) $comment->video_id );

		if ( $member && $video ) {
			DOA_Notifications::notify_comment_rejected( (int) $member->id, $video->title );
		}

		DOA_Admin_Stats::flush_cache();
		$updated = DOA_Comments::get_by_id( (int) $comment->id );

		wp_send_json_success(
			array(
				'message'       => __( 'Comment rejected.', 'dr-organics-academy' ),
				'pending_count' => DOA_Comments::count_pending(),
				'comment'       => self::format_admin_row( $updated ),
			)
		);
	}

	/**
	 * Permanently delete a comment.
	 */
	public static function delete_comment() {
		self::verify_admin_request( 'doa_admin_delete_comment' );

		$comment_id = isset( $_POST['comment_id'] ) ? absint( $_POST['comment_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( $comment_id < 1 ) {
			wp_send_json_error(
				array(
					'message' => __( 'Comment not found.', 'dr-organics-academy' ),
				),
				404
			);
		}

		DOA_Comments::delete( $comment_id );

		wp_send_json_success(
			array(
				'message'       => __( 'Comment deleted.', 'dr-organics-academy' ),
				'pending_count' => DOA_Comments::count_pending(),
			)
		);
	}

	/**
	 * Bulk approve, reject, or delete comments.
	 */
	public static function bulk_action() {
		self::verify_admin_request( 'doa_admin_bulk_comments' );

		$action = isset( $_POST['bulk_action'] ) ? sanitize_key( wp_unslash( $_POST['bulk_action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$ids    = isset( $_POST['comment_ids'] ) ? wp_unslash( $_POST['comment_ids'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( ! is_array( $ids ) ) {
			$ids = array();
		}

		$ids = array_filter( array_map( 'absint', $ids ) );

		if ( empty( $ids ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Select at least one comment.', 'dr-organics-academy' ),
				),
				400
			);
		}

		if ( ! in_array( $action, array( 'approve', 'reject', 'delete' ), true ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Invalid bulk action.', 'dr-organics-academy' ),
				),
				400
			);
		}

		$processed = 0;

		foreach ( $ids as $comment_id ) {
			$comment = DOA_Comments::get_by_id( $comment_id );

			if ( ! $comment ) {
				continue;
			}

			if ( 'approve' === $action ) {
				if ( 'approved' !== $comment->status ) {
					DOA_Comments::update_status( $comment_id, 'approved' );
					$member = DOA_Members::get_by_id( (int) $comment->member_id );
					$video  = DOA_Videos::get_by_id( (int) $comment->video_id );
					if ( $member && $video ) {
						DOA_Email::notify_member_comment_approved( $comment, $member, $video );
						DOA_Notifications::notify_comment_approved( (int) $member->id );
					}
				}
			} elseif ( 'reject' === $action ) {
				DOA_Comments::update_status( $comment_id, 'rejected' );
				$member = DOA_Members::get_by_id( (int) $comment->member_id );
				$video  = DOA_Videos::get_by_id( (int) $comment->video_id );
				if ( $member && $video ) {
					DOA_Notifications::notify_comment_rejected( (int) $member->id, $video->title );
				}
			} else {
				DOA_Comments::delete( $comment_id );
			}

			$processed++;
		}

		wp_send_json_success(
			array(
				'message'       => sprintf(
					/* translators: %d: number of comments */
					_n( '%d comment processed.', '%d comments processed.', $processed, 'dr-organics-academy' ),
					$processed
				),
				'pending_count' => DOA_Comments::count_pending(),
				'processed'     => $processed,
			)
		);
	}

	/**
	 * Return pending comment count for admin badges.
	 */
	public static function pending_count() {
		self::verify_admin_request( 'doa_admin_pending_comment_count' );

		wp_send_json_success(
			array(
				'pending_count' => DOA_Comments::count_pending(),
			)
		);
	}

	/**
	 * Return filter options for admin UI.
	 */
	public static function get_filters() {
		self::verify_admin_request( 'doa_admin_comment_filters' );

		global $wpdb;

		$videos_table  = doa_table( 'videos' );
		$members_table = doa_table( 'members' );
		$comments_table = doa_table( 'comments' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table names are plugin-controlled.
		$videos = $wpdb->get_results(
			"SELECT DISTINCT v.id, v.title
			FROM `{$videos_table}` v
			INNER JOIN `{$comments_table}` c ON c.video_id = v.id
			ORDER BY v.title ASC"
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table names are plugin-controlled.
		$members = $wpdb->get_results(
			"SELECT DISTINCT m.id, m.full_name, m.email
			FROM `{$members_table}` m
			INNER JOIN `{$comments_table}` c ON c.member_id = m.id
			ORDER BY m.full_name ASC"
		);

		$video_options = array();
		$member_options = array();

		if ( is_array( $videos ) ) {
			foreach ( $videos as $video ) {
				$video_options[] = array(
					'id'    => (int) $video->id,
					'title' => $video->title,
				);
			}
		}

		if ( is_array( $members ) ) {
			foreach ( $members as $member ) {
				$member_options[] = array(
					'id'   => (int) $member->id,
					'name' => $member->full_name ? $member->full_name : $member->email,
				);
			}
		}

		wp_send_json_success(
			array(
				'videos'  => $video_options,
				'members' => $member_options,
			)
		);
	}

	/**
	 * Get comment from request or send error.
	 *
	 * @return object
	 */
	private static function get_comment_or_fail() {
		$comment_id = isset( $_POST['comment_id'] ) ? absint( $_POST['comment_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( $comment_id < 1 ) {
			wp_send_json_error(
				array(
					'message' => __( 'Comment not found.', 'dr-organics-academy' ),
				),
				404
			);
		}

		$comment = DOA_Comments::get_by_id( $comment_id );

		if ( ! $comment ) {
			wp_send_json_error(
				array(
					'message' => __( 'Comment not found.', 'dr-organics-academy' ),
				),
				404
			);
		}

		return $comment;
	}

	/**
	 * Format a comment row with joined admin fields.
	 *
	 * @param object|null $comment Comment row.
	 * @return array<string, mixed>|null
	 */
	private static function format_admin_row( $comment ) {
		if ( ! $comment ) {
			return null;
		}

		$member = DOA_Members::get_by_id( (int) $comment->member_id );
		$video  = DOA_Videos::get_by_id( (int) $comment->video_id );

		$row = (object) array_merge(
			(array) $comment,
			array(
				'member_name'   => $member ? $member->full_name : '',
				'member_email'  => $member ? $member->email : '',
				'member_avatar' => $member ? $member->avatar : '',
				'video_title'   => $video ? $video->title : '',
			)
		);

		return DOA_Comments::format_admin_for_api( $row );
	}

	/**
	 * Verify nonce and admin capability.
	 *
	 * @param string $action Nonce action.
	 */
	private static function verify_admin_request( $action ) {
		if ( ! current_user_can( DOA_ADMIN_CAPABILITY ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'You do not have permission to perform this action.', 'dr-organics-academy' ),
				),
				403
			);
		}

		$nonce = isset( $_REQUEST['nonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['nonce'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( ! wp_verify_nonce( $nonce, $action ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Security check failed. Please refresh the page.', 'dr-organics-academy' ),
				),
				403
			);
		}
	}
}
