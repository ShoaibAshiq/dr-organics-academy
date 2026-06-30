<?php
/**
 * Member dashboard sidebar visibility controls.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Sidebar_Nav
 */
class DOA_Sidebar_Nav {

	/**
	 * Member sidebar page keys (logout is always shown).
	 *
	 * @return string[]
	 */
	public static function get_member_page_keys() {
		return array(
			'dashboard',
			'video_library',
			'notifications',
			'profile',
			'subscription_manage',
		);
	}

	/**
	 * Member templates that use the member sidebar.
	 *
	 * @return string[]
	 */
	public static function get_member_templates() {
		return array(
			'dashboard.html',
			'video-library.html',
			'single-video.html',
			'notifications.html',
			'profile.html',
			'subscription-manage.html',
		);
	}

	/**
	 * Labels and descriptions for the settings toggles.
	 *
	 * @return array<string, array<string, string>>
	 */
	public static function get_member_items() {
		$pages = DOA_Pages_Registry::doa_get_pages();
		$items = array();

		foreach ( self::get_member_page_keys() as $key ) {
			$title = isset( $pages[ $key ]['title'] ) ? $pages[ $key ]['title'] : $key;
			$title = preg_replace( '/^Academy\s+/i', '', $title );

			$items[ $key ] = array(
				'label'       => $title,
				'description' => self::get_member_item_description( $key ),
			);
		}

		return $items;
	}

	/**
	 * Default visibility — all member sidebar links enabled.
	 *
	 * @return array<string, int>
	 */
	public static function get_default_visibility() {
		$defaults = array();

		foreach ( self::get_member_page_keys() as $key ) {
			$defaults[ $key ] = 1;
		}

		return $defaults;
	}

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_filter( 'doa_rendered_template', array( __CLASS__, 'filter_member_sidebar' ), 12, 2 );
	}

	/**
	 * Whether a member sidebar page should be visible.
	 *
	 * @param string $page_key Registry page key.
	 * @return bool
	 */
	public static function is_visible( $page_key ) {
		if ( ! in_array( $page_key, self::get_member_page_keys(), true ) ) {
			return true;
		}

		return (bool) (int) doa_get_setting( 'member_sidebar', $page_key, 1 );
	}

	/**
	 * Remove hidden member sidebar links from rendered templates.
	 *
	 * @param string $html              Rendered HTML.
	 * @param string $template_filename Template filename.
	 * @return string
	 */
	public static function filter_member_sidebar( $html, $template_filename ) {
		if ( ! in_array( $template_filename, self::get_member_templates(), true ) ) {
			return $html;
		}

		if ( false === strpos( $html, 'dro-sidebar-nav' ) ) {
			return $html;
		}

		foreach ( self::get_member_page_keys() as $page_key ) {
			if ( self::is_visible( $page_key ) ) {
				continue;
			}

			$html = self::remove_nav_link( $html, $page_key );
		}

		return $html;
	}

	/**
	 * Remove one sidebar anchor by page key.
	 *
	 * @param string $html     Template HTML.
	 * @param string $page_key Registry page key.
	 * @return string
	 */
	private static function remove_nav_link( $html, $page_key ) {
		$url = doa_page_url( $page_key );

		if ( $url ) {
			$escaped_url = preg_quote( $url, '/' );
			$html        = preg_replace(
				'/<a\b[^>]*href=(["\'])' . $escaped_url . '\1[^>]*>[\s\S]*?<\/a>\s*/i',
				'',
				$html
			);
		}

		$pages = DOA_Pages_Registry::doa_get_pages();

		if ( empty( $pages[ $page_key ]['template'] ) ) {
			return $html;
		}

		$template_file = preg_quote( $pages[ $page_key ]['template'], '/' );
		$html          = preg_replace(
			'/<a\b[^>]*href=(["\'])' . $template_file . '\1[^>]*>[\s\S]*?<\/a>\s*/i',
			'',
			$html
		);

		return $html;
	}

	/**
	 * Helper text for each member sidebar toggle.
	 *
	 * @param string $page_key Registry page key.
	 * @return string
	 */
	private static function get_member_item_description( $page_key ) {
		$descriptions = array(
			'dashboard'           => __( 'Member home overview page.', 'dr-organics-academy' ),
			'video_library'       => __( 'Browse all academy videos.', 'dr-organics-academy' ),
			'notifications'       => __( 'Member alerts and updates.', 'dr-organics-academy' ),
			'profile'             => __( 'Account profile and password.', 'dr-organics-academy' ),
			'subscription_manage' => __( 'Manage billing and subscription.', 'dr-organics-academy' ),
		);

		return $descriptions[ $page_key ] ?? '';
	}
}
