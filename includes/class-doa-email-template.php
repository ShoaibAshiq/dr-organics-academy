<?php
/**
 * Branded HTML and plain-text email rendering.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Email_Template
 */
class DOA_Email_Template {

	/**
	 * Get saved or default template config.
	 *
	 * @param string $template_key Template key.
	 * @return array<string, mixed>
	 */
	public static function get_template_config( $template_key ) {
		$defaults  = DOA_Email_Types::get_default_templates();
		$saved     = doa_get_setting( 'email', 'templates', array() );
		$template  = $defaults[ $template_key ] ?? array( 'enabled' => 0, 'subject' => '', 'body' => '' );

		if ( isset( $saved[ $template_key ] ) && is_array( $saved[ $template_key ] ) ) {
			$template = wp_parse_args( $saved[ $template_key ], $template );
		}

		return $template;
	}

	/**
	 * Replace merge tags in text.
	 *
	 * @param string               $text         Template text.
	 * @param array<string, mixed> $replacements Merge tags.
	 * @return string
	 */
	public static function replace_tags( $text, $replacements ) {
		$search  = array();
		$replace = array();

		foreach ( $replacements as $key => $value ) {
			$tag = 0 === strpos( $key, '{' ) ? $key : '{' . $key . '}';
			$search[]  = $tag;
			$replace[] = (string) $value;
		}

		return str_replace( $search, $replace, $text );
	}

	/**
	 * Build subject and bodies for a template.
	 *
	 * @param string               $template_key Template key.
	 * @param array<string, mixed> $replacements Merge tags.
	 * @return array{subject: string, html: string, plain: string}|null
	 */
	public static function render( $template_key, $replacements = array() ) {
		$config = self::get_template_config( $template_key );

		if ( empty( $config['enabled'] ) ) {
			return null;
		}

		$site_name = doa_get_academy_name();
		if ( '' === $site_name ) {
			$site_name = doa_get_setting( 'general', 'site_name', get_bloginfo( 'name' ) );
		}
		$defaults  = array(
			'{site_name}' => $site_name,
			'site_name'   => $site_name,
		);
		$tags      = array_merge( $defaults, $replacements );

		$subject = self::replace_tags( $config['subject'] ?? '', $tags );
		$plain   = self::replace_tags( $config['body'] ?? '', $tags );
		$html    = self::wrap_html( $plain, $tags );

		return array(
			'subject' => $subject,
			'html'    => $html,
			'plain'   => $plain,
		);
	}

	/**
	 * Wrap plain content in branded HTML.
	 *
	 * @param string               $plain_body Plain body.
	 * @param array<string, mixed> $tags       Merge tags.
	 * @return string
	 */
	public static function wrap_html( $plain_body, $tags = array() ) {
		$primary   = '#0B3D2C';
		$secondary = '#2A7D2E';
		$site_name = $tags['{site_name}'] ?? doa_get_setting( 'general', 'site_name', get_bloginfo( 'name' ) );
		$logo_url  = self::get_logo_url();
		$content   = self::format_body_html( $plain_body, $secondary );
		$footer    = '';

		if ( ! empty( $tags['{unsubscribe_link}'] ) ) {
			$footer = '<p style="font-size:12px;color:#666;margin-top:24px;">' .
				esc_html__( 'You are receiving this email because you are a member of our academy.', 'dr-organics-academy' ) .
				' <a href="' . esc_url( $tags['{unsubscribe_link}'] ) . '" style="color:' . esc_attr( $secondary ) . ';">' .
				esc_html__( 'Unsubscribe from marketing emails', 'dr-organics-academy' ) .
				'</a></p>';
		}

		$logo_markup = $logo_url
			? '<img src="' . esc_url( $logo_url ) . '" alt="' . esc_attr( $site_name ) . '" style="max-width:180px;height:auto;display:block;margin:0 auto 16px;" />'
			: '<div style="font-size:22px;font-weight:700;color:#ffffff;">' . esc_html( $site_name ) . '</div>';

		return '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>' . esc_html( $site_name ) . '</title></head>' .
			'<body style="margin:0;padding:0;background:#f4f6f5;font-family:Arial,Helvetica,sans-serif;color:#222;">' .
			'<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f4f6f5;padding:24px 12px;">' .
			'<tr><td align="center">' .
			'<table role="presentation" width="600" cellspacing="0" cellpadding="0" style="max-width:600px;background:#ffffff;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.06);">' .
			'<tr><td style="background:' . esc_attr( $primary ) . ';padding:24px;text-align:center;">' . $logo_markup . '</td></tr>' .
			'<tr><td style="padding:32px 28px;font-size:15px;line-height:1.6;color:#333;">' . $content . '</td></tr>' .
			'<tr><td style="padding:0 28px 28px;">' .
			'<div style="height:4px;background:' . esc_attr( $secondary ) . ';border-radius:2px;"></div>' .
			$footer .
			'<p style="font-size:12px;color:#999;margin-top:16px;">&copy; ' . esc_html( gmdate( 'Y' ) ) . ' ' . esc_html( $site_name ) . '</p>' .
			'</td></tr></table></td></tr></table></body></html>';
	}

