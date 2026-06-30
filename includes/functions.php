<?php
/**
 * Public helper functions.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get the full custom table name.
 *
 * @param string $suffix Table suffix without prefix (e.g. members).
 * @return string
 */
function doa_table( $suffix ) {
	global $wpdb;

	return $wpdb->prefix . DOA_DB_PREFIX . $suffix;
}

/**
 * Get all DOA custom table names.
 *
 * @return array<string, string>
 */
function doa_get_tables() {
	return DOA_Database::get_tables();
}

/**
 * Get plugin asset URL.
 *
 * @param string $path Relative path inside assets folder.
 * @return string
 */
function doa_asset_url( $path = '' ) {
	return trailingslashit( DOA_PLUGIN_URL . 'assets' ) . ltrim( $path, '/' );
}

/**
 * Font Awesome stylesheet URL (self-hosted Free bundle).
 *
 * @return string
 */
function doa_get_fontawesome_css_url() {
	return doa_asset_url( 'vendor/fontawesome-free/css/all.min.css' );
}

/**
 * Font Awesome webfonts directory URL (self-hosted Free bundle).
 *
 * @return string
 */
function doa_get_fontawesome_webfonts_url() {
	return doa_asset_url( 'vendor/fontawesome-free/webfonts/' );
}

/**
 * Auth page keys that should never show a login-card logo.
 *
 * @return string[]
 */
function doa_get_auth_page_keys_without_logo() {
	return array(
		'login',
		'register',
		'forgot_password',
		'reset_password',
	);
}

/**
 * Resolve a plugin asset path, preferring minified builds in production.
 *
 * @param string $path Relative asset path.
 * @return string
 */
function doa_asset_path( $path ) {
	$path = ltrim( $path, '/' );

	if ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) {
		return $path;
	}

	$min_path = preg_replace( '/\.(js|css)$/', '.min.$1', $path );

	if ( $min_path && $min_path !== $path ) {
		$absolute = DOA_PLUGIN_DIR . 'assets/' . $min_path;
		if ( file_exists( $absolute ) ) {
			return $min_path;
		}
	}

	return $path;
}

/**
 * Get raw plugin settings from wp_options (never cached).
 *
 * @return array<string, mixed>
 */
function doa_get_raw_settings_option() {
	$settings = get_option( DOA_OPTION_SETTINGS, array() );

	return is_array( $settings ) ? $settings : array();
}

/**
 * Merge saved settings with defaults (excludes transient layer).
 *
 * @param array<string, mixed> $settings Saved settings from wp_options.
 * @return array<string, mixed>
 */
function doa_merge_settings_with_defaults( $settings ) {
	$defaults = DOA_Admin_Settings::get_defaults();
	$merged   = $defaults;

	foreach ( $defaults as $tab => $tab_defaults ) {
		if ( isset( $settings[ $tab ] ) && is_array( $settings[ $tab ] ) ) {
			$merged[ $tab ] = wp_parse_args( $settings[ $tab ], $tab_defaults );

			if ( 'email' === $tab && isset( $tab_defaults['templates'] ) && is_array( $tab_defaults['templates'] ) ) {
				$saved_templates = isset( $settings[ $tab ]['templates'] ) && is_array( $settings[ $tab ]['templates'] )
					? $settings[ $tab ]['templates']
					: array();

				$merged_templates = array();
				foreach ( $tab_defaults['templates'] as $template_key => $template_defaults ) {
					$merged_templates[ $template_key ] = wp_parse_args(
						$saved_templates[ $template_key ] ?? array(),
						$template_defaults
					);
				}
				$merged[ $tab ]['templates'] = $merged_templates;
			}
		}
	}

	return $merged;
}

/**
 * Always read API key settings fresh from wp_options (never from transients).
 *
 * @return array<string, mixed>
 */
function doa_get_fresh_api_keys_settings() {
	$defaults   = DOA_Admin_Settings::get_defaults();
	$api_defaults = $defaults['api_keys'] ?? array();
	$settings   = doa_get_raw_settings_option();
	$saved        = array();

	if ( isset( $settings['api_keys'] ) && is_array( $settings['api_keys'] ) ) {
		$saved = $settings['api_keys'];
	}

	return wp_parse_args( $saved, $api_defaults );
}

/**
 * Read a single API/integration credential directly from wp_options.
 *
 * @param string $key     Field key inside the api_keys tab.
 * @param mixed  $default Optional fallback.
 * @return mixed
 */
