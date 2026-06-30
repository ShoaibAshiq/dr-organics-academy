<?php
/**
 * Inject backend markers into video templates.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Video_Templates
 */
class DOA_Video_Templates {

	/**
	 * Register template filters.
	 */
	public static function init() {
		add_filter( 'doa_rendered_template', array( __CLASS__, 'prepare_template' ), 16, 2 );
	}

	/**
	 * Inject page markers and admin edit modal.
	 *
	 * @param string $html              Rendered HTML.
	 * @param string $template_filename Template filename.
	 * @return string
	 */
	public static function prepare_template( $html, $template_filename ) {
		if ( 'video-library.html' === $template_filename ) {
			$html = str_replace(
				'<main class="dro-dashboard-main">',
				'<main class="dro-dashboard-main" data-doa-video-library="1">',
				$html
			);

			$html = preg_replace(
				'/(<div class="row dro-library-grid" id="dro-library-grid">)(.*?)(<\/div>\s*(?:<!--|<div class="dro-library-empty"))/is',
				'$1<div class="col-12 doa-content-loading"><p class="doa-admin-loading-note">Loading videos...</p></div>$3',
				$html,
				1
			);
		}

		if ( 'single-video.html' === $template_filename ) {
			$video_id = isset( $_GET['video_id'] ) ? absint( $_GET['video_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

			$html = str_replace(
				'<main class="dro-dashboard-main">',
				'<main class="dro-dashboard-main" data-doa-single-video="1" data-doa-video-id="' . esc_attr( (string) $video_id ) . '">',
				$html
			);

			$html = str_replace(
				'<div class="dro-video-player-embed dro-video-embed-hidden" id="dro-video-embed">',
				'<div class="dro-video-player-embed dro-video-embed-hidden doa-bunny-embed-wrap" id="dro-video-embed">',
				$html
			);

			$html = self::strip_single_video_demo( $html );
		}

		if ( 'admin-upload-video.html' === $template_filename ) {
			$html = str_replace(
				'<main class="dro-dashboard-main">',
				'<main class="dro-dashboard-main" data-doa-admin-upload="1">',
				$html
			);
			$html = self::inject_admin_upload_form_fixes( $html );
		}

		if ( 'admin-single-video.html' === $template_filename ) {
			$video_id = isset( $_GET['video_id'] ) ? absint( $_GET['video_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

			$html = str_replace(
				'<main class="dro-dashboard-main">',
				'<main class="dro-dashboard-main" data-doa-single-video="1" data-doa-video-id="' . esc_attr( (string) $video_id ) . '">',
				$html
			);

			$html = self::strip_single_video_demo( $html );
		}

		if ( 'admin-videos.html' === $template_filename ) {
			$html = str_replace(
				'<main class="dro-dashboard-main">',
				'<main class="dro-dashboard-main" data-doa-admin-videos="1">',
				$html
			);

			$html = self::inject_edit_modal( $html );
			$html = self::inject_video_comments_modal( $html );
		}

		if ( 'admin-video-library.html' === $template_filename ) {
			$html = str_replace(
				'<main class="dro-dashboard-main">',
				'<main class="dro-dashboard-main" data-doa-admin-video-library="1" data-doa-video-library="1">',
				$html
			);
		}

		return $html;
	}

	/**
	 * Remove static demo content from single video pages before AJAX loads real data.
	 *
	 * @param string $html Template HTML.
	 * @return string
	 */
	private static function strip_single_video_demo( $html ) {
		$html = preg_replace(
			'/(<h1 class="dro-video-page-title">)[^<]*(<\/h1>)/',
			'$1$2',
			$html,
			1
		);

		$html = preg_replace(
			'/(<span id="dro-video-comment-count">)[^<]*(?:<[^>]+>[^<]*<\/[^>]+>)?[^<]*(<\/span>)/',
			'$1<i class="far fa-comment"></i> 0 comments$2',
			$html,
			1
		);

		$html = preg_replace(
			'/(<span id="dro-video-like-count">)[^<]*(<\/span>)/',
			'$10$2',
			$html,
			1
		);

		$html = preg_replace(
			'/(<span id="dro-video-view-count">)[^<]*(<\/span>)/',
			'$10$2',
			$html,
			1
		);

		$html = preg_replace(
			'/(<div class="dro-video-desc-panel">)\s*.*?(<\/div>\s*<!--== Comments ==-->)/is',
			'$1<h3 class="dro-panel-label">About this video</h3><p class="doa-admin-loading-note">Loading description...</p>$2',
			$html,
			1
		);

		$html = preg_replace(
			'/(<img[^>]*id="dro-video-poster"[^>]*src=")[^"]*(")/i',
			'$1$2',
			$html,
			1
		);

		return $html;
	}

	/**
	 * Inject hidden edit modal for manage videos page.
	 *
	 * @param string $html Template HTML.
	 * @return string
	 */
	private static function inject_edit_modal( $html ) {
		if ( false !== strpos( $html, 'id="dro-video-edit-modal"' ) ) {
			return $html;
		}

		$modal = '
<div class="dro-admin-modal" id="dro-video-edit-modal" hidden>
	<div class="dro-admin-modal-backdrop" data-doa-close-edit></div>
	<div class="dro-admin-modal-dialog">
		<div class="dro-admin-modal-head">
			<h3>Edit Video</h3>
			<button type="button" class="dro-admin-modal-close" data-doa-close-edit aria-label="Close">&times;</button>
		</div>
		<div class="dro-admin-modal-body">
		<form id="dro-video-edit-form" class="dro-admin-form">
			<input type="hidden" id="dro-edit-video-id" name="video_id" value="">
			<div class="form_group dro-admin-field">
				<label for="dro-edit-video-title">Title</label>
				<input type="text" class="form_control dro-admin-input" id="dro-edit-video-title" name="title" required>
			</div>
			<div class="form_group dro-admin-field">
				<label for="dro-edit-video-desc">Description</label>
				<textarea class="form_control dro-admin-input dro-admin-textarea" id="dro-edit-video-desc" name="description" rows="4" required></textarea>
			</div>
			<div class="form_group dro-admin-field">
				<label for="dro-edit-video-category">Category</label>
				<select class="form_control dro-admin-input dro-admin-select dro-category-select" id="dro-edit-video-category" name="category" required>
					<option value="">Select category</option>
				</select>
			</div>
			<div class="dro-admin-modal-actions">
				<button type="button" class="main-btn bordered-btn" data-doa-close-edit>Cancel</button>
				<button type="submit" class="main-btn primary-btn">Save Changes</button>
			</div>
		</form>
		</div>
	</div>
</div>';

		return $html . $modal;
	}

	/**
	 * Inject comments viewer modal for manage videos page.
	 *
	 * @param string $html Template HTML.
	 * @return string
	 */
	private static function inject_video_comments_modal( $html ) {
		if ( false !== strpos( $html, 'id="dro-video-comments-modal"' ) ) {
			return $html;
		}

		$modal = '
<div class="dro-admin-modal" id="dro-video-comments-modal" hidden>
	<div class="dro-admin-modal-backdrop" data-doa-close-comments></div>
	<div class="dro-admin-modal-dialog dro-admin-modal-lg">
		<div class="dro-admin-modal-head">
			<h3 id="dro-video-comments-title">Video Comments</h3>
			<button type="button" class="dro-admin-modal-close" data-doa-close-comments aria-label="Close">&times;</button>
		</div>
		<div class="dro-admin-modal-body dro-video-comments-body">
			<ul id="dro-video-comments-list" class="dro-video-comments-list"></ul>
		</div>
	</div>
</div>';

		return $html . $modal;
	}

	/**
	 * Prevent category form GET submits and WordPress "name" query var conflicts.
	 *
	 * @param string $html Template HTML.
	 * @return string
	 */
	private static function inject_admin_upload_form_fixes( $html ) {
		$html = str_replace(
			'<form class="dro-admin-form" id="dro-category-form">',
			'<form class="dro-admin-form" id="dro-category-form" method="post" action="#">',
			$html
		);

		$html = str_replace(
			'id="dro-category-name" name="name"',
			'id="dro-category-name" name="category_name" autocomplete="off"',
			$html
		);

		$html = str_replace(
			'<form class="dro-admin-form" id="dro-upload-form">',
			'<form class="dro-admin-form" id="dro-upload-form" method="post" action="#" enctype="multipart/form-data">',
			$html
		);

		$html = preg_replace(
			'/(<span class="dro-admin-table-count" id="dro-category-count">)[^<]*(<\/span>)/',
			'$1$2',
			$html,
			1
		);

		$html = str_replace(
			'<div class="dro-admin-success" id="dro-category-success" role="alert">',
			'<div class="dro-admin-success" id="dro-category-success" role="alert" style="display:none;">',
			$html
		);

		return $html;
	}
}
