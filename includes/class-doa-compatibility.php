<?php
/**
 * Plugin compatibility with common WordPress extensions.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Compatibility
 */
class DOA_Compatibility {

	/**
	 * Register compatibility hooks.
	 */
	public static function init() {
		add_action( 'plugins_loaded', array( __CLASS__, 'declare_compatibility' ), 20 );
		add_filter( 'doa_should_enqueue_assets', array( __CLASS__, 'filter_asset_loading' ), 10, 1 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'isolate_academy_frontend_assets' ), 9999 );
		add_filter( 'body_class', array( __CLASS__, 'filter_academy_body_classes' ), 999 );
	}

	/**
	 * Declare compatibility where supported.
	 */
	public static function declare_compatibility() {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'custom_order_tables',
				DOA_PLUGIN_FILE,
				true
			);
		}
	}

	/**
	 * Avoid loading academy assets during builder previews or unrelated admin screens.
	 *
	 * @param bool $should_load Whether assets should load.
	 * @return bool
	 */
	public static function filter_asset_loading( $should_load ) {
		if ( is_admin() ) {
			return false;
		}

		if ( self::is_elementor_preview() ) {
			return false;
		}

		return $should_load;
	}

	/**
	 * Remove theme and page-builder assets on academy pages so Gardn, Hello Elementor,
	 * and similar themes cannot override plugin styling.
	 */
	public static function isolate_academy_frontend_assets() {
		if ( ! self::should_isolate_academy_frontend() ) {
			return;
		}

		global $wp_styles, $wp_scripts;

		if ( $wp_styles instanceof WP_Styles ) {
			foreach ( (array) $wp_styles->queue as $handle ) {
				if ( self::should_keep_frontend_asset( $handle ) ) {
					continue;
				}

				wp_dequeue_style( $handle );
				wp_deregister_style( $handle );
			}
		}

		if ( $wp_scripts instanceof WP_Scripts ) {
			foreach ( (array) $wp_scripts->queue as $handle ) {
				if ( self::should_keep_frontend_asset( $handle ) ) {
					continue;
				}

				wp_dequeue_script( $handle );
				wp_deregister_script( $handle );
			}
		}
	}

	/**
	 * Strip theme/page-builder body classes on academy pages.
	 *
	 * @param string[] $classes Body classes.
	 * @return string[]
	 */
	public static function filter_academy_body_classes( $classes ) {
		if ( ! self::should_isolate_academy_frontend() ) {
			return $classes;
		}

		$filtered = array();

		foreach ( (array) $classes as $class ) {
			if (
				0 === strpos( $class, 'doa-' )
				|| 0 === strpos( $class, 'droa-' )
				|| 0 === strpos( $class, 'dro-' )
				|| in_array( $class, self::get_allowed_body_classes(), true )
			) {
				$filtered[] = $class;
			}
		}

		foreach ( array( 'doa-academy-page', 'droa-academy-page' ) as $required ) {
			if ( ! in_array( $required, $filtered, true ) ) {
				$filtered[] = $required;
			}
		}

		return array_values( array_unique( $filtered ) );
	}

	/**
	 * Whether the current frontend request should use isolated academy assets.
	 *
	 * @return bool
	 */
	private static function should_isolate_academy_frontend() {
		if ( is_admin() || self::is_elementor_preview() ) {
			return false;
		}

		if ( function_exists( 'doa_is_academy_page' ) && doa_is_academy_page() ) {
			return true;
		}

		return self::current_page_has_academy_shortcode();
	}

	/**
	 * Whether current singular content includes an academy shortcode.
	 *
	 * @return bool
	 */
	private static function current_page_has_academy_shortcode() {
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
	 * Asset handles that must remain available on academy pages.
	 *
	 * @param string $handle Registered handle.
	 * @return bool
	 */
	private static function should_keep_frontend_asset( $handle ) {
		if ( 0 === strpos( $handle, 'doa-' ) || 0 === strpos( $handle, 'droa-' ) ) {
			return true;
		}

		$keep = array(
			'admin-bar',
			'dashicons',
			'jquery',
			'jquery-core',
			'jquery-migrate',
			'wp-embed',
			'wp-i18n',
			'wp-hooks',
			'wp-polyfill',
		);

		return in_array( $handle, $keep, true );
	}

	/**
	 * Body classes that are safe to keep on academy pages.
	 *
	 * @return string[]
	 */
	private static function get_allowed_body_classes() {
		return array(
			'admin-bar',
			'logged-in',
			'wp-embed-responsive',
			'locale-en-gb',
			'locale-en-us',
		);
	}

	/**
	 * Whether Elementor preview mode is active.
	 *
	 * @return bool
	 */
	private static function is_elementor_preview() {
		if ( ! defined( 'ELEMENTOR_VERSION' ) ) {
			return false;
		}

		return isset( $_GET['elementor-preview'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}
}
