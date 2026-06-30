<?php
/**
 * Inject backend markers into admin panel templates.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Admin_Templates
 */
class DOA_Admin_Templates {

	/**
	 * Register template filters.
	 */
	public static function init() {
		add_filter( 'doa_rendered_template', array( __CLASS__, 'prepare_template' ), 18, 2 );
	}

	/**
	 * Inject admin UI helpers.
	 *
	 * @param string $html              Rendered HTML.
	 * @param string $template_filename Template filename.
	 * @return string
	 */
	public static function prepare_template( $html, $template_filename ) {
		if ( 'admin-dashboard.html' === $template_filename ) {
			$html = self::inject_dashboard( $html );
		}

		if ( 'admin-members.html' === $template_filename ) {
			$html = self::inject_members( $html );
		}

		if ( 'admin-subscriptions.html' === $template_filename ) {
			$html = self::inject_subscriptions( $html );
		}

		if ( 'admin-profile.html' === $template_filename ) {
			$html = self::inject_profile( $html );
		}

		if ( self::is_admin_template( $template_filename ) ) {
			if ( false === strpos( $html, 'data-doa-admin-page="1"' ) ) {
				$html = str_replace(
					'<div class="dro-dashboard-wrap">',
					'<div class="dro-dashboard-wrap" data-doa-admin-page="1">',
					$html
				);
			}

			$html = self::strip_demo_content( $html );
			$html = self::inject_admin_header_profile( $html );
		}

		return $html;
	}

	/**
	 * Remove static demo rows/items so real AJAX data does not flash placeholder content.
	 *
	 * @param string $html Template HTML.
	 * @return string
	 */
	private static function strip_demo_content( $html ) {
		$targets = array(
			'dro-admin-videos-list',
			'dro-admin-members-list',
			'dro-admin-comments-list',
			'dro-admin-subscriptions-list',
			'dro-admin-recent-members',
			'dro-admin-recent-payments',
		);

		foreach ( $targets as $id ) {
			$html = preg_replace(
				'/(<tbody[^>]*id="' . preg_quote( $id, '/' ) . '"[^>]*>)(.*?)(<\/tbody>)/is',
				'$1$3',
				$html,
				1
			);
		}

		$html = preg_replace(
			'/(<div class="dro-notify-dropdown-body"[^>]*>)(.*?)(<\/div>\s*<div class="dro-notify-dropdown-foot">)/is',
			'$1<p class="doa-admin-loading-note">Loading alerts...</p>$3',
			$html,
			1
		);

		$html = preg_replace(
			'/(<div class="row dro-library-grid" id="dro-library-grid">)(.*?)(<\/div>\s*(?:<!--|<div class="dro-library-empty"))/is',
			'$1<div class="col-12 doa-content-loading"><p class="doa-admin-loading-note">Loading videos...</p></div>$3',
			$html,
			1
		);

		$html = preg_replace(
			'/(<div class="dro-stat-num"[^>]*>)[^<]*(<\/div>)/',
			'$1—$2',
			$html
		);

		$html = preg_replace(
			'/(<div class="dro-stat-trend[^"]*"[^>]*>)[^<]*(?:<[^>]+>[^<]*<\/[^>]+>)?[^<]*(<\/div>)/',
			'$1&nbsp;$2',
			$html
		);

		$html = preg_replace(
			'/(<span class="dro-topbar-notify-badge">)[^<]*(<\/span>)/',
			'$1$2',
			$html
		);

		$html = preg_replace(
			'/(<span class="dro-notify-dropdown-count">)[^<]*(<\/span>)/',
			'$1$2',
			$html
		);

		$html = preg_replace(
			'/(<span class="dro-sidebar-count">)[^<]*(<\/span>)/',
			'$1$2',
			$html
		);

		return $html;
	}

