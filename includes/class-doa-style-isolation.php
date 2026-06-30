<?php
/**
 * Scoped styling system — keeps academy UI isolated from Gardn, Hello Elementor, etc.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Style_Isolation
 */
class DOA_Style_Isolation {

	/**
	 * Register isolation hooks.
	 */
	public static function init() {
		add_filter( 'body_class', array( __CLASS__, 'filter_body_classes' ), 15 );
		add_filter( 'language_attributes', array( __CLASS__, 'filter_html_class' ), 15 );
		add_filter( 'wp_get_custom_css', array( __CLASS__, 'block_theme_custom_css' ), 100, 2 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'dequeue_global_theme_styles' ), 9998 );
	}

	/**
	 * Whether the current frontend view should use the isolated style shell.
	 *
	 * @return bool
	 */
	public static function is_isolated_view() {
		if ( is_admin() ) {
			return false;
		}

		if ( function_exists( 'doa_is_academy_page' ) && doa_is_academy_page() ) {
			return true;
		}

		if ( ! is_singular() ) {
			return false;
		}

		$post = get_post();

		if ( ! $post instanceof WP_Post ) {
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
	 * Add layout body classes that HTML templates expect on <body>.
	 *
	 * @param string[] $classes Body classes.
	 * @return string[]
	 */
	public static function filter_body_classes( $classes ) {
		if ( ! self::is_isolated_view() ) {
			return $classes;
		}

		$classes[] = 'doa-isolated-page';
		$classes[] = 'doa-scoped-ui';

		foreach ( self::get_layout_body_classes( doa_get_current_page_key() ) as $layout_class ) {
			$classes[] = $layout_class;
		}

		return array_values( array_unique( $classes ) );
	}

	/**
	 * Mark the HTML root for scoped resets.
	 *
	 * @param string $output Language attributes.
	 * @return string
	 */
	public static function filter_html_class( $output ) {
		if ( ! self::is_isolated_view() ) {
			return $output;
		}

		if ( false !== strpos( $output, 'doa-isolated-root' ) ) {
			return $output;
		}

		if ( preg_match( '/\bclass="([^"]*)"/', $output ) ) {
			return preg_replace(
				'/\bclass="([^"]*)"/',
				'class="$1 doa-isolated-root"',
				$output,
				1
			);
		}

		return $output . ' class="doa-isolated-root"';
	}

	/**
	 * Map registry page keys to legacy template body classes.
	 *
	 * @param string $page_key Page registry key.
	 * @return string[]
	 */
	public static function get_layout_body_classes( $page_key ) {
		if ( ! is_string( $page_key ) || '' === $page_key ) {
			return array();
		}

		if ( 0 === strpos( $page_key, 'admin_' ) ) {
			return array( 'dro-dashboard-body', 'dro-admin-body' );
		}

		$standalone = array(
			'login',
			'register',
			'forgot_password',
			'reset_password',
			'subscription',
			'privacy',
			'terms',
		);

		if ( in_array( $page_key, $standalone, true ) ) {
			return array();
		}

		return array( 'dro-dashboard-body' );
	}

	/**
	 * Prevent the active theme Customizer CSS from overriding academy pages.
	 *
	 * @param string $css         Custom CSS.
	 * @param string $stylesheet  Theme stylesheet slug.
	 * @return string
	 */
	public static function block_theme_custom_css( $css, $stylesheet ) {
		if ( self::is_isolated_view() ) {
			return '';
		}

		return $css;
	}

	/**
	 * Remove block theme global styles that leak into the academy shell.
	 */
	public static function dequeue_global_theme_styles() {
		if ( ! self::is_isolated_view() ) {
			return;
		}

		foreach ( array(
			'global-styles',
			'classic-theme-styles',
			'wp-block-library',
			'wp-block-library-theme',
			'core-block-supports',
		) as $handle ) {
			wp_dequeue_style( $handle );
			wp_deregister_style( $handle );
		}
	}
}