function doa_get_api_key_setting( $key, $default = '' ) {
	$api_keys = doa_get_fresh_api_keys_settings();

	if ( isset( $api_keys[ $key ] ) ) {
		return $api_keys[ $key ];
	}

	return $default;
}

/**
 * Clear all DOA plugin caches (transients, stats, runtime credentials).
 */
function doa_clear_all_cache() {
	DOA_Cache::flush_all();

	if ( class_exists( 'DOA_Admin_Stats' ) ) {
		DOA_Admin_Stats::flush_cache();
	}

	if ( class_exists( 'DOA_Categories' ) ) {
		DOA_Cache::forget( 'categories_api' );
	}

	if ( class_exists( 'DOA_Bunny' ) ) {
		DOA_Bunny::clear_credential_cache();
	}

	if ( class_exists( 'DOA_Square' ) ) {
		DOA_Square::clear_credential_cache();
	}

	wp_cache_delete( DOA_OPTION_SETTINGS, 'options' );

	/**
	 * Fires after all DOA plugin caches have been cleared.
	 */
	do_action( 'doa_cache_cleared' );
}

/**
 * Get all plugin settings merged with defaults.
 *
 * Non-sensitive tabs are cached for one hour. API keys are always loaded fresh.
 *
 * @return array<string, mixed>
 */
function doa_get_settings() {
	$merged = DOA_Cache::remember(
		'settings_merged',
		function () {
			return doa_merge_settings_with_defaults( doa_get_raw_settings_option() );
		},
		DOA_Cache::TTL_SETTINGS
	);

	if ( ! is_array( $merged ) ) {
		$merged = doa_merge_settings_with_defaults( array() );
	}

	$merged['api_keys'] = doa_get_fresh_api_keys_settings();

	return $merged;
}

/**
 * Get a single setting value.
 *
 * @param string $tab     Settings tab key.
 * @param string $key     Field key.
 * @param mixed  $default Optional fallback.
 * @return mixed
 */
function doa_get_setting( $tab, $key, $default = '' ) {
	if ( 'api_keys' === $tab ) {
		return doa_get_api_key_setting( $key, $default );
	}

	$settings = doa_get_settings();

	if ( isset( $settings[ $tab ][ $key ] ) ) {
		return $settings[ $tab ][ $key ];
	}

	return $default;
}

/**
 * Get permalink for an academy page by registry key or slug.
 *
 * @param string $key Registry key (e.g. login) or slug (e.g. academy-login).
 * @return string
 */
function doa_page_url( $key ) {
	$assigned_page_id = absint( doa_get_setting( 'pages', $key, 0 ) );

	if ( $assigned_page_id > 0 ) {
		$url = get_permalink( $assigned_page_id );
		if ( $url ) {
			return $url;
		}
	}

	$page_ids = get_option( DOA_OPTION_PAGE_IDS, array() );

	if ( ! is_array( $page_ids ) ) {
		$page_ids = array();
	}

	if ( isset( $page_ids[ $key ] ) ) {
		$url = get_permalink( (int) $page_ids[ $key ] );
		if ( $url ) {
			return $url;
		}
	}

	$pages = DOA_Pages_Registry::doa_get_pages();
	$slug  = $key;

	if ( isset( $pages[ $key ] ) ) {
		$slug = $pages[ $key ]['slug'];
	} else {
		$by_slug = DOA_Pages_Registry::doa_get_by_slug( $key );
		if ( $by_slug ) {
			$slug = $by_slug['slug'];
		}
	}

	$page = get_page_by_path( $slug );
	if ( $page ) {
		return get_permalink( $page );
	}

	return home_url( '/' . $slug . '/' );
}

/**
 * Whether the current request is an academy plugin page.
 *
 * @return bool
 */
function doa_is_academy_page() {
	if ( ! is_singular( 'page' ) ) {
		return false;
	}

	$post = get_queried_object();
	if ( ! $post instanceof WP_Post ) {
		return false;
	}

	$academy_meta = get_post_meta( $post->ID, DOA_META_ACADEMY_PAGE, true );
	if ( $academy_meta ) {
		return true;
	}

	foreach ( DOA_Pages_Registry::doa_get_pages() as $page ) {
		if ( $page['slug'] === $post->post_name ) {
			return true;
		}
	}

	$settings = doa_get_settings();
	if ( ! empty( $settings['pages'] ) && is_array( $settings['pages'] ) ) {
		$assigned_ids = array_filter( array_map( 'intval', $settings['pages'] ) );
		if ( in_array( (int) $post->ID, $assigned_ids, true ) ) {
			return true;
		}
	}

	$page_ids = get_option( DOA_OPTION_PAGE_IDS, array() );
	if ( ! is_array( $page_ids ) ) {
		return false;
	}

	return in_array( (int) $post->ID, array_map( 'intval', $page_ids ), true );
}

