<?php
/**
 * Registry of all Academy pages, shortcodes, and HTML template files.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Pages_Registry
 */
class DOA_Pages_Registry {

	/**
	 * Get all registered academy pages.
	 *
	 * @return array<string, array<string, string>>
	 */
	public static function doa_get_pages() {
		return array(
			'login'               => array(
				'title'     => 'Academy Login',
				'slug'      => 'academy-login',
				'shortcode' => 'doa_login',
				'template'  => 'login.html',
				'group'     => 'member',
			),
			'register'            => array(
				'title'     => 'Academy Register',
				'slug'      => 'academy-register',
				'shortcode' => 'doa_register',
				'template'  => 'register.html',
				'group'     => 'member',
			),
			'forgot_password'     => array(
				'title'     => 'Academy Forgot Password',
				'slug'      => 'academy-forgot-password',
				'shortcode' => 'doa_forgot_password',
				'template'  => 'forgot-password.html',
				'group'     => 'member',
			),
			'reset_password'      => array(
				'title'     => 'Academy Reset Password',
				'slug'      => 'academy-reset-password',
				'shortcode' => 'doa_reset_password',
				'template'  => 'reset-password.html',
				'group'     => 'member',
			),
			'subscription'        => array(
				'title'     => 'Academy Subscription',
				'slug'      => 'academy-subscription',
				'shortcode' => 'doa_subscription',
				'template'  => 'subscription.html',
				'group'     => 'public',
			),
			'dashboard'           => array(
				'title'     => 'Academy Dashboard',
				'slug'      => 'academy-dashboard',
				'shortcode' => 'doa_dashboard',
				'template'  => 'dashboard.html',
				'group'     => 'member',
			),
			'video_library'       => array(
				'title'     => 'Academy Video Library',
				'slug'      => 'academy-video-library',
				'shortcode' => 'doa_video_library',
				'template'  => 'video-library.html',
				'group'     => 'member',
			),
			'single_video'        => array(
				'title'     => 'Academy Video',
				'slug'      => 'academy-video',
				'shortcode' => 'doa_single_video',
				'template'  => 'single-video.html',
				'group'     => 'member',
			),
			'profile'             => array(
				'title'     => 'Academy Profile',
				'slug'      => 'academy-profile',
				'shortcode' => 'doa_profile',
				'template'  => 'profile.html',
				'group'     => 'member',
			),
			'subscription_manage' => array(
				'title'     => 'Academy Manage Subscription',
				'slug'      => 'academy-subscription-manage',
				'shortcode' => 'doa_subscription_manage',
				'template'  => 'subscription-manage.html',
				'group'     => 'member',
			),
			'notifications'       => array(
				'title'     => 'Academy Notifications',
				'slug'      => 'academy-notifications',
				'shortcode' => 'doa_notifications',
				'template'  => 'notifications.html',
				'group'     => 'member',
			),
			'privacy'             => array(
				'title'     => 'Academy Privacy Policy',
				'slug'      => 'academy-privacy',
				'shortcode' => 'doa_privacy',
				'template'  => 'privacy.html',
				'group'     => 'public',
			),
			'terms'               => array(
				'title'     => 'Academy Terms & Conditions',
				'slug'      => 'academy-terms',
				'shortcode' => 'doa_terms',
				'template'  => 'terms.html',
				'group'     => 'public',
			),
			'admin_dashboard'     => array(
				'title'     => 'Academy Admin Overview',
				'slug'      => 'academy-admin',
				'shortcode' => 'doa_admin_dashboard',
				'template'  => 'admin-dashboard.html',
				'group'     => 'admin',
			),
			'admin_upload_video'  => array(
				'title'     => 'Academy Admin Upload Video',
				'slug'      => 'academy-admin-upload',
				'shortcode' => 'doa_admin_upload_video',
				'template'  => 'admin-upload-video.html',
				'group'     => 'admin',
			),
			'admin_video_library' => array(
				'title'     => 'Academy Admin Video Library',
				'slug'      => 'academy-admin-library',
				'shortcode' => 'doa_admin_video_library',
				'template'  => 'admin-video-library.html',
				'group'     => 'admin',
			),
			'admin_videos'        => array(
				'title'     => 'Academy Admin Manage Videos',
				'slug'      => 'academy-admin-videos',
				'shortcode' => 'doa_admin_videos',
				'template'  => 'admin-videos.html',
				'group'     => 'admin',
			),
			'admin_single_video'  => array(
				'title'     => 'Academy Admin Video Detail',
				'slug'      => 'academy-admin-video',
				'shortcode' => 'doa_admin_single_video',
				'template'  => 'admin-single-video.html',
				'group'     => 'admin',
			),
			'admin_comments'      => array(
				'title'     => 'Academy Admin Comments',
				'slug'      => 'academy-admin-comments',
				'shortcode' => 'doa_admin_comments',
				'template'  => 'admin-comments.html',
				'group'     => 'admin',
			),
			'admin_members'       => array(
				'title'     => 'Academy Admin Members',
				'slug'      => 'academy-admin-members',
				'shortcode' => 'doa_admin_members',
				'template'  => 'admin-members.html',
				'group'     => 'admin',
			),
			'admin_subscriptions' => array(
				'title'     => 'Academy Admin Subscriptions',
				'slug'      => 'academy-admin-subscriptions',
				'shortcode' => 'doa_admin_subscriptions',
				'template'  => 'admin-subscriptions.html',
				'group'     => 'admin',
			),
			'admin_notifications' => array(
				'title'     => 'Academy Admin Notifications',
				'slug'      => 'academy-admin-notifications',
				'shortcode' => 'doa_admin_notifications',
				'template'  => 'admin-notifications.html',
				'group'     => 'admin',
			),
			'admin_profile'       => array(
				'title'     => 'Academy Admin Profile',
				'slug'      => 'academy-admin-profile',
				'shortcode' => 'doa_admin_profile',
				'template'  => 'admin-profile.html',
				'group'     => 'admin',
			),
		);
	}

