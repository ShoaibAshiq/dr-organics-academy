<?php
/**
 * Apply academy branding to plugin frontend pages.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Branding
 */
class DOA_Branding {

	/**
	 * Default hardcoded logo URL used in raw templates.
	 */
	const DEFAULT_LOGO_URL = 'https://drorganicslivingsoil.co.uk/wp-content/uploads/2025/09/logo-1-1.png';

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_filter( 'doa_rendered_template', array( __CLASS__, 'filter_template' ), 5, 2 );
		add_filter( 'doa_rendered_template', array( __CLASS__, 'strip_auth_page_logos_late' ), 99, 2 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_branding_assets' ), 15 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_dynamic_styles' ), 25 );
		add_action( 'wp_head', array( __CLASS__, 'output_favicon' ), 2 );
	}

	/**
	 * Inject logos, logout handlers, and topbar menu into rendered templates.
	 *
	 * @param string $html              Rendered HTML.
	 * @param string $template_filename Template filename.
	 * @return string
	 */
	public static function filter_template( $html, $template_filename ) {
		$html = self::replace_academy_name( $html );

		if ( self::is_admin_template( $template_filename ) ) {
			$html = self::remove_admin_topbar_logo( $html );
		} else {
			$html = self::replace_logos( $html, $template_filename );
		}

		$html = self::remove_auth_page_logos( $html, $template_filename );
		$html = self::replace_logout_links( $html );
		$html = self::inject_topbar_user_menu( $html );

		return $html;
	}

	/**
	 * Whether the template is an academy admin page.
	 *
	 * @param string $template_filename Template filename.
	 * @return bool
	 */
	private static function is_admin_template( $template_filename ) {
		return 0 === strpos( $template_filename, 'admin-' );
	}

	/**
	 * Remove the topbar logo from admin dashboard pages.
	 *
	 * @param string $html Template HTML.
	 * @return string
	 */
	private static function remove_admin_topbar_logo( $html ) {
		return preg_replace(
			'/<a[^>]*class="[^"]*dro-topbar-logo[^"]*"[^>]*>[\s\S]*?<\/a>/i',
			'',
			$html
		);
	}

	/**
	 * Templates where the login card logo should not appear.
	 *
	 * @return string[]
	 */
	private static function get_auth_templates_without_logo() {
		return array(
			'login.html',
			'register.html',
			'forgot-password.html',
			'reset-password.html',
		);
	}

	/**
	 * Final pass: ensure auth templates never output a login-card logo.
	 *
	 * @param string $html              Template HTML.
	 * @param string $template_filename Template filename.
	 * @return string
	 */
	public static function strip_auth_page_logos_late( $html, $template_filename ) {
		if ( ! in_array( $template_filename, self::get_auth_templates_without_logo(), true ) ) {
			return $html;
		}

		return self::remove_auth_page_logos( $html );
	}

	/**
	 * Remove the logo block from login/register auth pages.
	 *
	 * @param string $html              Template HTML.
	 * @param string $template_filename Template filename.
	 * @return string
	 */
	private static function remove_auth_page_logos( $html, $template_filename = '' ) {
		if ( '' !== $template_filename && ! in_array( $template_filename, self::get_auth_templates_without_logo(), true ) ) {
			return $html;
		}

		$previous = null;
		while ( $previous !== $html ) {
			$previous = $html;
			$html     = preg_replace(
				'/<div[^>]*class="[^"]*dro-login-logo[^"]*"[^>]*>[\s\S]*?<\/div>\s*/i',
				'',
				$html
			);
		}

		foreach ( self::get_default_logo_urls() as $default_url ) {
			$pattern = '/<img\b[^>]*\bsrc=(["\'])' . preg_quote( $default_url, '/' ) . '\1[^>]*>\s*/i';
			$html    = preg_replace( $pattern, '', $html );
		}

		$logo_url = doa_get_logo_url();
		if ( '' !== $logo_url ) {
			$pattern = '/<img\b[^>]*\bsrc=(["\'])' . preg_quote( $logo_url, '/' ) . '\1[^>]*>\s*/i';
			$html    = preg_replace( $pattern, '', $html );
		}

		return $html;
	}

	/**
	 * Enqueue selected Google Font on academy pages.
	 */
	public static function enqueue_branding_assets() {
		if ( ! doa_is_academy_page() && ! self::has_academy_shortcode() ) {
			return;
		}

		$font    = doa_get_academy_font();
		$family  = rawurlencode( $font . ':wght@400;500;600;700' );
		$handle  = 'doa-branding-font';
		$font_url = 'https://fonts.googleapis.com/css2?family=' . $family . '&display=swap';

		wp_enqueue_style( $handle, $font_url, array(), DOA_VERSION );
	}

	/**
	 * Output favicon link tag on academy pages.
	 */
	public static function output_favicon() {
		if ( ! doa_is_academy_page() && ! self::has_academy_shortcode() ) {
			return;
		}

		$favicon_url = doa_get_favicon_url();

		if ( ! $favicon_url ) {
			return;
		}

		echo '<link rel="icon" href="' . esc_url( $favicon_url ) . '" />' . "\n";
	}

	/**
	 * Replace default academy name strings in templates.
	 *
	 * @param string $html Template HTML.
	 * @return string
	 */
	private static function replace_academy_name( $html ) {
		$name = doa_get_academy_name();

		if ( '' === $name ) {
			return $html;
		}

		$replacements = array(
			'Dr Organics Academy' => $name,
			'Dr Organics Living Soil' => $name,
		);

		foreach ( $replacements as $search => $replace ) {
			$html = str_replace( $search, esc_html( $replace ), $html );
		}

		return $html;
	}

	/**
	 * Append scoped branding CSS on academy pages.
	 */
	public static function enqueue_dynamic_styles() {
		if ( ! doa_is_academy_page() && ! self::has_academy_shortcode() ) {
			return;
		}

		$css = self::build_dynamic_css();

		if ( '' === $css ) {
			return;
		}

		wp_add_inline_style( 'doa-membership', $css );
	}

	/**
	 * Resolve membership.css URL for frontend enqueue.
	 *
	 * @return string
	 */
	public static function get_membership_css_url() {
		return doa_asset_url( 'css/membership.css' );
	}

	/**
	 * Legacy helper retained for compatibility.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_color_replacements() {
		return DOA_Branding_Replacer::get_history();
	}

	/**
	 * Replace template logos with the uploaded academy logo.
	 *
	 * @param string $html              Template HTML.
	 * @param string $template_filename Template filename.
	 * @return string
	 */
	private static function replace_logos( $html, $template_filename ) {
		if ( in_array( $template_filename, self::get_auth_templates_without_logo(), true ) ) {
			return $html;
		}

		$logo_url = doa_get_logo_url();

		if ( '' === $logo_url ) {
			return $html;
		}

		$site_name  = doa_get_academy_name();
		$escaped_url = esc_url( $logo_url );

		foreach ( self::get_default_logo_urls() as $default_url ) {
			$html = str_replace( $default_url, $escaped_url, $html );
		}

		$html = preg_replace_callback(
			'/(<div[^>]*class="[^"]*dro-login-logo[^"]*"[^>]*>[\s\S]*?)(<img\b[^>]*>)/i',
			static function ( $matches ) use ( $escaped_url, $site_name ) {
				return $matches[1] . self::build_logo_img_tag( $escaped_url, $site_name );
			},
			$html
		);

		$html = preg_replace_callback(
			'/(<a[^>]*class="[^"]*dro-topbar-logo[^"]*"[^>]*>[\s\S]*?)(<img\b[^>]*>)/i',
			static function ( $matches ) use ( $escaped_url, $site_name ) {
				return $matches[1] . self::build_logo_img_tag( $escaped_url, $site_name );
			},
			$html
		);

		return $html;
	}

	/**
	 * Build branded logo img markup.
	 *
	 * @param string $logo_url  Escaped logo URL.
	 * @param string $site_name Site name for alt text.
	 * @return string
	 */
	private static function build_logo_img_tag( $logo_url, $site_name ) {
		return sprintf(
			'<img src="%1$s" alt="%2$s" class="doa-brand-logo">',
			$logo_url,
			esc_attr( $site_name )
		);
	}

	/**
	 * Default logo URLs that may appear in raw templates.
	 *
	 * @return string[]
	 */
	private static function get_default_logo_urls() {
		$urls = array( self::DEFAULT_LOGO_URL );

		if ( 0 === strpos( self::DEFAULT_LOGO_URL, 'https://' ) ) {
			$urls[] = 'http://' . substr( self::DEFAULT_LOGO_URL, 8 );
		}

		return array_unique( $urls );
	}

	/**
	 * Whether current singular content includes an academy shortcode.
	 *
	 * @return bool
	 */
	private static function has_academy_shortcode() {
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
	 * Convert sidebar logout links into AJAX logout triggers.
	 *
	 * @param string $html Template HTML.
	 * @return string
	 */
	private static function replace_logout_links( $html ) {
		return preg_replace(
			'/<a([^>]*class="[^"]*dro-sidebar-logout[^"]*"[^>]*)href="[^"]*"([^>]*)>/i',
			'<a$1href="#" data-doa-logout="1"$2>',
			$html
		);
	}

	/**
	 * Wrap the topbar user block with a hover logout menu.
	 *
	 * @param string $html Template HTML.
	 * @return string
	 */
	private static function inject_topbar_user_menu( $html ) {
		if ( false !== strpos( $html, 'dro-topbar-user-wrap' ) ) {
			return $html;
		}

		$menu = '<div class="dro-topbar-user-menu">' .
			'<button type="button" class="dro-topbar-logout-btn" data-doa-logout="1">' .
				'<i class="fas fa-sign-out-alt"></i> ' . esc_html__( 'Log Out', 'dr-organics-academy' ) .
			'</button>' .
		'</div>';

		return preg_replace(
			'/(<a[^>]*class="[^"]*dro-topbar-user[^"]*"[^>]*>[\s\S]*?<\/a>)/',
			'<div class="dro-topbar-user-wrap">$1' . $menu . '</div>',
			$html,
			1
		);
	}

	/**
	 * Build scoped CSS overrides for logo sizing.
	 *
	 * @return string
	 */
	public static function build_dynamic_css() {
		$css  = self::get_logo_size_css();
		$css .= self::get_auth_hide_logo_css();
		$css .= self::get_font_css();

		return $css;
	}

	/**
	 * Hide login-card logos on auth pages (CSS fallback).
	 *
	 * @return string
	 */
	private static function get_auth_hide_logo_css() {
		$selectors = array();

		foreach ( doa_get_auth_page_keys_without_logo() as $page_key ) {
			$selectors[] = 'body.doa-page-' . sanitize_html_class( $page_key ) . ' .dro-login-logo';
		}

		if ( empty( $selectors ) ) {
			return '';
		}

		return implode( ',', $selectors ) . '{display:none!important;margin:0!important;height:0!important;overflow:hidden!important;}';
	}

	/**
	 * Apply selected Google Font to academy pages.
	 *
	 * @return string
	 */
	private static function get_font_css() {
		$font = doa_get_academy_font();

		return '.doa-app{font-family:"' . esc_attr( $font ) . '",sans-serif;}';
	}

	/**
	 * Responsive logo sizing from settings.
	 *
	 * @return string
	 */
	private static function get_logo_size_css() {
		$desktop_w = max( 0, absint( doa_get_setting( 'general', 'logo_width_desktop', 180 ) ) );
		$desktop_h = max( 0, absint( doa_get_setting( 'general', 'logo_height_desktop', 0 ) ) );
		$laptop_w  = max( 0, absint( doa_get_setting( 'general', 'logo_width_laptop', 160 ) ) );
		$laptop_h  = max( 0, absint( doa_get_setting( 'general', 'logo_height_laptop', 0 ) ) );
		$mobile_w  = max( 0, absint( doa_get_setting( 'general', 'logo_width_mobile', 130 ) ) );
		$mobile_h  = max( 0, absint( doa_get_setting( 'general', 'logo_height_mobile', 0 ) ) );

		$css = '.doa-app .doa-brand-logo,.doa-app .dro-login-logo img,.doa-app .dro-topbar-logo img{display:block;object-fit:contain;}';

		if ( $desktop_w > 0 ) {
			$css .= '.doa-app .doa-brand-logo,.doa-app .dro-login-logo img,.doa-app .dro-topbar-logo img{width:' . $desktop_w . 'px;max-width:100%;';
			$css .= $desktop_h > 0 ? 'height:' . $desktop_h . 'px;' : 'height:auto;';
			$css .= '}';
		}

		if ( $laptop_w > 0 || $laptop_h > 0 ) {
			$css .= '@media (max-width:1199px){.doa-app .doa-brand-logo,.doa-app .dro-login-logo img,.doa-app .dro-topbar-logo img{';
			if ( $laptop_w > 0 ) {
				$css .= 'width:' . $laptop_w . 'px;';
			}
			if ( $laptop_h > 0 ) {
				$css .= 'height:' . $laptop_h . 'px;';
			}
			$css .= '}}';
		}

		if ( $mobile_w > 0 || $mobile_h > 0 ) {
			$css .= '@media (max-width:767px){.doa-app .doa-brand-logo,.doa-app .dro-login-logo img,.doa-app .dro-topbar-logo img{';
			if ( $mobile_w > 0 ) {
				$css .= 'width:' . $mobile_w . 'px;';
			}
			if ( $mobile_h > 0 ) {
				$css .= 'height:' . $mobile_h . 'px;';
			}
			$css .= '}}';
		}

		return $css;
	}

	/**
	 * Replace all configured colors inside plugin CSS.
	 *
	 * @param string                                  $css          Raw CSS content.
	 * @param array<int, array<string, mixed>>|null $replacements Optional replacement list.
	 * @return string
	 */
	public static function apply_color_replace( $css, $replacements = null ) {
		if ( null === $replacements ) {
			$replacements = self::get_color_replacements();
		}

		foreach ( $replacements as $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}

			$find    = sanitize_hex_color( $entry['find'] ?? '' );
			$replace = sanitize_hex_color( $entry['replace'] ?? '' );

			if ( ! $find || ! $replace || strtolower( $find ) === strtolower( $replace ) ) {
				continue;
			}

			$css = DOA_Branding_Replacer::replace_color_in_content( $css, $find, $replace );
		}

		return $css;
	}

	/**
	 * Get uploaded logo URL.
	 *
	 * @param string $size Image size.
	 * @return string
	 */
	public static function get_logo_url( $size = 'medium' ) {
		return doa_get_logo_url( $size );
	}
}