/**
 * Get all academy page IDs stored by the plugin.
 *
 * @return int[]
 */
function doa_get_page_ids() {
	$page_ids = get_option( DOA_OPTION_PAGE_IDS, array() );

	if ( ! is_array( $page_ids ) ) {
		return array();
	}

	return array_map( 'intval', $page_ids );
}

/**
 * Get the academy page registry key for the current request.
 *
 * @return string
 */
function doa_get_current_page_key() {
	if ( ! is_singular( 'page' ) ) {
		return '';
	}

	$post = get_queried_object();
	if ( ! $post instanceof WP_Post ) {
		return '';
	}

	$key = get_post_meta( $post->ID, DOA_META_PAGE_KEY, true );

	if ( is_string( $key ) && '' !== $key ) {
		return $key;
	}

	foreach ( DOA_Pages_Registry::doa_get_pages() as $page_key => $page ) {
		if ( $page['slug'] === $post->post_name ) {
			return $page_key;
		}
	}

	return '';
}

function doa_get_logo_url( $size = 'medium' ) {
	$logo_id = absint( doa_get_setting( 'branding', 'logo', 0 ) );

	if ( $logo_id < 1 ) {
		$logo_id = absint( doa_get_setting( 'general', 'logo', 0 ) );
	}

	if ( $logo_id < 1 ) {
		return '';
	}

	$url = wp_get_attachment_image_url( $logo_id, $size );

	if ( ! $url ) {
		return '';
	}

	$version = get_post_modified_time( 'U', true, $logo_id );

	if ( ! $version ) {
		$version = $logo_id;
	}

	return add_query_arg( 'v', (string) $version, $url );
}

/**
 * Get academy favicon URL from branding settings.
 *
 * @return string
 */
function doa_get_favicon_url() {
	$favicon_id = absint( doa_get_setting( 'branding', 'favicon', 0 ) );

	if ( $favicon_id < 1 ) {
		return '';
	}

	$url = wp_get_attachment_image_url( $favicon_id, 'full' );

	if ( ! $url ) {
		return '';
	}

	$version = get_post_modified_time( 'U', true, $favicon_id );

	if ( ! $version ) {
		$version = $favicon_id;
	}

	return add_query_arg( 'v', (string) $version, $url );
}

/**
 * Get academy display name from branding settings.
 *
 * @return string
 */
function doa_get_academy_name() {
	$name = sanitize_text_field( doa_get_setting( 'branding', 'academy_name', '' ) );

	if ( '' === $name ) {
		$name = sanitize_text_field( doa_get_setting( 'general', 'site_name', get_bloginfo( 'name' ) ) );
	}

	return $name ? $name : get_bloginfo( 'name' );
}

/**
 * Get selected Google Font family for academy pages.
 *
 * @return string
 */
function doa_get_academy_font() {
	$allowed = array_keys( DOA_Branding_Replacer::get_google_fonts() );
	$font    = sanitize_text_field( doa_get_setting( 'branding', 'google_font', 'Roboto' ) );

	return in_array( $font, $allowed, true ) ? $font : 'Roboto';
}

/**
 * Whether fake/test payments are enabled (Square not configured).
 *
 * @return bool
 */
function doa_fake_payments_enabled() {
	if ( DOA_Square::is_configured() || DOA_Square::is_payments_ready() ) {
		return (bool) apply_filters( 'doa_fake_payments_enabled', false );
	}

	return (bool) apply_filters( 'doa_fake_payments_enabled', true );
}

/**
 * Get the logged-in academy member row.
 *
 * @return object|null
 */
function doa_get_current_member() {
	if ( ! is_user_logged_in() ) {
		return null;
	}

	return DOA_Members::get_by_user_id( get_current_user_id() );
}

/**
 * Whether the current user has active academy access.
 *
 * @return bool
 */
function doa_user_has_active_access() {
	return 'active' === DOA_Access_Control::get_access_state();
}

/**
 * Whether the current user has an active subscription.
 *
 * @return bool
 */
