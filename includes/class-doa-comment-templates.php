<?php
/**
 * Inject backend markers into comment templates.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Comment_Templates
 */
class DOA_Comment_Templates {

	/**
	 * Register template filters.
	 */
	public static function init() {
		add_filter( 'doa_rendered_template', array( __CLASS__, 'prepare_template' ), 17, 2 );
	}

	/**
	 * Inject comment UI helpers.
	 *
	 * @param string $html              Rendered HTML.
	 * @param string $template_filename Template filename.
	 * @return string
	 */
	public static function prepare_template( $html, $template_filename ) {
		if ( 'single-video.html' === $template_filename ) {
			$html = self::inject_single_video_comments( $html );
		}

		if ( 'admin-comments.html' === $template_filename ) {
			$html = self::inject_admin_comments( $html );
		}

		if ( 'admin-single-video.html' === $template_filename ) {
			$html = self::strip_comment_list_demo( $html );
			$html = preg_replace(
				'/(<h3 class="dro-panel-label">Comments <span class="dro-comment-count">)\([^)]*\)(<\/span><\/h3>)/',
				'$1(0)$2',
				$html,
				1
			);
		}

		if ( self::is_admin_template( $template_filename ) ) {
			if ( false === strpos( $html, 'data-doa-admin-page="1"' ) ) {
				$html = str_replace(
					'<div class="dro-dashboard-wrap">',
					'<div class="dro-dashboard-wrap" data-doa-admin-page="1">',
					$html
				);
			}
		}

		return $html;
	}

	/**
	 * Whether the template is an admin page.
	 *
	 * @param string $template_filename Template filename.
	 * @return bool
	 */
	private static function is_admin_template( $template_filename ) {
		return 0 === strpos( $template_filename, 'admin-' );
	}

	/**
	 * Inject comment success notice and pagination on single video page.
	 *
	 * @param string $html Template HTML.
	 * @return string
	 */
	private static function inject_single_video_comments( $html ) {
		$html = str_replace(
			'<form class="dro-comment-form" id="dro-comment-form">',
			'<div class="dro-admin-success" id="dro-comment-success" role="alert" hidden style="display:none;">' .
				'<i class="fas fa-check-circle"></i>' .
				'<span>Comment submitted for review.</span>' .
			'</div>' .
			'<form class="dro-comment-form" id="dro-comment-form" data-doa-comments="1">',
			$html
		);

		$html = preg_replace(
			'/(<h3 class="dro-panel-label">Comments <span class="dro-comment-count">)\([^)]*\)(<\/span><\/h3>)/',
			'$1(0)$2',
			$html,
			1
		);

		$html = self::strip_comment_list_demo( $html );

		if ( false === strpos( $html, 'id="dro-comment-pagination"' ) ) {
			$html = preg_replace(
				'/(<\/div><!--====== End Left Column ======-->)/',
				'<nav class="dro-library-pagination" id="dro-comment-pagination" aria-label="Comment pages" hidden style="display:none;"></nav>$1',
				$html,
				1
			);
		}

		return $html;
	}

	/**
	 * Inject admin moderation controls.
	 *
	 * @param string $html Template HTML.
	 * @return string
	 */
	private static function inject_admin_comments( $html ) {
		$html = str_replace(
			'<main class="dro-dashboard-main">',
			'<main class="dro-dashboard-main" data-doa-admin-comments="1">',
			$html
		);

		$filters = '<div class="dro-library-filters dro-admin-filters" id="dro-admin-comment-filters">' .
			'<button type="button" class="dro-filter-btn active" data-comment-filter="all">All</button>' .
			'<button type="button" class="dro-filter-btn" data-comment-filter="pending">Pending</button>' .
			'<button type="button" class="dro-filter-btn" data-comment-filter="approved">Approved</button>' .
			'<button type="button" class="dro-filter-btn" data-comment-filter="rejected">Rejected</button>' .
		'</div>';

		$html = preg_replace(
			'/<div class="dro-library-filters dro-admin-filters" id="dro-admin-comment-filters">.*?<\/div>/s',
			$filters,
			$html,
			1
		);

		$extra_filters = '<div class="dro-admin-filter-selects" id="dro-admin-comment-filter-selects" style="display:flex;gap:12px;flex-wrap:wrap;margin-top:12px;">' .
			'<select class="form_control dro-admin-input dro-admin-select" id="dro-admin-comment-video-filter">' .
				'<option value="">All videos</option>' .
			'</select>' .
			'<select class="form_control dro-admin-input dro-admin-select" id="dro-admin-comment-member-filter">' .
				'<option value="">All members</option>' .
			'</select>' .
		'</div>';

		$html = str_replace(
			'<div class="table-responsive">',
			$extra_filters .
			'<div class="dro-admin-bulk-bar" id="dro-admin-comment-bulk-bar" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:16px 0;">' .
				'<label style="margin:0;"><input type="checkbox" id="dro-admin-comment-select-all"> Select all</label>' .
				'<button type="button" class="main-btn bordered-btn" id="dro-admin-bulk-approve">Approve selected</button>' .
				'<button type="button" class="main-btn bordered-btn" id="dro-admin-bulk-reject">Reject selected</button>' .
				'<button type="button" class="main-btn bordered-btn" id="dro-admin-bulk-delete">Delete selected</button>' .
			'</div>' .
			'<div class="table-responsive">',
			$html
		);

		$html = str_replace(
			'<thead><tr><th>Member</th><th>Video</th><th>Comment</th><th>Date</th><th>Actions</th></tr></thead>',
			'<thead><tr><th><input type="checkbox" id="dro-admin-comment-head-check" aria-label="Select all"></th><th>Member</th><th>Video</th><th>Comment</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead>',
			$html
		);

		return self::inject_comment_view_modal( $html );
	}

	/**
	 * Remove hardcoded demo comments from a video page.
	 *
	 * @param string $html Template HTML.
	 * @return string
	 */
	private static function strip_comment_list_demo( $html ) {
		return preg_replace(
			'/(<div class="dro-comment-list" id="dro-comment-list">)[\s\S]*?(<\/div>\s*<\/div>\s*<\/div><!--====== End Left Column ======-->)/',
			'$1<p class="doa-admin-loading-note">Loading comments...</p>$2',
			$html,
			1
		);
	}

	/**
	 * Inject full comment reader modal on admin comments page.
	 *
	 * @param string $html Template HTML.
	 * @return string
	 */
	private static function inject_comment_view_modal( $html ) {
		if ( false !== strpos( $html, 'id="dro-comment-view-modal"' ) ) {
			return $html;
		}

		$modal = '
<div class="dro-admin-modal" id="dro-comment-view-modal" hidden>
	<div class="dro-admin-modal-backdrop" data-doa-close-comment-view></div>
	<div class="dro-admin-modal-dialog">
		<div class="dro-admin-modal-head">
			<h3 id="dro-comment-view-title">Comment</h3>
			<button type="button" class="dro-admin-modal-close" data-doa-close-comment-view aria-label="Close">&times;</button>
		</div>
		<div class="dro-admin-modal-body">
			<div class="dro-comment-view-meta" id="dro-comment-view-meta"></div>
			<div class="dro-comment-view-body" id="dro-comment-view-body"></div>
		</div>
	</div>
</div>';

		return $html . $modal;
	}
}
