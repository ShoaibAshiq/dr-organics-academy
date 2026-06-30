<?php
/**
 * Enqueue styles and scripts.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Assets
 */
class DOA_Assets {

	/**
	 * Register hooks.
	 */
	public function doa_init() {
		add_action( 'wp_enqueue_scripts', array( $this, 'doa_enqueue_assets' ), 20 );
		add_action( 'wp_head', array( $this, 'doa_print_fontawesome_link' ), 99 );
		add_action( 'wp_head', array( $this, 'doa_print_fontawesome_font_faces' ), 100 );
		add_filter( 'body_class', array( $this, 'doa_filter_body_class' ) );
	}

	/**
	 * Enqueue frontend assets on academy pages only.
	 */
	public function doa_enqueue_assets() {
		if ( ! $this->doa_should_load_academy_assets() ) {
			return;
		}

		$version = DOA_VERSION;

		wp_enqueue_style(
			'doa-google-fonts',
			'https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Roboto:wght@400;500;700&display=swap',
			array(),
			$version
		);

		wp_enqueue_style(
			'doa-bootstrap',
			doa_asset_url( 'css/bootstrap.min.css' ),
			array(),
			$version
		);

		wp_enqueue_style(
			'doa-fontawesome',
			doa_get_fontawesome_css_url(),
			array(),
			$this->doa_get_fontawesome_css_version()
		);

		wp_enqueue_style(
			'doa-default',
			doa_asset_url( 'css/default.css' ),
			array( 'doa-bootstrap' ),
			$version
		);

		wp_enqueue_style(
			'doa-gadden-style',
			doa_asset_url( 'css/style.css' ),
			array( 'doa-default' ),
			$version
		);

		wp_enqueue_style(
			'doa-membership',
			$this->doa_get_membership_css_url(),
			array( 'doa-gadden-style', 'doa-fontawesome' ),
			$this->doa_get_membership_css_version( $version )
		);

		wp_enqueue_style(
			'doa-isolation',
			doa_asset_url( 'css/doa-isolation.css' ),
			array( 'doa-membership' ),
			$this->doa_get_isolation_css_version( $version )
		);

		wp_enqueue_script( 'jquery' );

		wp_enqueue_script(
			'doa-popper',
			doa_asset_url( 'js/popper.min.js' ),
			array( 'jquery' ),
			$version,
			true
		);

		wp_enqueue_script(
			'doa-bootstrap',
			doa_asset_url( 'js/bootstrap.min.js' ),
			array( 'jquery', 'doa-popper' ),
			$version,
			true
		);

		wp_enqueue_script(
			'doa-plugins',
			doa_asset_url( 'js/plugins.js' ),
			array( 'jquery' ),
			$version,
			true
		);

		wp_enqueue_script(
			'doa-membership',
			doa_asset_url( doa_asset_path( 'js/membership.js' ) ),
			array( 'jquery', 'doa-bootstrap', 'doa-plugins' ),
			$version,
			true
		);

		wp_enqueue_script(
			'doa-auth',
			doa_asset_url( doa_asset_path( 'js/doa-auth.js' ) ),
			array( 'jquery', 'doa-membership' ),
			$version,
			true
		);

		wp_localize_script(
			'doa-auth',
			'doaAcademy',
			array(
				'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
				'homeUrl'       => home_url( '/' ),
				'pageUrls'      => $this->doa_get_page_urls_for_js(),
				'pageKey'       => doa_get_current_page_key(),
				'isLoggedIn'    => is_user_logged_in(),
				'bunnyEnabled'  => DOA_Bunny::is_configured(),
				'bunnyVerified' => DOA_Bunny::is_connection_verified(),
				'fakePayments'  => doa_fake_payments_enabled(),
				'squarePayments' => array(
					'enabled'       => DOA_Square::is_payments_ready(),
					'applicationId' => doa_get_square_application_id(),
					'locationId'    => doa_get_square_location_id(),
					'environment'   => doa_get_square_environment(),
					'scriptUrl'     => DOA_Square::is_payments_ready() ? DOA_Square::get_web_payments_script_url() : '',
					'debug'         => array(
						'paymentsReady'      => DOA_Square::is_payments_ready(),
						'isConfigured'       => DOA_Square::is_configured(),
						'connectionVerified' => DOA_Square::is_connection_verified(),
						'hasApplicationId'   => '' !== doa_get_square_application_id(),
						'hasLocationId'      => '' !== doa_get_square_location_id(),
						'hasAccessToken'     => '' !== doa_get_square_api_key(),
						'isLoggedIn'         => is_user_logged_in(),
					),
				),
				'redirects'     => array(
					'dashboard' => doa_page_url( 'dashboard' ),
					'login'     => doa_page_url( 'login' ),
				),
				'accessState'   => DOA_Access_Control::get_access_state(),
				'nonces'        => $this->doa_get_frontend_nonces(),
			)
		);

		if ( $this->doa_should_enqueue_member_script() ) {
			wp_enqueue_script(
				'doa-member',
				doa_asset_url( doa_asset_path( 'js/doa-member.js' ) ),
				array( 'jquery', 'doa-auth' ),
				$version,
				true
			);
		}

		if ( $this->doa_should_enqueue_video_script() ) {
			wp_enqueue_script(
				'doa-videos',
				doa_asset_url( doa_asset_path( 'js/doa-videos.js' ) ),
				array( 'jquery', 'doa-auth' ),
				$version,
				true
			);
		}

		if ( $this->doa_should_enqueue_comment_script() ) {
			wp_enqueue_script(
				'doa-comments',
				doa_asset_url( doa_asset_path( 'js/doa-comments.js' ) ),
				array( 'jquery', 'doa-auth' ),
				$version,
				true
			);
		}

		if ( $this->doa_should_enqueue_admin_video_script() ) {
			wp_enqueue_script(
				'doa-admin-videos',
				doa_asset_url( doa_asset_path( 'js/doa-admin-videos.js' ) ),
				array( 'jquery', 'doa-auth' ),
				$version,
				true
			);
		}

		if ( $this->doa_should_enqueue_admin_comment_script() ) {
			wp_enqueue_script(
				'doa-admin-comments',
				doa_asset_url( doa_asset_path( 'js/doa-admin-comments.js' ) ),
				array( 'jquery', 'doa-auth' ),
				$version,
				true
			);
		}

		if ( $this->doa_should_enqueue_admin_badge_script() ) {
			wp_enqueue_script(
				'doa-admin-header',
				doa_asset_url( doa_asset_path( 'js/doa-admin-header.js' ) ),
				array( 'jquery' ),
				$version,
				true
			);

			wp_enqueue_script(
				'doa-admin-badges',
				doa_asset_url( doa_asset_path( 'js/doa-admin-badges.js' ) ),
				array( 'jquery', 'doa-auth', 'doa-admin-header' ),
				$version,
				true
			);
		}

		if ( $this->doa_should_enqueue_notification_badge_script() ) {
			wp_enqueue_script(
				'doa-notification-badges',
				doa_asset_url( doa_asset_path( 'js/doa-notification-badges.js' ) ),
				array( 'jquery', 'doa-auth' ),
				$version,
				true
			);
		}

		if ( $this->doa_should_enqueue_notification_script() ) {
			wp_enqueue_script(
				'doa-notifications',
				doa_asset_url( doa_asset_path( 'js/doa-notifications.js' ) ),
				array( 'jquery', 'doa-auth' ),
				$version,
				true
			);
		}

		if ( $this->doa_should_enqueue_admin_notification_script() ) {
			wp_enqueue_script(
				'doa-admin-notifications',
				doa_asset_url( doa_asset_path( 'js/doa-admin-notifications.js' ) ),
				array( 'jquery', 'doa-auth' ),
				$version,
				true
			);
		}

		if ( $this->doa_should_enqueue_admin_dashboard_script() ) {
			wp_enqueue_script(
				'doa-admin-dashboard',
				doa_asset_url( doa_asset_path( 'js/doa-admin-dashboard.js' ) ),
				array( 'jquery', 'doa-auth' ),
				$version,
				true
			);
		}

		if ( $this->doa_should_enqueue_admin_members_script() ) {
			wp_enqueue_script(
				'doa-admin-members',
				doa_asset_url( doa_asset_path( 'js/doa-admin-members.js' ) ),
				array( 'jquery', 'doa-auth' ),
				$version,
				true
			);
		}

		if ( $this->doa_should_enqueue_admin_subscriptions_script() ) {
			wp_enqueue_script(
				'doa-admin-subscriptions',
				doa_asset_url( doa_asset_path( 'js/doa-admin-subscriptions.js' ) ),
				array( 'jquery', 'doa-auth' ),
				$version,
				true
			);
		}

		if ( $this->doa_should_enqueue_admin_profile_script() ) {
			wp_enqueue_script(
				'doa-admin-profile',
				doa_asset_url( doa_asset_path( 'js/doa-admin-profile.js' ) ),
				array( 'jquery', 'doa-auth' ),
				$version,
				true
			);
		}

		if ( $this->doa_should_enqueue_subscription_script() ) {
			if ( DOA_Square::is_payments_ready() ) {
				wp_enqueue_script(
					'square-web-payments',
					DOA_Square::get_web_payments_script_url(),
					array(),
					null,
					true
				);
			}

			$subscription_deps = array( 'jquery', 'doa-bootstrap', 'doa-auth' );

			if ( DOA_Square::is_payments_ready() ) {
				$subscription_deps[] = 'square-web-payments';
			}

			wp_enqueue_script(
				'doa-subscription',
				doa_asset_url( doa_asset_path( 'js/doa-subscription.js' ) ),
				$subscription_deps,
				$version,
				true
			);
		}
	}

