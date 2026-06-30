<?php
/**
 * Plugin activation.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Activator
 */
class DOA_Activator {

	/**
	 * Create academy pages and store their IDs.
	 */
	public static function activate() {
		if ( ! function_exists( 'wp_insert_post' ) ) {
			return;
		}

		self::doa_maybe_migrate_legacy_options();

		DOA_Database::install();

		$page_ids = get_option( DOA_OPTION_PAGE_IDS, array() );
		if ( ! is_array( $page_ids ) ) {
			$page_ids = array();
		}

		$pages = DOA_Pages_Registry::doa_get_pages();

		foreach ( $pages as $key => $page ) {
			$existing = get_page_by_path( $page['slug'] );

			if ( $existing instanceof WP_Post ) {
				$page_ids[ $key ] = (int) $existing->ID;

				update_post_meta( $existing->ID, DOA_META_ACADEMY_PAGE, '1' );
				update_post_meta( $existing->ID, DOA_META_PAGE_KEY, $key );

				if ( ! has_shortcode( $existing->post_content, $page['shortcode'] ) ) {
					wp_update_post(
						array(
							'ID'           => $existing->ID,
							'post_content' => '[' . $page['shortcode'] . ']',
						)
					);
				}

				continue;
			}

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
		}

		update_option( DOA_OPTION_PAGE_IDS, $page_ids );
		update_option( DOA_OPTION_VERSION, DOA_VERSION );
		DOA_Admin_Settings::maybe_seed_defaults();
		DOA_Notification_Cron::schedule_event();
		DOA_Email_Cron::schedule_event();
		flush_rewrite_rules();
	}

	/**
	 * Ensure any newly registered academy pages exist on existing installs.
	 */
	public static function ensure_pages() {
		if ( ! function_exists( 'wp_insert_post' ) ) {
			return;
		}

		$page_ids = get_option( DOA_OPTION_PAGE_IDS, array() );
		if ( ! is_array( $page_ids ) ) {
			$page_ids = array();
		}

		$changed = false;

		foreach ( DOA_Pages_Registry::doa_get_pages() as $key => $page ) {
			if ( ! empty( $page_ids[ $key ] ) && get_post( (int) $page_ids[ $key ] ) ) {
				continue;
			}

			$existing = get_page_by_path( $page['slug'] );

			if ( $existing instanceof WP_Post ) {
				$page_ids[ $key ] = (int) $existing->ID;
				$changed            = true;
				continue;
			}

			$post_id = wp_insert_post(
				array(
					'post_title'   => $page['title'],
					'post_name'    => $page['slug'],
					'post_content' => '[' . $page['shortcode'] . ']',
					'post_status'  => 'publish',
					'post_type'    => 'page',
					'post_author'  => 1,
					'meta_input'   => array(
						DOA_META_ACADEMY_PAGE => '1',
						DOA_META_PAGE_KEY     => $key,
					),
				),
				true
			);

			if ( ! is_wp_error( $post_id ) ) {
				$page_ids[ $key ] = (int) $post_id;
				$changed          = true;
			}
		}

		if ( $changed ) {
			update_option( DOA_OPTION_PAGE_IDS, $page_ids );
			flush_rewrite_rules( false );
		}
	}

	/**
	 * Migrate options from legacy droa_ prefix if present.
	 */
	private static function doa_maybe_migrate_legacy_options() {
		$legacy_ids = get_option( 'droa_page_ids', null );

		if ( null !== $legacy_ids && false === get_option( DOA_OPTION_PAGE_IDS, false ) ) {
			update_option( DOA_OPTION_PAGE_IDS, $legacy_ids );
		}

		$legacy_version = get_option( 'droa_version', null );

		if ( null !== $legacy_version && false === get_option( DOA_OPTION_VERSION, false ) ) {
			update_option( DOA_OPTION_VERSION, $legacy_version );
		}
	}
}
