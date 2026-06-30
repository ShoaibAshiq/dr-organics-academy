<?php
/**
 * Academy page access control and redirects.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Access_Control
 */
class DOA_Access_Control {

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'enforce_page_access' ), 9 );
		add_filter( 'doa_rendered_template', array( __CLASS__, 'maybe_inject_access_notice' ), 20, 2 );
	}

	/**
	 * Pages only for guests (not logged in).
	 *
	 * @return string[]
	 */
	public static function get_guest_only_page_keys() {
		return array(
			'login',
			'register',
			'forgot_password',
		);
	}

	/**
	 * Pages requiring an active member with active subscription.
	 *
	 * @return string[]
	 */
	public static function get_member_subscription_page_keys() {
		return array(
			'dashboard',
			'video_library',
			'single_video',
			'notifications',
			'profile',
		);
	}

	/**
	 * Pages restricted to site administrators.
	 *
	 * @return string[]
	 */
	public static function get_admin_only_page_keys() {
		return array(
			'admin_dashboard',
			'admin_upload_video',
			'admin_videos',
			'admin_members',
			'admin_subscriptions',
			'admin_notifications',
			'admin_video_library',
			'admin_single_video',
			'admin_comments',
			'admin_profile',
		);
	}

	/**
	 * Pages accessible without login.
	 *
	 * @return string[]
	 */
	public static function get_public_page_keys() {
		return array(
			'subscription',
			'privacy',
			'terms',
		);
	}

	/**
	 * Pages accessible while logged in without an active subscription.
	 *
	 * @return string[]
	 */
	public static function get_subscription_exempt_page_keys() {
		return array_merge(
			self::get_public_page_keys(),
			array(
				'subscription_manage',
				'reset_password',
			)
		);
	}

	/**
	 * Pages accessible to suspended members.
	 *
	 * @return string[]
	 */
	public static function get_suspended_allowed_page_keys() {
		return array(
			'subscription',
			'privacy',
			'terms',
		);
	}

	/**
	 * Enforce access rules on academy pages.
	 */
	public static function enforce_page_access() {
		if ( ! doa_is_academy_page() ) {
			return;
		}

		$page_key = doa_get_current_page_key();

		if ( '' === $page_key ) {
			return;
		}

		if ( self::is_admin_only_page( $page_key ) ) {
			self::guard_admin_page();
			return;
		}

		if ( is_user_logged_in() ) {
			self::guard_logged_in_user( $page_key );
			return;
		}

		self::guard_guest_user( $page_key );
	}

	/**
	 * Rules for guests (not logged in).
	 *
	 * @param string $page_key Current page registry key.
	 */
	private static function guard_guest_user( $page_key ) {
		$allowed = array_merge(
			self::get_guest_only_page_keys(),
			self::get_public_page_keys(),
			array( 'reset_password' )
		);

		if ( in_array( $page_key, $allowed, true ) ) {
			return;
		}

		self::redirect_to( 'login' );
	}

	/**
	 * Rules for logged-in users.
	 *
	 * @param string $page_key Current page registry key.
	 */
	private static function guard_logged_in_user( $page_key ) {
		if ( current_user_can( DOA_ADMIN_CAPABILITY ) && self::is_admin_only_page( $page_key ) ) {
			return;
		}

		if ( in_array( $page_key, self::get_guest_only_page_keys(), true ) ) {
			if ( current_user_can( DOA_ADMIN_CAPABILITY ) ) {
				self::redirect_to( 'admin_dashboard' );
			}

			self::redirect_to( 'dashboard' );
		}

		if ( 'reset_password' === $page_key ) {
			self::redirect_to( 'dashboard' );
		}

		$member = doa_get_current_member();

		if ( ! $member ) {
			if ( current_user_can( DOA_ADMIN_CAPABILITY ) ) {
				self::redirect_to( 'admin_dashboard' );
			}

			wp_logout();
			self::redirect_to( 'login' );
		}

		if ( DOA_Members::is_suspended( $member ) ) {
			self::guard_suspended_member( $page_key );
			return;
		}

		if ( ! DOA_Members::is_active( $member ) ) {
			self::redirect_to_subscription();
		}

		if ( self::requires_active_subscription( $page_key ) && ! DOA_Subscriptions::has_active_subscription( (int) $member->id ) ) {
			self::redirect_to_subscription();
		}
	}

	/**
	 * Rules for suspended members.
	 *
	 * @param string $page_key Current page registry key.
	 */
	private static function guard_suspended_member( $page_key ) {
		if ( self::is_suspended_notice_request() ) {
			return;
		}

		if ( in_array( $page_key, self::get_suspended_allowed_page_keys(), true ) ) {
			return;
		}

		self::redirect_to_suspended_notice();
	}

	/**
	 * Restrict admin pages to administrators.
	 */
	private static function guard_admin_page() {
		if ( current_user_can( DOA_ADMIN_CAPABILITY ) ) {
			return;
		}

		if ( is_user_logged_in() ) {
			self::redirect_to( 'dashboard' );
		}

		self::redirect_to( 'login' );
	}

	/**
	 * Whether a page requires an active subscription.
	 *
	 * @param string $page_key Page registry key.
	 * @return bool
	 */
	public static function requires_active_subscription( $page_key ) {
		return in_array( $page_key, self::get_member_subscription_page_keys(), true );
	}

	/**
	 * Whether a page requires login.
	 *
	 * @param string $page_key Page registry key.
	 * @return bool
	 */
	public static function requires_member_login( $page_key ) {
		if ( in_array( $page_key, self::get_public_page_keys(), true ) ) {
			return false;
		}

		if ( in_array( $page_key, self::get_guest_only_page_keys(), true ) ) {
			return false;
		}

		if ( self::is_admin_only_page( $page_key ) ) {
			return false;
		}

		return true;
	}

	/**
	 * Whether a page is admin-only.
	 *
	 * @param string $page_key Page registry key.
	 * @return bool
	 */
	public static function is_admin_only_page( $page_key ) {
		if ( in_array( $page_key, self::get_admin_only_page_keys(), true ) ) {
			return true;
		}

		$pages = DOA_Pages_Registry::doa_get_pages();

		return isset( $pages[ $page_key ] ) && 'admin' === $pages[ $page_key ]['group'];
	}

	/**
	 * Whether the current request is the suspended notice destination.
	 *
	 * @return bool
	 */
	public static function is_suspended_notice_request() {
		$notice = isset( $_GET['doa_notice'] ) ? sanitize_key( wp_unslash( $_GET['doa_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		return 'suspended' === $notice && self::is_current_page_key( 'subscription' );
	}

	/**
	 * Whether the current request targets a page key.
	 *
	 * @param string $page_key Page registry key.
	 * @return bool
	 */
	public static function is_current_page_key( $page_key ) {
		return doa_get_current_page_key() === $page_key;
	}

	/**
	 * URL for suspended account notice.
	 *
	 * @return string
	 */
	public static function get_suspended_notice_url() {
		$url = add_query_arg(
			'doa_notice',
			'suspended',
			doa_page_url( 'subscription' )
		);

		/**
		 * Filter the suspended member notice URL.
		 *
		 * @param string $url Suspended notice URL.
		 */
		return apply_filters( 'doa_suspended_notice_url', $url );
	}

	/**
	 * URL for expired subscription payment page.
	 *
	 * @return string
	 */
	public static function get_subscription_url() {
		/**
		 * Filter the expired subscription redirect URL.
		 *
		 * @param string $url Subscription page URL.
		 */
		return apply_filters( 'doa_subscription_redirect_url', doa_page_url( 'subscription' ) );
	}

	/**
	 * Redirect to a registry page by key.
	 *
	 * @param string $page_key Page registry key.
	 */
	private static function redirect_to( $page_key ) {
		$url = doa_page_url( $page_key );

		if ( ! $url ) {
			return;
		}

		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Redirect to the subscription payment page.
	 */
	private static function redirect_to_subscription() {
		wp_safe_redirect( self::get_subscription_url() );
		exit;
	}

	/**
	 * Redirect to the suspended account notice page.
	 */
	private static function redirect_to_suspended_notice() {
		wp_safe_redirect( self::get_suspended_notice_url() );
		exit;
	}

	/**
	 * Inject suspended notice markup when required.
	 *
	 * @param string $html              Rendered template HTML.
	 * @param string $template_filename Template filename.
	 * @return string
	 */
	public static function maybe_inject_access_notice( $html, $template_filename ) {
		if ( 'subscription.html' !== $template_filename || ! self::is_suspended_notice_request() ) {
			return $html;
		}

		$notice = '<div class="dro-login-error" style="display:block;" role="alert">' .
			'<i class="fas fa-exclamation-circle"></i>' .
			'<span>' . esc_html__( 'Your account has been suspended. Please contact support for assistance.', 'dr-organics-academy' ) . '</span>' .
			'</div>';

		$heading = '<div class="dro-login-heading text-center">';

		if ( false !== strpos( $html, $heading ) ) {
			return str_replace( $heading, $notice . $heading, $html );
		}

		return $notice . $html;
	}

	/**
	 * Verify a nonce for access-sensitive requests.
	 *
	 * @param string $action  Nonce action.
	 * @param string $arg     Request arg name.
	 * @return bool
	 */
	public static function verify_nonce( $action, $arg = '_wpnonce' ) {
		if ( ! isset( $_REQUEST[ $arg ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return false;
		}

		$nonce = sanitize_text_field( wp_unslash( $_REQUEST[ $arg ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		return (bool) wp_verify_nonce( $nonce, $action );
	}

	/**
	 * Get the current member access state.
	 *
	 * @return string guest|admin|suspended|expired|active|unknown
	 */
	public static function get_access_state() {
		if ( ! is_user_logged_in() ) {
			return 'guest';
		}

		if ( current_user_can( DOA_ADMIN_CAPABILITY ) ) {
			return 'admin';
		}

		$member = doa_get_current_member();

		if ( ! $member ) {
			return 'unknown';
		}

		if ( DOA_Members::is_suspended( $member ) ) {
			return 'suspended';
		}

		if ( ! DOA_Members::is_active( $member ) ) {
			return 'expired';
		}

		if ( ! DOA_Subscriptions::has_active_subscription( (int) $member->id ) ) {
			return 'expired';
		}

		return 'active';
	}
}
