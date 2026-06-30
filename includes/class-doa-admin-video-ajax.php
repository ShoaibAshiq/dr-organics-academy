<?php
/**
 * Admin video management AJAX handlers.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Admin_Video_Ajax
 */
class DOA_Admin_Video_Ajax {

	/**
	 * Register AJAX actions.
	 */
	public static function init() {
		$actions = array(
			'doa_admin_get_videos'              => 'get_videos',
			'doa_admin_prepare_video_upload'    => 'prepare_upload',
			'doa_admin_upload_video_file'       => 'upload_video_file',
			'doa_admin_finalize_video_upload'   => 'finalize_upload',
			'doa_admin_update_video'            => 'update_video',
			'doa_admin_delete_video'            => 'delete_video',
			'doa_admin_toggle_video_status'     => 'toggle_status',
			'doa_admin_get_categories'          => 'get_categories',
			'doa_admin_get_video_comments'      => 'get_video_comments',
			'doa_admin_get_single_video'        => 'get_single_video',
		);

		foreach ( $actions as $action => $method ) {
			add_action( 'wp_ajax_' . $action, array( __CLASS__, $method ) );
		}
	}

	/**
	 * List all videos for admin management.
	 */
	public static function get_videos() {
		self::verify_admin_request( 'doa_admin_get_videos' );

		$result = DOA_Videos::query(
			array(
				'status'   => '',
				'per_page' => 500,
				'page'     => 1,
			)
		);

		$videos = array();

		foreach ( $result['videos'] as $video ) {
			$videos[] = DOA_Videos::format_for_api( $video, true );
		}

		wp_send_json_success(
			array(
				'videos'     => $videos,
				'categories' => DOA_Categories::format_all_for_api(),
			)
		);
	}

	/**
	 * Create Bunny video and return upload credentials.
	 */
	public static function prepare_upload() {
		self::verify_admin_request( 'doa_admin_prepare_video_upload' );

		if ( ! DOA_Bunny::is_configured() ) {
			wp_send_json_error(
				array(
					'message' => __( 'Bunny.net API credentials are not configured.', 'dr-organics-academy' ),
				),
				400
			);
		}

		$title = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( '' === $title ) {
			wp_send_json_error(
				array(
					'message' => __( 'Video title is required.', 'dr-organics-academy' ),
				),
				400
			);
		}

		$bunny = DOA_Bunny::create_video( $title );

		if ( is_wp_error( $bunny ) ) {
			wp_send_json_error(
				array(
					'message' => $bunny->get_error_message(),
				),
				500
			);
		}

		$bunny_video_id = sanitize_text_field( $bunny['guid'] ?? '' );

		if ( '' === $bunny_video_id ) {
			wp_send_json_error(
				array(
					'message' => __( 'Bunny.net did not return a video ID.', 'dr-organics-academy' ),
				),
				500
			);
		}

		$thumbnail_url = self::handle_thumbnail_upload();

		self::store_prepared_upload( $bunny_video_id );

		wp_send_json_success(
			array(
				'bunny_video_id' => $bunny_video_id,
				'thumbnail_url'  => $thumbnail_url,
			)
		);
	}

	/**
	 * Proxy video file upload to Bunny.net server-side.
	 */
	public static function upload_video_file() {
		self::verify_admin_request( 'doa_admin_upload_video_file' );

		$bunny_video_id = isset( $_POST['bunny_video_id'] ) ? sanitize_text_field( wp_unslash( $_POST['bunny_video_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( '' === $bunny_video_id || ! self::verify_prepared_upload( $bunny_video_id ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Invalid upload session. Please try again.', 'dr-organics-academy' ),
				),
				403
			);
		}