	/**
	 * Convert template body text into safe, readable HTML content.
	 *
	 * @param string $body      Message body after merge tags are replaced.
	 * @param string $link_color Link accent color.
	 * @return string
	 */
	public static function format_body_html( $body, $link_color = '#2A7D2E' ) {
		$body = trim( (string) $body );

		if ( '' === $body ) {
			return '';
		}

		// Allow basic HTML when an admin intentionally saved markup in the template body.
		if ( $body !== wp_strip_all_tags( $body ) ) {
			return wp_kses_post( $body );
		}

		$paragraphs = preg_split( "/\n\s*\n/", $body );
		$html       = array();

		foreach ( $paragraphs as $paragraph ) {
			$paragraph = trim( $paragraph );

			if ( '' === $paragraph ) {
				continue;
			}

			$lines = preg_split( "/\r\n|\r|\n/", $paragraph );
			$block = array();

			foreach ( $lines as $line ) {
				$line = trim( $line );

				if ( '' === $line ) {
					continue;
				}

				if ( self::is_url_line( $line ) ) {
					$block[] = self::render_button_link( $line, self::get_url_button_label( $line ), $link_color );
					continue;
				}

				$block[] = self::linkify_text( esc_html( $line ), $link_color );
			}

			if ( empty( $block ) ) {
				continue;
			}

			$html[] = '<p style="margin:0 0 16px;line-height:1.6;">' . implode( '<br>', $block ) . '</p>';
		}

		return implode( "\n", $html );
	}

	/**
	 * Whether a line contains only a URL.
	 *
	 * @param string $line Line text.
	 * @return bool
	 */
	private static function is_url_line( $line ) {
		return (bool) preg_match( '#^https?://[^\s<>"\']+$#i', $line );
	}

	/**
	 * Turn URLs inside escaped text into clickable links.
	 *
	 * @param string $text       Escaped text.
	 * @param string $link_color Link color.
	 * @return string
	 */
	private static function linkify_text( $text, $link_color ) {
		return (string) preg_replace(
			'#(https?://[^\s<>&"\']+)#i',
			'<a href="$1" style="color:' . esc_attr( $link_color ) . ';text-decoration:underline;">$1</a>',
			$text
		);
	}

	/**
	 * Render a prominent email button link.
	 *
	 * @param string $url        Destination URL.
	 * @param string $label      Button label.
	 * @param string $link_color Accent color.
	 * @return string
	 */
	private static function render_button_link( $url, $label, $link_color ) {
		return '<a href="' . esc_url( $url ) . '" style="display:inline-block;margin:8px 0 4px;padding:12px 22px;background:' .
			esc_attr( $link_color ) . ';color:#ffffff !important;text-decoration:none;border-radius:6px;font-weight:600;">' .
			esc_html( $label ) . '</a>';
	}

	/**
	 * Friendly button label based on URL purpose.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	private static function get_url_button_label( $url ) {
		$path = strtolower( (string) wp_parse_url( $url, PHP_URL_PATH ) );

		if ( false !== strpos( $path, 'login' ) ) {
			return __( 'Log in to your account', 'dr-organics-academy' );
		}

		if ( false !== strpos( $path, 'reset' ) || false !== strpos( $path, 'password' ) ) {
			return __( 'Reset your password', 'dr-organics-academy' );
		}

		if ( false !== strpos( $path, 'dashboard' ) ) {
			return __( 'Go to your dashboard', 'dr-organics-academy' );
		}

		if ( false !== strpos( $path, 'subscription' ) || false !== strpos( $path, 'renew' ) ) {
			return __( 'Manage subscription', 'dr-organics-academy' );
		}

		if ( false !== strpos( $path, 'video' ) || false !== strpos( $path, 'watch' ) ) {
			return __( 'Watch video', 'dr-organics-academy' );
		}

		if ( false !== strpos( $path, 'notification' ) ) {
			return __( 'View notifications', 'dr-organics-academy' );
		}

		return __( 'Open link', 'dr-organics-academy' );
	}

	/**
	 * Get logo URL from settings.
	 *
	 * @return string
	 */
	public static function get_logo_url() {
		return doa_get_logo_url( 'medium' );
	}
}
