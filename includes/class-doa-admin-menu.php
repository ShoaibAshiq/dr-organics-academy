<?php
/**
 * WordPress admin helpers for academy pages (hide from Pages list, etc.).
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Admin_Menu
 */
class DOA_Admin_Menu {

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'pre_get_posts', array( __CLASS__, 'hide_academy_pages_from_admin_list' ) );
		add_filter( 'views_edit-page', array( __CLASS__, 'add_academy_pages_view_link' ) );
	}

	/**
	 * Hide auto-created academy pages from the default Pages admin screen.
	 *
	 * @param WP_Query $query Query object.
	 */
	public static function hide_academy_pages_from_admin_list( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() ) {
			return;
		}

		global $pagenow;

		if ( 'edit.php' !== $pagenow || 'page' !== $query->get( 'post_type' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! empty( $_GET['doa_academy_pages'] ) ) {
			$query->set(
				'meta_query',
				array(
					array(
						'key'   => DOA_META_ACADEMY_PAGE,
						'value' => '1',
					),
				)
			);
			return;
		}

		$query->set(
			'meta_query',
			array(
				array(
					'key'     => DOA_META_ACADEMY_PAGE,
					'compare' => 'NOT EXISTS',
				),
			)
		);
	}

	/**
	 * Add a quick link to view academy pages in wp-admin.
	 *
	 * @param array<string, string> $views View links.
	 * @return array<string, string>
	 */
	public static function add_academy_pages_view_link( $views ) {
		$url = add_query_arg(
			array(
				'post_type'         => 'page',
				'doa_academy_pages' => '1',
			),
			admin_url( 'edit.php' )
		);

		$views['doa_academy_pages'] = sprintf(
			'<a href="%1$s">%2$s</a>',
			esc_url( $url ),
			esc_html__( 'Academy Pages', 'dr-organics-academy' )
		);

		return $views;
	}
}
