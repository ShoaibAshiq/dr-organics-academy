<?php
/**
 * Member-facing video AJAX handlers.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Video_Ajax
 */
class DOA_Video_Ajax {

	/**
	 * Register AJAX actions.
	 */
	public static function init() {
		$actions = array(
			'doa_get_video_library' => 'get_library',
			'doa_get_single_video'  => 'get_single',
			'doa_track_video_view'  => 'track_view',
			'doa_toggle_video_like' => 'toggle_like',
			'doa_get_categories'    => 'get_categories',
		);

		foreach ( $actions as $action => $method ) {
			add_action( 'wp_ajax_' . $action, array( __CLASS__, $method ) );
		}
	}

	/**
	 * Fetch paginated video library data.
	 */
	public static function get_library() {
		self::verify_member_request( 'doa_get_video_library' );

		$category = isset( $_POST['category'] ) ? sanitize_text_field( wp_unslash( $_POST['category'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$search   = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$page     = isset( $_POST['page'] ) ? absint( $_POST['page'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		$result = DOA_Videos::query(
			array(
				'status'   => 'published',
				'category' => $category,
				'search'   => $search,
				'page'     => $page,
				'per_page' => DOA_Videos::PER_PAGE,
			)
		);

		$videos = array();

		foreach ( $result['videos'] as $video ) {
			$formatted                     = DOA_Videos::format_for_api( $video );
			$formatted['comments_count']   = DOA_Videos::count_comments( (int) $video->id );
			$formatted['likes_count']      = DOA_Video_Likes::count( (int) $video->id );
			$videos[]                      = $formatted;
		}

		wp_send_json_success(
			array(
				'videos'     => $videos,
				'categories' => DOA_Categories::format_all_for_api(),
				'pagination' => array(
					'page'     => $page,
					'per_page' => DOA_Videos::PER_PAGE,
					'total'    => $result['total'],
					'pages'    => $result['pages'],
				),
			)
		);
	}

	/**
	 * Fetch single video data with related videos.
	 */
	public static function get_single() {
		self::verify_member_request( 'doa_get_single_video' );

		$video_id = isset( $_POST['video_id'] ) ? absint( $_POST['video_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( $video_id < 1 ) {
			wp_send_json_error(
				array(
					'message' => __( 'Video not found.', 'dr-organics-academy' ),
				),
				404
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

		$related = array();

		foreach ( DOA_Videos::get_related( $video, 4 ) as $related_video ) {
			$related[] = DOA_Videos::format_for_api( $related_video );
		}

		wp_send_json_success(
			array(
				'video'    => DOA_Videos::format_single_for_api( $video ),
				'related'  => $related,
				'urls'     => array(
					'library' => doa_page_url( 'video_library' ),
				),
			)
		);
	}

	/**
	 * Increment video view count once per session.
	 */
	public static function track_view() {
		self::verify_member_request( 'doa_track_video_view' );

		$video_id = isset( $_POST['video_id'] ) ? absint( $_POST['video_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( $video_id < 1 ) {
			wp_send_json_error(
				array(
					'message' => __( 'Invalid video.', 'dr-organics-academy' ),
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

		$views = DOA_Videos::increment_views( $video_id );

		wp_send_json_success(
			array(
				'views'       => $views,
				'views_label' => number_format_i18n( $views ),
			)
		);
	}

	/**
	 * Toggle a member like on a published video.
	 */
	public static function toggle_like() {
		self::verify_member_request( 'doa_toggle_video_like' );

		$video_id = isset( $_POST['video_id'] ) ? absint( $_POST['video_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( $video_id < 1 ) {
			wp_send_json_error(
				array(
					'message' => __( 'Invalid video.', 'dr-organics-academy' ),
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

		$member = doa_get_current_member();

		if ( ! $member ) {
			wp_send_json_error(
				array(
					'message' => __( 'Member account not found.', 'dr-organics-academy' ),
				),
				403
			);
		}

		$result = DOA_Video_Likes::toggle( $video_id, (int) $member->id );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error(
				array(
					'message' => $result->get_error_message(),
				),
				400
			);
		}

		if ( ! empty( $result['liked'] ) ) {
			DOA_Notifications::notify_video_liked( (int) $member->id, $video->title );
		}

		wp_send_json_success( $result );
	}

	/**
	 * Fetch categories for selects and filters.
	 */
	public static function get_categories() {
		self::verify_member_request( 'doa_get_categories' );

		wp_send_json_success(
			array(
				'categories' => DOA_Categories::format_all_for_api(),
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