	/**
	 * Add body classes on academy pages.
	 *
	 * @param array $classes Body classes.
	 * @return array
	 */
	public function doa_filter_body_class( $classes ) {
		if ( ! doa_is_academy_page() ) {
			return $classes;
		}

		$classes[] = 'doa-academy-page';
		$classes[] = 'droa-academy-page';

		$post = get_queried_object();
		if ( $post instanceof WP_Post ) {
			$key = get_post_meta( $post->ID, DOA_META_PAGE_KEY, true );
			if ( $key ) {
				$classes[] = 'doa-page-' . sanitize_html_class( $key );
			}
		}

		return $classes;
	}

	/**
	 * Check if current post content includes an academy shortcode.
	 *
	 * @return bool
	 */
	private function doa_has_academy_shortcode() {
		if ( ! is_singular() ) {
			return false;
		}

		$post = get_post();
		if ( ! $post ) {
			return false;
		}

		foreach ( DOA_Pages_Registry::doa_get_pages() as $page ) {
			if ( has_shortcode( $post->post_content, $page['shortcode'] ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Page URLs for optional JS usage.
	 *
	 * @return array<string, string>
	 */
	private function doa_get_page_urls_for_js() {
		$urls = array();

		foreach ( DOA_Pages_Registry::doa_get_pages() as $key => $page ) {
			$urls[ $key ] = doa_page_url( $key );
		}

		return $urls;
	}

	/**
	 * Whether the member dashboard script should load.
	 *
	 * @return bool
	 */
	private function doa_should_enqueue_member_script() {
		if ( ! is_user_logged_in() ) {
			return false;
		}

		$page_key = doa_get_current_page_key();

		if ( ! $page_key || 0 === strpos( $page_key, 'admin_' ) ) {
			return false;
		}

		return doa_is_academy_page();
	}

	/**
	 * Whether member video scripts should load.
	 *
	 * @return bool
	 */
	private function doa_should_enqueue_video_script() {
		if ( ! is_user_logged_in() ) {
			return false;
		}

		$page_key = doa_get_current_page_key();

		return in_array( $page_key, array( 'video_library', 'single_video', 'admin_video_library', 'admin_single_video' ), true );
	}

	/**
	 * Whether member comment scripts should load.
	 *
	 * @return bool
	 */
	private function doa_should_enqueue_comment_script() {
		if ( ! is_user_logged_in() ) {
			return false;
		}

		return 'single_video' === doa_get_current_page_key();
	}

	/**
	 * Whether admin video scripts should load.
	 *
	 * @return bool
	 */
	private function doa_should_enqueue_admin_video_script() {
		if ( ! current_user_can( DOA_ADMIN_CAPABILITY ) ) {
			return false;
		}

		$page_key = doa_get_current_page_key();

		return in_array( $page_key, array( 'admin_upload_video', 'admin_videos' ), true );
	}

	/**
	 * Whether admin comment scripts should load.
	 *
	 * @return bool
	 */
	private function doa_should_enqueue_admin_comment_script() {
		if ( ! current_user_can( DOA_ADMIN_CAPABILITY ) ) {
			return false;
		}

		return 'admin_comments' === doa_get_current_page_key();
	}

	/**
	 * Whether admin badge script should load on admin pages.
	 *
	 * @return bool
	 */
	private function doa_should_enqueue_admin_badge_script() {
		if ( ! current_user_can( DOA_ADMIN_CAPABILITY ) ) {
			return false;
		}

		$page_key = doa_get_current_page_key();

		return 0 === strpos( $page_key, 'admin_' );
	}

	/**
	 * Whether member notification badge polling should load.
	 *
	 * @return bool
	 */
	private function doa_should_enqueue_notification_badge_script() {
		if ( ! is_user_logged_in() || ! doa_get_current_member() ) {
			return false;
		}

		$page_key = doa_get_current_page_key();

		if ( $page_key && 0 === strpos( $page_key, 'admin_' ) ) {
			return false;
		}

		return doa_is_academy_page() || $this->doa_has_academy_shortcode();
	}

	/**
	 * Whether member notifications page script should load.
	 *
	 * @return bool
	 */
	private function doa_should_enqueue_notification_script() {
		if ( ! is_user_logged_in() ) {
			return false;
		}

		return 'notifications' === doa_get_current_page_key();
	}

	/**
	 * Whether admin notifications script should load.
	 *
	 * @return bool
	 */
	private function doa_should_enqueue_admin_notification_script() {
		if ( ! current_user_can( DOA_ADMIN_CAPABILITY ) ) {
			return false;
		}

		return 'admin_notifications' === doa_get_current_page_key();
	}

	/**
	 * Whether admin dashboard script should load.
	 *
	 * @return bool
	 */
	private function doa_should_enqueue_admin_dashboard_script() {
		if ( ! current_user_can( DOA_ADMIN_CAPABILITY ) ) {
			return false;
		}

		return 'admin_dashboard' === doa_get_current_page_key();
	}

	/**
	 * Whether admin members script should load.
	 *
	 * @return bool
	 */
	private function doa_should_enqueue_admin_members_script() {
		if ( ! current_user_can( DOA_ADMIN_CAPABILITY ) ) {
			return false;
		}

		return 'admin_members' === doa_get_current_page_key();
	}

	/**
	 * Whether admin subscriptions script should load.
	 *
	 * @return bool
	 */
	private function doa_should_enqueue_admin_subscriptions_script() {
		if ( ! current_user_can( DOA_ADMIN_CAPABILITY ) ) {
			return false;
		}

		return 'admin_subscriptions' === doa_get_current_page_key();
	}

	/**
	 * Whether subscription checkout script should load.
	 *
	 * @return bool
	 */
	private function doa_should_enqueue_subscription_script() {
		if ( 'subscription' === doa_get_current_page_key() ) {
			return true;
		}

		if ( ! is_singular( 'page' ) ) {
			return false;
		}

		$post = get_queried_object();
		if ( ! $post instanceof WP_Post ) {
			return false;
		}

		return has_shortcode( (string) $post->post_content, 'doa_subscription' );
	}

	/**
	 * Whether admin profile script should load.
	 *
	 * @return bool
	 */
	private function doa_should_enqueue_admin_profile_script() {
		if ( ! current_user_can( DOA_ADMIN_CAPABILITY ) ) {
			return false;
		}

		return 'admin_profile' === doa_get_current_page_key();
	}

	/**
	 * Frontend AJAX nonces.
	 *
	 * @return array<string, string>
	 */
	private function doa_get_frontend_nonces() {
		$nonces = array();

		if ( is_user_logged_in() ) {
			$nonces['logout']         = wp_create_nonce( 'doa_logout' );
			$nonces['dashboard']      = wp_create_nonce( 'doa_get_dashboard' );
			$nonces['member_header']  = wp_create_nonce( 'doa_get_member_header' );
			$nonces['profile']        = wp_create_nonce( 'doa_get_profile' );
			$nonces['update_profile'] = wp_create_nonce( 'doa_update_profile' );
			$nonces['fake_payment']      = wp_create_nonce( 'doa_process_fake_payment' );
			$nonces['square_payment']    = wp_create_nonce( 'doa_process_square_payment' );
			$nonces['pre_warm_checkout'] = wp_create_nonce( 'doa_pre_warm_checkout' );
			$nonces['video_library']  = wp_create_nonce( 'doa_get_video_library' );
			$nonces['single_video']   = wp_create_nonce( 'doa_get_single_video' );
			$nonces['track_view']     = wp_create_nonce( 'doa_track_video_view' );
			$nonces['toggle_like']    = wp_create_nonce( 'doa_toggle_video_like' );
			$nonces['categories']     = wp_create_nonce( 'doa_get_categories' );
			$nonces['submit_comment'] = wp_create_nonce( 'doa_submit_comment' );
			$nonces['get_comments']   = wp_create_nonce( 'doa_get_video_comments' );
			$nonces['delete_comment'] = wp_create_nonce( 'doa_delete_comment' );
			$nonces['notifications']  = wp_create_nonce( 'doa_get_notifications' );
			$nonces['unread_count']   = wp_create_nonce( 'doa_get_unread_notification_count' );
			$nonces['mark_read']      = wp_create_nonce( 'doa_mark_notification_read' );
			$nonces['mark_all_read']  = wp_create_nonce( 'doa_mark_all_notifications_read' );
			$nonces['delete_notification'] = wp_create_nonce( 'doa_delete_notification' );
		}

		if ( current_user_can( DOA_ADMIN_CAPABILITY ) ) {
			$nonces['admin_videos']        = wp_create_nonce( 'doa_admin_get_videos' );
			$nonces['admin_prepare_upload'] = wp_create_nonce( 'doa_admin_prepare_video_upload' );
			$nonces['admin_upload_video']   = wp_create_nonce( 'doa_admin_upload_video_file' );
			$nonces['admin_finalize_upload'] = wp_create_nonce( 'doa_admin_finalize_video_upload' );
			$nonces['admin_update_video']  = wp_create_nonce( 'doa_admin_update_video' );
			$nonces['admin_delete_video']  = wp_create_nonce( 'doa_admin_delete_video' );
			$nonces['admin_toggle_status'] = wp_create_nonce( 'doa_admin_toggle_video_status' );
			$nonces['admin_categories']    = wp_create_nonce( 'doa_admin_get_categories' );
			$nonces['admin_create_category'] = wp_create_nonce( 'doa_admin_create_category' );
			$nonces['admin_delete_category'] = wp_create_nonce( 'doa_admin_delete_category' );
			$nonces['admin_video_comments']  = wp_create_nonce( 'doa_admin_get_video_comments' );
			$nonces['admin_single_video']    = wp_create_nonce( 'doa_admin_get_single_video' );
			$nonces['admin_comments']      = wp_create_nonce( 'doa_admin_get_comments' );
			$nonces['admin_approve_comment'] = wp_create_nonce( 'doa_admin_approve_comment' );
			$nonces['admin_reject_comment'] = wp_create_nonce( 'doa_admin_reject_comment' );
			$nonces['admin_delete_comment'] = wp_create_nonce( 'doa_admin_delete_comment' );
			$nonces['admin_bulk_comments'] = wp_create_nonce( 'doa_admin_bulk_comments' );
			$nonces['admin_pending_comments'] = wp_create_nonce( 'doa_admin_pending_comment_count' );
			$nonces['admin_comment_filters'] = wp_create_nonce( 'doa_admin_comment_filters' );
			$nonces['admin_send_notification'] = wp_create_nonce( 'doa_admin_send_notification' );
			$nonces['admin_notification_history'] = wp_create_nonce( 'doa_admin_get_notification_history' );
			$nonces['admin_delete_notification'] = wp_create_nonce( 'doa_admin_delete_notification_batch' );
			$nonces['admin_notification_members'] = wp_create_nonce( 'doa_admin_get_notification_members' );
			$nonces['admin_dashboard']            = wp_create_nonce( 'doa_admin_get_dashboard' );
			$nonces['admin_alerts']               = wp_create_nonce( 'doa_admin_get_alerts' );
			$nonces['admin_analytics']            = wp_create_nonce( 'doa_admin_get_analytics' );
			$nonces['admin_members']              = wp_create_nonce( 'doa_admin_get_members' );
			$nonces['admin_get_member']           = wp_create_nonce( 'doa_admin_get_member' );
			$nonces['admin_suspend_member']       = wp_create_nonce( 'doa_admin_suspend_member' );
			$nonces['admin_reactivate_member']    = wp_create_nonce( 'doa_admin_reactivate_member' );
			$nonces['admin_delete_member']        = wp_create_nonce( 'doa_admin_delete_member' );
			$nonces['admin_subscriptions']        = wp_create_nonce( 'doa_admin_get_subscriptions' );
			$nonces['admin_cancel_subscription']  = wp_create_nonce( 'doa_admin_cancel_subscription' );
			$nonces['admin_extend_subscription']  = wp_create_nonce( 'doa_admin_extend_subscription' );
			$nonces['admin_payment_history']      = wp_create_nonce( 'doa_admin_member_payment_history' );
			$nonces['admin_export_subscriptions'] = wp_create_nonce( 'doa_admin_export_subscriptions' );
			$nonces['admin_subscription_stats']   = wp_create_nonce( 'doa_admin_subscription_page_stats' );
			$nonces['admin_profile']              = wp_create_nonce( 'doa_admin_get_profile' );
			$nonces['admin_update_profile']       = wp_create_nonce( 'doa_admin_update_profile' );
		}

		return $nonces;
	}

	/**
	 * Cache-busting version for membership.css (includes color-replace settings).
	 *
	 * @param string $default_version Plugin version.
	 * @return string
	 */
	private function doa_get_membership_css_version( $default_version ) {
		$css_path = DOA_PLUGIN_DIR . 'assets/css/membership.css';
		$version  = $default_version;

		if ( file_exists( $css_path ) ) {
			$version .= '.' . (string) filemtime( $css_path );
		}

		return $version;
	}

	/**
	 * Cache-busting version for doa-isolation.css.
	 *
	 * @param string $default_version Plugin version.
	 * @return string
	 */
	private function doa_get_isolation_css_version( $default_version ) {
		$css_path = DOA_PLUGIN_DIR . 'assets/css/doa-isolation.css';
		$version  = $default_version;

		if ( file_exists( $css_path ) ) {
			$version .= '.' . (string) filemtime( $css_path );
		}

		return $version;
	}

	/**
	 * Resolve membership.css URL (static file or branded AJAX endpoint).
	 *
	 * @return string
	 */
	private function doa_get_membership_css_url() {
		return DOA_Branding::get_membership_css_url();
	}

	/**
	 * Cache-busting version for the bundled Font Awesome stylesheet.
	 *
	 * @return string
	 */
	private function doa_get_fontawesome_css_version() {
		$css_path = DOA_PLUGIN_DIR . 'assets/vendor/fontawesome-free/css/all.min.css';

		if ( file_exists( $css_path ) ) {
			return (string) filemtime( $css_path );
		}

		return DOA_VERSION;
	}

	/**
	 * Ensure Font Awesome is linked even if another plugin dequeues styles.
	 */
	public function doa_print_fontawesome_link() {
		if ( ! $this->doa_should_load_academy_assets() ) {
			return;
		}

		printf(
			'<link rel="stylesheet" id="doa-fontawesome-bundle-css" href="%s" media="all" />' . "\n",
			esc_url( doa_get_fontawesome_css_url() )
		);
	}

	/**
	 * Print @font-face rules with absolute URLs and icon overrides.
	 *
	 * Relative webfont paths can fail on some installs; this guarantees glyphs load.
	 */
	public function doa_print_fontawesome_font_faces() {
		if ( ! $this->doa_should_load_academy_assets() ) {
			return;
		}

		$fonts_url = trailingslashit( doa_get_fontawesome_webfonts_url() );
		$solid     = esc_url( $fonts_url . 'fa-solid-900.woff2' );
		$regular   = esc_url( $fonts_url . 'fa-regular-400.woff2' );
		$brands    = esc_url( $fonts_url . 'fa-brands-400.woff2' );

		printf(
			'<link rel="preload" href="%1$s" as="font" type="font/woff2" crossorigin />' . "\n" .
			'<style id="doa-fontawesome-faces-css">' .
			'@font-face{font-family:"Font Awesome 5 Free";font-style:normal;font-weight:900;font-display:block;src:url("%1$s") format("woff2");}' .
			'@font-face{font-family:"Font Awesome 5 Free";font-style:normal;font-weight:400;font-display:block;src:url("%2$s") format("woff2");}' .
			'@font-face{font-family:"Font Awesome 5 Brands";font-style:normal;font-weight:400;font-display:block;src:url("%3$s") format("woff2");}' .
			'.doa-app .fas,.doa-app .far,.doa-app .fab,.doa-app i.fas,.doa-app i.far,.doa-app i.fab,.doa-app i.fa,.doa-app [class*=" fa-"]{font-style:normal;font-variant:normal;text-rendering:auto;}' .
			'.doa-app .fas,.doa-app i.fas,.doa-app i.fa,.doa-app .fas::before,.doa-app i.fas::before,.doa-app i.fa::before{font-family:"Font Awesome 5 Free"!important;font-weight:900!important;}' .
			'.doa-app .far,.doa-app i.far,.doa-app .far::before,.doa-app i.far::before{font-family:"Font Awesome 5 Free"!important;font-weight:400!important;}' .
			'.doa-app .fab,.doa-app i.fab,.doa-app .fab::before,.doa-app i.fab::before{font-family:"Font Awesome 5 Brands"!important;font-weight:400!important;}' .
			'</style>' . "\n",
			$solid,
			$regular,
			$brands
		);
	}

	/**
	 * Whether academy frontend assets should load on the current request.
	 *
	 * @return bool
	 */
	private function doa_should_load_academy_assets() {
		if ( ! doa_is_academy_page() && ! $this->doa_has_academy_shortcode() ) {
			return false;
		}

		return (bool) apply_filters( 'doa_should_enqueue_assets', true );
	}
}
