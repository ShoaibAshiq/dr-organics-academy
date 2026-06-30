<?php
/**
 * Member comment AJAX handlers.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Comment_Ajax
 */
class DOA_Comment_Ajax {

	/**
	 * Register AJAX actions.
	 */
	public static function init() {
		$actions = array(
			'doa_submit_comment'      => 'submit_comment',
			'doa_get_video_comments'  => 'get_video_comments',
			'doa_delete_comment'      => 'delete_comment',
		);

		foreach ( $actions as $action => $method ) {
			add_action( 'wp_ajax_' . $action, array( __CLASS__, $method ) );
		}
	}

	/**
	 * Submit a new comment or reply.
	 */
	public static function submit_comment() {
		self::verify_member_request( 'doa_submit_comment' );

		$member   = doa_get_current_member();
		$video_id = isset( $_POST['video_id'] ) ? absint( $_POST['video_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$parent_id = isset( $_POST['parent_id'] ) ? absint( $_POST['parent_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$comment  = isset( $_POST['comment'] ) ? sanitize_textarea_field( wp_unslash( $_POST['comment'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( DOA_Comment_Limiter::is_limited( (int) $member->id ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'You can post up to 5 comments per hour. Please try again later.', 'dr-organics-academy' ),
				),
				429
			);
		}

		$valid = DOA_Comments::validate_text( $comment );

		if ( is_wp_error( $valid ) ) {
			wp_send_json_error(
				array(
					'message' => $valid->get_error_message(),
				),
				400
			);
		}

		$video = DOA_Videos::get_by_id( $video_id );

		if ( ! $video || 'published' !== $video->status ) {
			wp_send_json_error(
				array(
					'message' => __( 'Video not found.', 'dr-organics-academy' ),
				),
				404
			);
		}

		if ( $parent_id > 0 ) {
			$parent = DOA_Comments::get_by_id( $parent_id );
			$parent_check = DOA_Comments::validate_parent_for_reply( $parent, $video_id );

			if ( is_wp_error( $parent_check ) ) {
				wp_send_json_error(
					array(
						'message' => $parent_check->get_error_message(),
					),
					400
				);
			}
		}

		$comment_id = DOA_Comments::insert(
			array(
				'video_id'  => $video_id,
				'member_id' => (int) $member->id,
				'parent_id' => $parent_id,
				'comment'   => $comment,
				'status'    => 'pending',
			)
		);

		if ( ! $comment_id ) {
			wp_send_json_error(
				array(
					'message' => __( 'Could not save your comment. Please try again.', 'dr-organics-academy' ),
				),
				500
			);
		}

		$saved = DOA_Comments::get_by_id( $comment_id );

		if ( $saved ) {
			DOA_Email::notify_admin_new_comment( $saved, $member, $video );
		}

		wp_send_json_success(
			array(
				'message' => __( 'Comment submitted for review.', 'dr-organics-academy' ),
			)
		);
	}

	/**
	 * Fetch approved comments for a video.
	 */
	public static function get_video_comments() {
		self::verify_member_request( 'doa_get_video_comments' );

		$member   = doa_get_current_member();
		$video_id = isset( $_POST['video_id'] ) ? absint( $_POST['video_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$page     = isset( $_POST['page'] ) ? absint( $_POST['page'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( $video_id < 1 ) {
			wp_send_json_error(
				array(
					'message' => __( 'Video not found.', 'dr-organics-academy' ),
				),
				404
			);
		}

		$result = DOA_Comments::get_approved_for_video( $video_id, $page );
		$items  = array();

		foreach ( $result['comments'] as $comment ) {
			$items[] = DOA_Comments::format_for_api( $comment, (int) $member->id );
		}

		wp_send_json_success(
			array(
				'comments'   => $items,
				'pagination' => array(
					'page'     => $page,
					'per_page' => DOA_Comments::PER_PAGE,
					'total'    => $result['total'],
					'pages'    => $result['pages'],
				),
			)
		);
	}

	/**
	 * Delete the current member's own comment.
	 */
	public static function delete_comment() {
		self::verify_member_request( 'doa_delete_comment' );

		$member     = doa_get_current_member();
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

		if ( ! $comment || (int) $comment->member_id !== (int) $member->id ) {
			wp_send_json_error(
				array(
					'message' => __( 'You can only delete your own comments.', 'dr-organics-academy' ),
				),
				403
			);
		}

		if ( 0 === (int) $comment->parent_id ) {
			DOA_Comments::delete( $comment_id );
		} else {
			DOA_Comments::delete_single( $comment_id );
		}

		wp_send_json_success(
			array(
				'message' => __( 'Comment deleted.', 'dr-organics-academy' ),
			)
		);
	}

	/**
	 * Verify nonce, login, and active membership access.
	 *
	 * @param string $action Nonce action.
	 */
	private static function verify_member_request( $action ) {
		DOA_Security::verify_member_ajax(
			$action,
			array(
				'require_subscription'   => true,
				'require_active_account' => true,
			)
		);
	}
}