	/**
	 * Inject logged-in admin name and avatar into the topbar on every admin page.
	 *
	 * @param string $html Template HTML.
	 * @return string
	 */
	private static function inject_admin_header_profile( $html ) {
		if ( ! current_user_can( DOA_ADMIN_CAPABILITY ) || false === strpos( $html, 'id="dro-admin-topbar-avatar"' ) ) {
			return $html;
		}

		$data  = DOA_Admin_Profile::get_data();
		$admin = $data['admin'] ?? array();

		if ( empty( $admin ) ) {
			return $html;
		}

		$name     = $admin['full_name'] ? $admin['full_name'] : ( $admin['email'] ?? '' );
		$initials = $admin['initials'] ?? doa_get_initials( $name );

		$html = preg_replace(
			'/(<span class="dro-topbar-name[^"]*"[^>]*id="dro-admin-topbar-name"[^>]*>)[^<]*(<\/span>)/',
			'$1' . esc_html( $name ) . '$2',
			$html,
			1
		);

		if ( ! empty( $admin['avatar'] ) ) {
			$avatar_html = '<img class="dro-avatar-img" src="' . esc_url( $admin['avatar'] ) . '" alt="">';

			$html = preg_replace(
				'/(<span class="dro-topbar-avatar[^"]*"[^>]*id="dro-admin-topbar-avatar"[^>]*>)[^<]*(<\/span>)/',
				'$1' . $avatar_html . '$2',
				$html,
				1
			);

			$html = str_replace(
				'class="dro-topbar-avatar dro-admin-avatar" id="dro-admin-topbar-avatar"',
				'class="dro-topbar-avatar dro-admin-avatar has-photo" id="dro-admin-topbar-avatar"',
				$html
			);
		} else {
			$html = preg_replace(
				'/(<span class="dro-topbar-avatar[^"]*"[^>]*id="dro-admin-topbar-avatar"[^>]*>)[^<]*(<\/span>)/',
				'$1' . esc_html( $initials ) . '$2',
				$html,
				1
			);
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
	 * Inject dashboard markers and analytics panel.
	 *
	 * @param string $html Template HTML.
	 * @return string
	 */
	private static function inject_dashboard( $html ) {
		$html = str_replace(
			'<main class="dro-dashboard-main">',
			'<main class="dro-dashboard-main" data-doa-admin-dashboard="1">',
			$html
		);

		$html = str_replace(
			'<div class="row dro-stats-row">',
			'<div class="row dro-stats-row" id="dro-admin-dashboard-stats">',
			$html
		);

		$extra_stats = '<div class="col-xl-3 col-md-6 col-sm-6 col-12" data-doa-stat="new_members">' .
			'<div class="dro-stat-card">' .
				'<div class="dro-stat-icon-wrap"><i class="fas fa-user-plus dro-stat-icon-inner"></i></div>' .
				'<div class="dro-stat-num" data-doa-stat-value="new_members">0</div>' .
				'<div class="dro-stat-lbl">New Members This Month</div>' .
			'</div>' .
		'</div>' .
		'<div class="col-xl-3 col-md-6 col-sm-6 col-12" data-doa-stat="retention">' .
			'<div class="dro-stat-card">' .
				'<div class="dro-stat-icon-wrap"><i class="fas fa-chart-line dro-stat-icon-inner"></i></div>' .
				'<div class="dro-stat-num" data-doa-stat-value="retention">0%</div>' .
				'<div class="dro-stat-lbl">Retention Rate</div>' .
			'</div>' .
		'</div>';

		$html = str_replace(
			'</div><!-- end dro-stats-row placeholder -->',
			$extra_stats . '</div>',
			$html
		);

		if ( false === strpos( $html, 'data-doa-stat="new_members"' ) ) {
			$html = preg_replace(
				'/(<div class="col-xl-3 col-md-6 col-sm-6 col-12">\s*<div class="dro-stat-card">\s*<div class="dro-stat-icon-wrap"><i class="fas fa-video[^<]*<\/i><\/div>[\s\S]*?<\/div>\s*<\/div>\s*)(<\/div>\s*<div class="dro-admin-panel">)/',
				'$1' . $extra_stats . '$2',
				$html,
				1
			);
		}

		$html = self::replace_first(
			'<tbody>',
			'<tbody id="dro-admin-recent-members">',
			$html
		);

		$html = preg_replace(
			'/(Recent Payments[\s\S]*?<tbody)(>)([\s\S]*?)(<\/tbody>)/',
			'$1 id="dro-admin-recent-payments"$2$4',
			$html,
			1
		);

		$analytics_panel = '<div class="dro-admin-panel dro-admin-analytics-panel" id="dro-admin-analytics-panel" data-doa-analytics="1">' .
			'<div class="dro-admin-analytics-head">' .
				'<h3 class="dro-panel-label"><i class="fas fa-chart-bar mr-2"></i>Academy Analytics</h3>' .
				'<p class="dro-admin-analytics-intro">Live performance across revenue, members, subscriptions and video engagement.</p>' .
			'</div>' .
			'<div class="row dro-admin-analytics-grid">' .
				'<div class="col-lg-6 col-12">' .
					'<div class="dro-admin-analytics-card dro-analytics-revenue">' .
						'<div class="dro-analytics-card-icon"><i class="fas fa-pound-sign"></i></div>' .
						'<div class="dro-analytics-card-body">' .
							'<h4>Revenue</h4>' .
							'<p class="dro-admin-analytics-value" data-doa-analytics="revenue-this">—</p>' .
							'<p class="dro-admin-analytics-sub" data-doa-analytics="revenue-last">Last month: —</p>' .
						'</div>' .
					'</div>' .
					'<div class="dro-admin-analytics-card dro-analytics-members">' .
						'<div class="dro-analytics-card-icon"><i class="fas fa-user-plus"></i></div>' .
						'<div class="dro-analytics-card-body">' .
							'<h4>New Members</h4>' .
							'<p class="dro-admin-analytics-value" data-doa-analytics="members-this">—</p>' .
							'<p class="dro-admin-analytics-sub" data-doa-analytics="members-last">Last month: —</p>' .
						'</div>' .
					'</div>' .
					'<div class="dro-admin-analytics-card dro-analytics-subs">' .
						'<div class="dro-analytics-card-icon"><i class="fas fa-credit-card"></i></div>' .
						'<div class="dro-analytics-card-body">' .
							'<h4>Subscriptions</h4>' .
							'<p class="dro-admin-analytics-value" data-doa-analytics="subs-active">— active</p>' .
							'<p class="dro-admin-analytics-sub" data-doa-analytics="subs-expired">— expired</p>' .
						'</div>' .
					'</div>' .
				'</div>' .
				'<div class="col-lg-6 col-12">' .
					'<div class="dro-admin-analytics-card dro-analytics-rank">' .
						'<h4><i class="fas fa-eye mr-2"></i>Most Watched Videos</h4>' .
						'<ul class="dro-admin-rank-list" id="dro-admin-top-watched"></ul>' .
					'</div>' .
					'<div class="dro-admin-analytics-card dro-analytics-rank">' .
						'<h4><i class="fas fa-comments mr-2"></i>Most Commented Videos</h4>' .
						'<ul class="dro-admin-rank-list" id="dro-admin-top-commented"></ul>' .
					'</div>' .
				'</div>' .
			'</div>' .
		'</div>';

		$html = str_replace(
			'</main>',
			$analytics_panel . '</main>',
			$html
		);

		$html = str_replace(
			'<thead><tr><th>Member</th><th>Amount</th><th>Status</th></tr></thead>',
			'<thead><tr><th>Member</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>',
			$html
		);

		$subscriptions_quick = '<div class="col-lg-4 col-md-6 col-12">' .
			'<a href="admin-subscriptions.html" class="dro-admin-quick-card" data-doa-quick="subscriptions">' .
				'<i class="fas fa-receipt"></i>' .
				'<strong>Subscriptions</strong>' .
				'<span>Manage payments and revenue</span>' .
			'</a>' .
		'</div>';

		$html = str_replace(
			'<div class="col-lg-4 col-md-6 col-12">' .
				'<a href="admin-notifications.html" class="dro-admin-quick-card">',
			$subscriptions_quick .
			'<div class="col-lg-4 col-md-6 col-12">' .
				'<a href="admin-notifications.html" class="dro-admin-quick-card">',
			$html
		);

		return $html;
	}

	/**
	 * Inject members page helpers.
	 *
	 * @param string $html Template HTML.
	 * @return string
	 */
	private static function inject_members( $html ) {
		$html = str_replace(
			'<main class="dro-dashboard-main">',
			'<main class="dro-dashboard-main" data-doa-admin-members="1">',
			$html
		);

		$html = str_replace(
			'data-member-filter="pending">Pending</button>',
			'data-member-filter="expired">Expired</button>',
			$html
		);

		$html = str_replace(
			'<span class="dro-admin-table-count">142 total</span>',
			'<span class="dro-admin-table-count" id="dro-admin-members-count">0 total</span>',
			$html
		);

		$pagination = '<div class="dro-admin-pagination" id="dro-admin-members-pagination" hidden></div>';

		$html = self::replace_first(
			'</section>',
			$pagination . self::get_member_detail_modal() . '</section>',
			$html
		);

		return $html;
	}

	/**
	 * Inject subscriptions page helpers.
	 *
	 * @param string $html Template HTML.
	 * @return string
	 */
	private static function inject_subscriptions( $html ) {
		$html = str_replace(
			'<main class="dro-dashboard-main">',
			'<main class="dro-dashboard-main" data-doa-admin-subscriptions="1">',
			$html
		);

		$html = str_replace(
			'<div class="row dro-stats-row">',
			'<div class="row dro-stats-row" id="dro-admin-subscription-stats">',
			$html
		);

		$toolbar = '<div class="dro-admin-toolbar" id="dro-admin-subscription-toolbar">' .
			'<div class="dro-admin-search-wrap">' .
				'<i class="fas fa-search"></i>' .
				'<input type="search" class="form_control dro-admin-search-input" id="dro-admin-subscription-search" placeholder="Search by member name..." autocomplete="off">' .
			'</div>' .
			'<div class="dro-library-filters dro-admin-filters" id="dro-admin-subscription-filters">' .
				'<button type="button" class="dro-filter-btn active" data-subscription-filter="all">All</button>' .
				'<button type="button" class="dro-filter-btn" data-subscription-filter="active">Active</button>' .
				'<button type="button" class="dro-filter-btn" data-subscription-filter="expired">Expired</button>' .
				'<button type="button" class="dro-filter-btn" data-subscription-filter="cancelled">Cancelled</button>' .
			'</div>' .
			'<button type="button" class="dro-btn dro-btn-export" id="dro-admin-export-subscriptions"><i class="fas fa-file-csv"></i> Export CSV</button>' .
		'</div>';

		$html = str_replace(
			'<span class="dro-admin-table-count">Last 30 days</span>',
			'<span class="dro-admin-table-count" id="dro-admin-subscriptions-count">0 total</span>',
			$html
		);

		$html = self::replace_first(
			'<div class="table-responsive">',
			$toolbar . '<div class="table-responsive">',
			$html
		);

		$html = str_replace(
			'<thead><tr><th>Member</th><th>Plan</th><th>Amount</th><th>Date</th><th>Status</th></tr></thead>',
			'<thead><tr><th>Member</th><th>Plan</th><th>Amount</th><th>Start</th><th>End</th><th>Status</th><th>Actions</th></tr></thead>',
			$html
		);

		$html = preg_replace(
			'/(<section class="dro-admin-panel">[\s\S]*?Transaction History[\s\S]*?<tbody)(>)([\s\S]*?)(<\/tbody>)/',
			'$1 id="dro-admin-subscriptions-list"$2$4',
			$html,
			1
		);

		$pagination = '<div class="dro-admin-pagination" id="dro-admin-subscriptions-pagination" hidden></div>' .
			'<div class="dro-admin-modal" id="dro-admin-payment-history-modal" hidden>' .
				'<div class="dro-admin-modal-dialog">' .
					'<div class="dro-admin-modal-head">' .
						'<h3>Payment History</h3>' .
						'<button type="button" class="dro-admin-modal-close" data-doa-close-modal="payment-history">&times;</button>' .
					'</div>' .
					'<div class="dro-admin-modal-body" id="dro-admin-payment-history-body"></div>' .
				'</div>' .
			'</div>' .
			'<div class="dro-admin-modal" id="dro-admin-extend-subscription-modal" hidden>' .
				'<div class="dro-admin-modal-dialog">' .
					'<div class="dro-admin-modal-head">' .
						'<h3>Extend Subscription</h3>' .
						'<button type="button" class="dro-admin-modal-close" data-doa-close-modal="extend-subscription">&times;</button>' .
					'</div>' .
					'<div class="dro-admin-modal-body">' .
						'<label for="dro-admin-extend-days">Days to add</label>' .
						'<input type="number" min="1" class="form_control" id="dro-admin-extend-days" value="30">' .
						'<button type="button" class="dro-btn dro-btn-primary mt-3" id="dro-admin-extend-confirm">Extend</button>' .
					'</div>' .
				'</div>' .
			'</div>';

		$html = self::replace_first(
			'</section>',
			$pagination . '</section>',
			$html
		);

		return $html;
	}

	/**
	 * Inject admin profile page markers.
	 *
	 * @param string $html Template HTML.
	 * @return string
	 */
	private static function inject_profile( $html ) {
		$html = str_replace(
			'<main class="dro-dashboard-main">',
			'<main class="dro-dashboard-main" data-doa-admin-profile="1">',
			$html
		);

		$html = str_replace(
			'<p class="dro-profile-since"><i class="far fa-calendar-alt"></i> Admin since 1 Jan 2026</p>',
			'<p class="dro-profile-since"><i class="far fa-calendar-alt"></i> <span id="dro-admin-profile-since">—</span></p>',
			$html
		);

		$html = str_replace(
			'<li><span>Role</span><strong>Super Admin</strong></li>' .
			'<li><span>Videos Uploaded</span><strong>48</strong></li>' .
			'<li><span>Members Managed</span><strong>142</strong></li>' .
			'<li><span>Last Login</span><strong>Today</strong></li>',
			'<li><span>Role</span><strong>—</strong></li>' .
			'<li><span>Videos Uploaded</span><strong>—</strong></li>' .
			'<li><span>Members Managed</span><strong>—</strong></li>' .
			'<li><span>Last Login</span><strong>—</strong></li>',
			$html
		);

		$html = str_replace(
			'value="Dr Organics Admin"',
			'value=""',
			$html
		);

		$html = str_replace(
			'value="admin@drorganics.co.uk"',
			'value=""',
			$html
		);

		return $html;
	}

	/**
	 * Replace the first occurrence only (PHP 8+ compatible).
	 *
	 * @param string $search  Search string.
	 * @param string $replace Replacement string.
	 * @param string $subject Subject string.
	 * @return string
	 */
	private static function replace_first( $search, $replace, $subject ) {
		$count = 1;

		return str_replace( $search, $replace, $subject, $count );
	}

	/**
	 * Member detail modal markup.
	 *
	 * @return string
	 */
	private static function get_member_detail_modal() {
		return '<div class="dro-admin-modal" id="dro-admin-member-detail-modal" hidden>' .
			'<div class="dro-admin-modal-backdrop" data-doa-close-modal="member-detail"></div>' .
			'<div class="dro-admin-modal-dialog dro-admin-modal-lg">' .
				'<div class="dro-admin-modal-head">' .
					'<h3 id="dro-admin-member-detail-title">Member Details</h3>' .
					'<button type="button" class="dro-admin-modal-close" data-doa-close-modal="member-detail">&times;</button>' .
				'</div>' .
				'<div class="dro-admin-modal-body" id="dro-admin-member-detail-body"></div>' .
			'</div>' .
		'</div>';
	}
}
