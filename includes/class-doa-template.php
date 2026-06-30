<?php
/**
 * Renders raw HTML templates with WordPress URLs.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Template
 */
class DOA_Template {

	/**
	 * Render an academy HTML template.
	 *
	 * @param string $template_filename HTML filename in templates/raw/.
	 * @return string
	 */
	public static function doa_render( $template_filename ) {
		$path = DOA_PLUGIN_DIR . 'templates/raw/' . $template_filename;

		if ( ! file_exists( $path ) ) {
			return '<!-- DOA template missing: ' . esc_html( $template_filename ) . ' -->';
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$html = file_get_contents( $path );

		if ( false === $html ) {
			return '';
		}

		$html = self::doa_extract_body( $html );
		$html = self::doa_strip_head_assets( $html );
		$html = self::doa_strip_footer_scripts( $html );

		/**
		 * Filter rendered academy template HTML before permalinks replace .html links.
		 *
		 * @param string $html              Body HTML.
		 * @param string $template_filename Template filename.
		 */
		$html = apply_filters( 'doa_rendered_template', $html, $template_filename );

		$html = self::doa_replace_links( $html );
		$html = self::doa_replace_asset_paths( $html );

		return $html;
	}

	/**
	 * Extract inner body markup.
	 *
	 * @param string $html Full HTML document.
	 * @return string
	 */
	private static function doa_extract_body( $html ) {
		if ( preg_match( '/<body[^>]*>(.*)<\/body>/is', $html, $matches ) ) {
			return trim( $matches[1] );
		}

		return $html;
	}

	/**
	 * Remove link and style tags from extracted body if any remain.
	 *
	 * @param string $html Body HTML.
	 * @return string
	 */
	private static function doa_strip_head_assets( $html ) {
		$html = preg_replace( '/<link[^>]+>/i', '', $html );
		return preg_replace( '/<style[^>]*>.*?<\/style>/is', '', $html );
	}

	/**
	 * Remove script tags — assets are enqueued by WordPress.
	 *
	 * @param string $html Body HTML.
	 * @return string
	 */
	private static function doa_strip_footer_scripts( $html ) {
		return preg_replace( '/<script\b[^>]*>.*?<\/script>/is', '', $html );
	}

	/**
	 * Replace legacy .html href/action attributes with WordPress permalinks.
	 *
	 * @param string $html Body HTML.
	 * @return string
	 */
	private static function doa_replace_links( $html ) {
		$map = DOA_Pages_Registry::doa_get_html_link_map();

		return preg_replace_callback(
			'/(href|action)=([\'"])([a-z0-9_-]+\.html)(\2)/i',
			function ( $matches ) use ( $map ) {
				$filename = strtolower( $matches[3] );

				if ( ! isset( $map[ $filename ] ) ) {
					return $matches[0];
				}

				$url = esc_url( doa_page_url( $map[ $filename ] ) );

				return $matches[1] . '=' . $matches[2] . $url . $matches[4];
			},
			$html
		);
	}

	/**
	 * Replace relative assets/ paths with plugin asset URLs.
	 *
	 * @param string $html Body HTML.
	 * @return string
	 */
	private static function doa_replace_asset_paths( $html ) {
		$asset_url = trailingslashit( DOA_PLUGIN_URL . 'assets' );

		return str_replace( 'assets/', $asset_url, $html );
	}

	/**
	 * Use a minimal wrapper template for academy pages.
	 *
	 * @param string $template Current theme template path.
	 * @return string
	 */
	public static function doa_maybe_use_wrapper( $template ) {
		if ( doa_is_academy_page() ) {
			$wrapper = DOA_PLUGIN_DIR . 'templates/page-wrapper.php';
			if ( file_exists( $wrapper ) ) {
				return $wrapper;
			}
		}

		return $template;
	}
}