		if ( empty( $_FILES['video']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			wp_send_json_error(
				array(
					'message' => __( 'No video file was uploaded.', 'dr-organics-academy' ),
				),
				400
			);
		}

		$validation = DOA_File_Validator::validate_video_upload( $_FILES['video'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( is_wp_error( $validation ) ) {
			wp_send_json_error(
				array(
					'message' => $validation->get_error_message(),
				),
				400
			);
		}

		$result = DOA_Bunny::upload_video_file( $bunny_video_id, $_FILES['video']['tmp_name'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( is_wp_error( $result ) ) {
			wp_send_json_error(
				array(
					'message' => $result->get_error_message(),
				),
				500
			);
		}

		wp_send_json_success(
			array(
				'message' => __( 'Video uploaded successfully.', 'dr-organics-academy' ),
			)
		);
	}

	/**
	 * Save uploaded video metadata after browser upload completes.
	 */
	public static function finalize_upload() {
		self::verify_admin_request( 'doa_admin_finalize_video_upload' );

		$bunny_video_id = isset( $_POST['bunny_video_id'] ) ? sanitize_text_field( wp_unslash( $_POST['bunny_video_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$title          = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$description    = isset( $_POST['description'] ) ? wp_kses_post( wp_unslash( $_POST['description'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$category       = isset( $_POST['category'] ) ? sanitize_title( wp_unslash( $_POST['category'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$thumbnail      = isset( $_POST['thumbnail'] ) ? esc_url_raw( wp_unslash( $_POST['thumbnail'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$status         = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : 'published'; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( '' === $bunny_video_id || '' === $title || '' === $category ) {
			wp_send_json_error(
				array(
					'message' => __( 'Missing required video details.', 'dr-organics-academy' ),
				),
				400
			);
		}

		if ( ! self::verify_prepared_upload( $bunny_video_id ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Upload session expired. Please upload again.', 'dr-organics-academy' ),
				),
				403
			);
		}

		if ( ! DOA_Categories::slug_exists( $category ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Invalid video category.', 'dr-organics-academy' ),
				),
				400
			);
		}

		if ( ! in_array( $status, array( 'published', 'draft' ), true ) ) {
			$status = 'published';
		}

		$bunny    = DOA_Bunny::get_video( $bunny_video_id );
		$duration = '';
		$thumbnail_final = $thumbnail;

		if ( is_wp_error( $bunny ) ) {
			wp_send_json_error(
				array(
					'message' => $bunny->get_error_message(),
				),
				500
			);
		}

		$is_ready = self::bunny_video_is_ready( $bunny );

		if ( ! $is_ready ) {
			$bunny = self::wait_for_bunny_video( $bunny_video_id, 3, 2 );
			if ( ! is_wp_error( $bunny ) ) {
				$is_ready = self::bunny_video_is_ready( $bunny );
			}
		}

		if ( ! $is_ready ) {
			set_transient(
				'doa_bunny_intent_' . md5( $bunny_video_id ),
				$status,
				DAY_IN_SECONDS
			);
			$save_status = 'processing';
		} else {
			$meta     = DOA_Bunny::extract_metadata( $bunny );
			$duration = $meta['duration'];

			if ( '' === $thumbnail_final && ! empty( $meta['thumbnail'] ) ) {
				$thumbnail_final = $meta['thumbnail'];
			}

			if ( empty( $bunny['length'] ) && empty( $bunny['storageSize'] ) ) {
				set_transient(
					'doa_bunny_intent_' . md5( $bunny_video_id ),
					$status,
					DAY_IN_SECONDS
				);
				$save_status = 'processing';
			} else {
				$save_status = $status;
			}
		}

		$video_id = DOA_Videos::insert(
			array(
				'title'          => $title,
				'description'    => $description,
				'category'       => $category,
				'bunny_video_id' => $bunny_video_id,
				'thumbnail'      => $thumbnail_final,
				'duration'       => $duration,
				'status'         => $save_status,
			)
		);

		if ( ! $video_id ) {
			wp_send_json_error(
				array(
					'message' => __( 'Could not save video to the database.', 'dr-organics-academy' ),
				),
				500
			);
		}

		$video = DOA_Videos::get_by_id( $video_id );

		if ( 'published' === $save_status ) {
			DOA_Notifications::notify_new_video( $video );
		}

		self::clear_prepared_upload( $bunny_video_id );
		DOA_Admin_Stats::flush_cache();

		$message = ( 'processing' === $save_status )
			? __( 'Video saved. Bunny.net is still encoding — it will publish automatically when processing finishes.', 'dr-organics-academy' )
			: __( 'Video uploaded successfully.', 'dr-organics-academy' );

		wp_send_json_success(
			array(
				'message' => $message,
				'video'   => DOA_Videos::format_for_api( $video, true ),
			)
		);
	}

	/**
	 * Update video metadata.
	 */
	public static function update_video() {
		self::verify_admin_request( 'doa_admin_update_video' );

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

		if ( ! $video ) {
			wp_send_json_error(
				array(
					'message' => __( 'Video not found.', 'dr-organics-academy' ),
				),
				404
			);
		}

		$updated = DOA_Videos::update(
			$video_id,
			array(
				'title'       => isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : $video->title, // phpcs:ignore WordPress.Security.NonceVerification.Missing
				'description' => isset( $_POST['description'] ) ? wp_kses_post( wp_unslash( $_POST['description'] ) ) : $video->description, // phpcs:ignore WordPress.Security.NonceVerification.Missing
				'category'    => isset( $_POST['category'] ) ? sanitize_title( wp_unslash( $_POST['category'] ) ) : $video->category, // phpcs:ignore WordPress.Security.NonceVerification.Missing
			)
		);

		if ( ! $updated ) {
			wp_send_json_error(
				array(
					'message' => __( 'No changes were saved.', 'dr-organics-academy' ),
				),
				400
			);
		}

		$video = DOA_Videos::get_by_id( $video_id );

		wp_send_json_success(
			array(
				'message' => __( 'Video updated successfully.', 'dr-organics-academy' ),
				'video'   => DOA_Videos::format_for_api( $video, true ),
			)
		);
	}

	/**
	 * Delete video from database and Bunny.net.
	 */
	public static function delete_video() {
		self::verify_admin_request( 'doa_admin_delete_video' );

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

		if ( ! $video ) {
			wp_send_json_error(
				array(
					'message' => __( 'Video not found.', 'dr-organics-academy' ),
				),
				404
			);
		}

		if ( ! empty( $video->bunny_video_id ) && DOA_Bunny::is_configured() ) {
			$bunny_delete = DOA_Bunny::delete_video( $video->bunny_video_id );

			if ( is_wp_error( $bunny_delete ) ) {
				wp_send_json_error(
					array(
						'message' => $bunny_delete->get_error_message(),
					),
					500
				);
			}
		}

		DOA_Videos::delete( $video_id );

		wp_send_json_success(
			array(
				'message' => __( 'Video deleted successfully.', 'dr-organics-academy' ),
			)
		);
	}

	/**
	 * Toggle published/draft status.
	 */
	public static function toggle_status() {
		self::verify_admin_request( 'doa_admin_toggle_video_status' );

		$video_id = isset( $_POST['video_id'] ) ? absint( $_POST['video_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( $video_id < 1 ) {
			wp_send_json_error(
				array(
					'message' => __( 'Invalid video.', 'dr-organics-academy' ),
				),
				400
			);
		}

		$new_status = DOA_Videos::toggle_status( $video_id );

		if ( false === $new_status ) {
			wp_send_json_error(
				array(
					'message' => __( 'Video not found.', 'dr-organics-academy' ),
				),
				404
			);
		}

		$video = DOA_Videos::get_by_id( $video_id );

		if ( 'published' === $new_status ) {
			DOA_Notifications::notify_new_video( $video );
		}

		wp_send_json_success(
			array(
				'status'  => $new_status,
				'message' => ( 'published' === $new_status )
					? __( 'Video published.', 'dr-organics-academy' )
					: __( 'Video moved to draft.', 'dr-organics-academy' ),
				'video'   => DOA_Videos::format_for_api( $video, true ),
			)
		);
	}

	/**
	 * Fetch categories for admin forms.
	 */
	public static function get_categories() {
		self::verify_admin_request( 'doa_admin_get_categories' );

		wp_send_json_success(
			array(
				'categories' => DOA_Categories::format_all_for_api(),
			)
		);
	}

	/**
	 * Fetch comments for a single video (admin popup).
	 */
	public static function get_video_comments() {
		self::verify_admin_request( 'doa_admin_get_video_comments' );

		$video_id = isset( $_POST['video_id'] ) ? absint( $_POST['video_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( $video_id < 1 ) {
			wp_send_json_error(
				array(
					'message' => __( 'Video not found.', 'dr-organics-academy' ),
				),
				400
			);
		}

		$video = DOA_Videos::get_by_id( $video_id );

		if ( ! $video ) {
			wp_send_json_error(
				array(
					'message' => __( 'Video not found.', 'dr-organics-academy' ),
				),
				404
			);
		}

		$result = DOA_Comments::query_admin(
			array(
				'video_id' => $video_id,
				'status'   => 'all',
				'page'     => 1,
			)
		);

		$comments = array();

		foreach ( $result['comments'] as $comment ) {
			$comments[] = DOA_Comments::format_admin_for_api( $comment );
		}

		wp_send_json_success(
			array(
				'video'    => array(
					'id'    => (int) $video->id,
					'title' => $video->title,
				),
				'comments' => $comments,
			)
		);
	}

	/**
	 * Fetch single video for admin preview pages.
	 */
	public static function get_single_video() {
		self::verify_admin_request( 'doa_admin_get_single_video' );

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

		if ( ! $video ) {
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
				'video'   => DOA_Videos::format_single_for_api( $video ),
				'related' => $related,
				'urls'    => array(
					'library' => doa_page_url( 'admin_video_library' ),
				),
			)
		);
	}

	/**
	 * Whether Bunny reports enough data for playback metadata.
	 *
	 * @param array<string, mixed> $bunny Bunny API response.
	 * @return bool
	 */
	private static function bunny_video_is_ready( $bunny ) {
		if ( ! is_array( $bunny ) ) {
			return false;
		}

		if ( ! empty( $bunny['length'] ) || ! empty( $bunny['thumbnailUrl'] ) ) {
			return true;
		}

		$encode_status = isset( $bunny['status'] ) ? (int) $bunny['status'] : -1;

		return $encode_status >= 3;
	}

	/**
	 * Poll Bunny until video metadata is available.
	 *
	 * @param string $bunny_video_id Bunny video GUID.
	 * @param int    $attempts       Max poll attempts.
	 * @param int    $delay          Seconds between attempts.
	 * @return array<string, mixed>|WP_Error
	 */
	private static function wait_for_bunny_video( $bunny_video_id, $attempts = 8, $delay = 2 ) {
		$attempts = max( 1, absint( $attempts ) );
		$delay    = max( 1, absint( $delay ) );

		for ( $i = 0; $i < $attempts; $i++ ) {
			$bunny = DOA_Bunny::get_video( $bunny_video_id );

			if ( is_wp_error( $bunny ) ) {
				return $bunny;
			}

			if ( self::bunny_video_is_ready( $bunny ) ) {
				return $bunny;
			}

			sleep( $delay );
		}

		return DOA_Bunny::get_video( $bunny_video_id );
	}

	/**
	 * Handle optional thumbnail upload to WordPress media library.
	 *
	 * @return string
	 */
	private static function handle_thumbnail_upload() {
		if ( empty( $_FILES['thumbnail']['name'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return '';
		}

		$validation = DOA_File_Validator::validate_image_upload( $_FILES['thumbnail'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( is_wp_error( $validation ) ) {
			return '';
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$attachment_id = media_handle_upload( 'thumbnail', 0 );

		if ( is_wp_error( $attachment_id ) ) {
			return '';
		}

		update_post_meta( $attachment_id, '_doa_academy_thumbnail', '1' );

		$url = wp_get_attachment_url( $attachment_id );

		return $url ? esc_url_raw( $url ) : '';
	}

	/**
	 * Store a short-lived upload session for the current admin.
	 *
	 * @param string $bunny_video_id Bunny video ID.
	 */
	private static function store_prepared_upload( $bunny_video_id ) {
		set_transient(
			self::get_upload_session_key( $bunny_video_id ),
			array(
				'user_id' => get_current_user_id(),
				'created' => time(),
			),
			HOUR_IN_SECONDS
		);
	}

	/**
	 * Verify upload session belongs to current admin.
	 *
	 * @param string $bunny_video_id Bunny video ID.
	 * @return bool
	 */
	private static function verify_prepared_upload( $bunny_video_id ) {
		$session = get_transient( self::get_upload_session_key( $bunny_video_id ) );

		return is_array( $session ) && (int) ( $session['user_id'] ?? 0 ) === get_current_user_id();
	}

	/**
	 * Clear upload session after finalize.
	 *
	 * @param string $bunny_video_id Bunny video ID.
	 */
	private static function clear_prepared_upload( $bunny_video_id ) {
		delete_transient( self::get_upload_session_key( $bunny_video_id ) );
	}

	/**
	 * Transient key for upload sessions.
	 *
	 * @param string $bunny_video_id Bunny video ID.
	 * @return string
	 */
	private static function get_upload_session_key( $bunny_video_id ) {
		return 'doa_upload_' . md5( sanitize_text_field( $bunny_video_id ) . '|' . get_current_user_id() );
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