	/**
	 * Map legacy .html filenames to WordPress page slugs.
	 *
	 * @return array<string, string>
	 */
	public static function doa_get_html_link_map() {
		$map = array();

		foreach ( self::doa_get_pages() as $page ) {
			$map[ $page['template'] ] = $page['slug'];
		}

		return $map;
	}

	/**
	 * Find page config by shortcode tag (without brackets).
	 *
	 * @param string $shortcode Shortcode name.
	 * @return array<string, string>|null
	 */
	public static function doa_get_by_shortcode( $shortcode ) {
		foreach ( self::doa_get_pages() as $page ) {
			if ( $page['shortcode'] === $shortcode ) {
				return $page;
			}
		}

		return null;
	}

	/**
	 * Find page config by WordPress slug.
	 *
	 * @param string $slug Page slug.
	 * @return array<string, string>|null
	 */
	public static function doa_get_by_slug( $slug ) {
		foreach ( self::doa_get_pages() as $page ) {
			if ( $page['slug'] === $slug ) {
				return $page;
			}
		}

		return null;
	}

	/**
	 * Ensure academy pages exist with shortcodes and registry meta.
	 */
	public static function doa_sync_pages() {
		if ( ! function_exists( 'wp_insert_post' ) ) {
			return;
		}

		$page_ids = get_option( DOA_OPTION_PAGE_IDS, array() );

		if ( ! is_array( $page_ids ) ) {
			$page_ids = array();
		}

		foreach ( self::doa_get_pages() as $key => $page ) {
			$post = null;

			if ( ! empty( $page_ids[ $key ] ) ) {
				$candidate = get_post( (int) $page_ids[ $key ] );
				if ( $candidate instanceof WP_Post && 'page' === $candidate->post_type ) {
					$post = $candidate;
				}
			}

			if ( ! $post ) {
				$existing = get_page_by_path( $page['slug'] );
				if ( $existing instanceof WP_Post ) {
					$post = $existing;
				}
			}

			if ( ! $post ) {
				$post_id = wp_insert_post(
					array(
						'post_title'   => $page['title'],
						'post_name'    => $page['slug'],
						'post_content' => '[' . $page['shortcode'] . ']',
						'post_status'  => 'publish',
						'post_type'    => 'page',
						'post_author'  => get_current_user_id() ? get_current_user_id() : 1,
						'meta_input'   => array(
							DOA_META_ACADEMY_PAGE => '1',
							DOA_META_PAGE_KEY     => $key,
						),
					),
					true
				);

				if ( ! is_wp_error( $post_id ) ) {
					$page_ids[ $key ] = (int) $post_id;
				}

				continue;
			}

			$page_ids[ $key ] = (int) $post->ID;

			update_post_meta( $post->ID, DOA_META_ACADEMY_PAGE, '1' );
			update_post_meta( $post->ID, DOA_META_PAGE_KEY, $key );

			if ( ! has_shortcode( $post->post_content, $page['shortcode'] ) ) {
				wp_update_post(
					array(
						'ID'           => $post->ID,
						'post_content' => '[' . $page['shortcode'] . ']',
					)
				);
			}
		}

		update_option( DOA_OPTION_PAGE_IDS, $page_ids );
	}
}