function doa_user_has_active_subscription() {
	$member = doa_get_current_member();

	if ( ! $member ) {
		return false;
	}

	return DOA_Subscriptions::has_active_subscription( (int) $member->id );
}

/**
 * Get initials from a full name.
 *
 * @param string $full_name Full name.
 * @return string
 */
function doa_get_initials( $full_name ) {
	$name = trim( (string) $full_name );

	if ( '' === $name ) {
		return 'DO';
	}

	$parts = preg_split( '/\s+/', $name );

	if ( count( $parts ) >= 2 ) {
		return strtoupper( substr( $parts[0], 0, 1 ) . substr( $parts[ count( $parts ) - 1 ], 0, 1 ) );
	}

	return strtoupper( substr( $name, 0, 2 ) );
}

/**
 * Format a date for member-facing output.
 *
 * @param string $datetime MySQL datetime.
 * @return string
 */
function doa_format_date( $datetime ) {
	$timestamp = strtotime( $datetime );

	if ( ! $timestamp ) {
		return '';
	}

	return date_i18n( get_option( 'date_format' ), $timestamp );
}

/**
 * Human readable time diff.
 *
 * @param string $datetime MySQL datetime.
 * @return string
 */
function doa_human_time_diff( $datetime ) {
	$timestamp = strtotime( $datetime );

	if ( ! $timestamp ) {
		return '';
	}

	return sprintf(
		/* translators: %s: human time diff */
		__( '%s ago', 'dr-organics-academy' ),
		human_time_diff( $timestamp, current_time( 'timestamp' ) )
	);
}

/**
 * Get Bunny.net API key from plugin settings.
 *
 * @return string
 */
function doa_get_bunny_api_key() {
	return sanitize_text_field( doa_get_api_key_setting( 'bunny_api_key', '' ) );
}

/**
 * Get Bunny read-only API key (webhook signature validation).
 *
 * @return string
 */
function doa_get_bunny_readonly_api_key() {
	return sanitize_text_field( doa_get_api_key_setting( 'bunny_readonly_api_key', '' ) );
}

/**
 * Get Bunny.net account API key (api.bunny.net — optional, for webhook auto-sync).
 *
 * @return string
 */
function doa_get_bunny_account_api_key() {
	return sanitize_text_field( doa_get_api_key_setting( 'bunny_account_api_key', '' ) );
}

/**
 * Get Square API key (server-side only).
 *
 * @return string
 */
function doa_get_square_api_key() {
	return sanitize_text_field( doa_get_api_key_setting( 'square_api_key', '' ) );
}

/**
 * Get Square application ID.
 *
 * @return string
 */
function doa_get_square_application_id() {
	return sanitize_text_field( doa_get_api_key_setting( 'square_application_id', '' ) );
}

/**
 * Get Square location ID.
 *
 * @return string
 */
function doa_get_square_location_id() {
	return sanitize_text_field( doa_get_api_key_setting( 'square_location_id', '' ) );
}

/**
 * Get Square environment (production or sandbox).
 *
 * @return string
 */
function doa_get_square_environment() {
	$environment = sanitize_key( doa_get_api_key_setting( 'square_environment', 'production' ) );

	return in_array( $environment, array( 'production', 'sandbox' ), true ) ? $environment : 'production';
}

/**
 * Get Square webhook signature key.
 *
 * @return string
 */
function doa_get_square_webhook_signature_key() {
	return sanitize_text_field( doa_get_api_key_setting( 'square_webhook_signature_key', '' ) );
}

/**
 * Get Bunny Stream library ID from plugin settings.
 *
 * @return string
 */
function doa_get_bunny_library_id() {
	return sanitize_text_field( doa_get_api_key_setting( 'bunny_library_id', '' ) );
}

/**
 * Get Bunny token signing key (falls back to API key).
 *
 * @return string
 */
function doa_get_bunny_signing_key() {
	$token_key = sanitize_text_field( doa_get_api_key_setting( 'bunny_token_key', '' ) );

	if ( '' !== $token_key ) {
		return $token_key;
	}

	return doa_get_bunny_api_key();
}

/**
 * Get a currency symbol from an ISO code.
 *
 * @param string $currency Currency code.
 * @return string
 */
function doa_get_currency_symbol( $currency ) {
	$symbols = array(
		'GBP' => '£',
		'USD' => '$',
		'EUR' => '€',
	);

	$currency = strtoupper( sanitize_text_field( $currency ) );

	return $symbols[ $currency ] ?? $currency . ' ';
}
