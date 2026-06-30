<?php
/**
 * Sanitize DOA settings before saving to wp_options.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Settings_Sanitize
 */
class DOA_Settings_Sanitize {

	/**
	 * Sanitize settings array from the settings form.
	 *
	 * @param mixed $input Raw input from POST.
	 * @return array<string, mixed>
	 */
	public static function sanitize( $input ) {
		if ( ! is_array( $input ) ) {
			return DOA_Admin_Settings::get_defaults();
		}

		$existing = get_option( DOA_OPTION_SETTINGS, array() );
		if ( ! is_array( $existing ) ) {
			$existing = array();
		}

		$defaults = DOA_Admin_Settings::get_defaults();
		$output   = $defaults;

		foreach ( $defaults as $tab => $tab_defaults ) {
			if ( isset( $existing[ $tab ] ) && is_array( $existing[ $tab ] ) ) {
				$output[ $tab ] = wp_parse_args( $existing[ $tab ], $tab_defaults );
			}
		}

		if ( isset( $input['general'] ) && is_array( $input['general'] ) ) {
			$output['general'] = self::sanitize_general( $input['general'], $defaults['general'] );
		}

		if ( isset( $input['branding'] ) && is_array( $input['branding'] ) ) {
			$output['branding'] = self::sanitize_branding( $input['branding'], $defaults['branding'], $output['branding'] );
		}

		if ( isset( $input['api_keys'] ) && is_array( $input['api_keys'] ) ) {
			$output['api_keys'] = self::sanitize_api_keys( $input['api_keys'], $output['api_keys'] );
		}

		if ( isset( $input['email'] ) && is_array( $input['email'] ) ) {
			$output['email'] = self::sanitize_email( $input['email'], $output['email'] );
		}

		if ( isset( $input['subscriptions'] ) && is_array( $input['subscriptions'] ) ) {
			$output['subscriptions'] = self::sanitize_subscriptions( $input['subscriptions'], $defaults['subscriptions'] );
		}

		if ( isset( $input['pages'] ) && is_array( $input['pages'] ) ) {
			$output['pages'] = self::sanitize_pages( $input['pages'], $output['pages'] );
		}

		if ( isset( $input['member_sidebar'] ) && is_array( $input['member_sidebar'] ) ) {
			$output['member_sidebar'] = self::sanitize_member_sidebar(
				$input['member_sidebar'],
				$defaults['member_sidebar'],
				$output['member_sidebar']
			);
		}

		return $output;
	}

	/**
	 * @param array<string, mixed> $input    Raw tab input.
	 * @param array<string, mixed> $defaults Tab defaults.
	 * @return array<string, mixed>
	 */
	private static function sanitize_general( $input, $defaults ) {
		if ( ! is_array( $input ) ) {
			return $defaults;
		}

		return array(
			'site_name'           => sanitize_text_field( $input['site_name'] ?? '' ),
			'logo'                => absint( $input['logo'] ?? 0 ),
			'logo_width_desktop'  => max( 0, absint( $input['logo_width_desktop'] ?? $defaults['logo_width_desktop'] ) ),
			'logo_height_desktop' => max( 0, absint( $input['logo_height_desktop'] ?? $defaults['logo_height_desktop'] ) ),
			'logo_width_laptop'   => max( 0, absint( $input['logo_width_laptop'] ?? $defaults['logo_width_laptop'] ) ),
			'logo_height_laptop'  => max( 0, absint( $input['logo_height_laptop'] ?? $defaults['logo_height_laptop'] ) ),
			'logo_width_mobile'   => max( 0, absint( $input['logo_width_mobile'] ?? $defaults['logo_width_mobile'] ) ),
			'logo_height_mobile'  => max( 0, absint( $input['logo_height_mobile'] ?? $defaults['logo_height_mobile'] ) ),
		);
	}

	/**
	 * @param array<string, mixed> $input    Raw tab input.
	 * @param array<string, mixed> $defaults Tab defaults.
	 * @param array<string, mixed> $existing Existing saved tab values.
	 * @return array<string, mixed>
	 */
	private static function sanitize_branding( $input, $defaults, $existing ) {
		if ( ! is_array( $input ) ) {
			return wp_parse_args( $existing, $defaults );
		}

		$allowed_fonts = array_keys( DOA_Branding_Replacer::get_google_fonts() );
		$google_font   = sanitize_text_field( $input['google_font'] ?? $defaults['google_font'] );

		if ( ! in_array( $google_font, $allowed_fonts, true ) ) {
			$google_font = $defaults['google_font'];
		}

		$history = array();

		if ( isset( $existing['color_replacements'] ) && is_array( $existing['color_replacements'] ) ) {
			$history = self::sanitize_color_replacement_history( $existing['color_replacements'] );
		}

		return array(
			'academy_name'       => sanitize_text_field( $input['academy_name'] ?? $defaults['academy_name'] ),
			'logo'               => absint( $input['logo'] ?? 0 ),
			'favicon'            => absint( $input['favicon'] ?? 0 ),
			'google_font'        => $google_font,
			'color_replacements' => $history,
		);
	}

	/**
	 * Normalize saved color replacement history rows.
	 *
	 * @param array<int, mixed> $history Raw history rows.
	 * @return array<int, array<string, mixed>>
	 */
	private static function sanitize_color_replacement_history( $history ) {
		$output = array();

		foreach ( $history as $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}

			$find    = sanitize_hex_color( $entry['find'] ?? '' );
			$replace = sanitize_hex_color( $entry['replace'] ?? '' );

			if ( ! $find || ! $replace || $find === $replace ) {
				continue;
			}

			$output[] = array(
				'id'          => sanitize_text_field( $entry['id'] ?? uniqid( 'doa_', true ) ),
				'find'        => strtolower( $find ),
				'replace'     => strtolower( $replace ),
				'files_count' => absint( $entry['files_count'] ?? 0 ),
				'date'        => sanitize_text_field( $entry['date'] ?? '' ),
				'user'        => absint( $entry['user'] ?? 0 ),
			);
		}

		return $output;
	}

	/**
	 * Build one color replacement history entry.
	 *
	 * @param string $find    Color to find.
	 * @param string $replace Replacement color.
	 * @return array<string, mixed>
	 */
	private static function make_color_replacement_entry( $find, $replace ) {
		return array(
			'id'          => uniqid( 'doa_', true ),
			'find'        => strtolower( $find ),
			'replace'     => strtolower( $replace ),
			'files_count' => 0,
			'date'        => current_time( 'mysql' ),
			'user'        => get_current_user_id(),
		);
	}

	/**
	 * @param array<string, mixed> $input    Raw tab input.
	 * @param array<string, mixed> $existing Existing saved values.
	 * @return array<string, mixed>
	 */
	private static function sanitize_api_keys( $input, $existing ) {
		if ( ! is_array( $input ) ) {
			return $existing;
		}

		$square_key    = sanitize_text_field( $input['square_api_key'] ?? '' );
		$bunny_key     = sanitize_text_field( $input['bunny_api_key'] ?? '' );
		$token_key     = sanitize_text_field( $input['bunny_token_key'] ?? '' );
		$signature_key = isset( $input['square_webhook_signature_key'] ) ? (string) $input['square_webhook_signature_key'] : '';

		if ( '' === trim( $signature_key ) ) {
			$signature_key = (string) ( $existing['square_webhook_signature_key'] ?? '' );
		} else {
			$signature_key = sanitize_text_field( $signature_key );
		}

		$environment = sanitize_key( $input['square_environment'] ?? ( $existing['square_environment'] ?? 'production' ) );
		if ( ! in_array( $environment, array( 'production', 'sandbox' ), true ) ) {
			$environment = 'production';
		}

		$webhook_token = sanitize_text_field( $existing['square_webhook_token'] ?? '' );
		if ( '' === $webhook_token ) {
			$webhook_token = wp_generate_password( 32, false, false );
		}

		$bunny_webhook_token = sanitize_text_field( $existing['bunny_webhook_token'] ?? '' );
		if ( '' === $bunny_webhook_token ) {
			$bunny_webhook_token = wp_generate_password( 32, false, false );
		}

		$readonly_key = sanitize_text_field( $input['bunny_readonly_api_key'] ?? '' );
		if ( '' === $readonly_key ) {
			$readonly_key = sanitize_text_field( $existing['bunny_readonly_api_key'] ?? '' );
		}

		$account_key = sanitize_text_field( $input['bunny_account_api_key'] ?? '' );
		if ( '' === $account_key ) {
			$account_key = sanitize_text_field( $existing['bunny_account_api_key'] ?? '' );
		}

		$library_id = sanitize_text_field( $input['bunny_library_id'] ?? ( $existing['bunny_library_id'] ?? '' ) );
		$credentials_changed = ( '' !== $bunny_key )
			|| ( $library_id !== sanitize_text_field( $existing['bunny_library_id'] ?? '' ) );

		$location_id = sanitize_text_field( $input['square_location_id'] ?? ( $existing['square_location_id'] ?? '' ) );
		$square_credentials_changed = ( '' !== $square_key )
			|| ( $location_id !== sanitize_text_field( $existing['square_location_id'] ?? '' ) )
			|| ( $environment !== sanitize_key( $existing['square_environment'] ?? 'production' ) );

		return array(
			'square_environment'           => $environment,
			'square_application_id'        => sanitize_text_field( $input['square_application_id'] ?? ( $existing['square_application_id'] ?? '' ) ),
			'square_api_key'               => '' !== $square_key ? $square_key : sanitize_text_field( $existing['square_api_key'] ?? '' ),
			'square_location_id'           => $location_id,
			'square_webhook_signature_key' => $signature_key,
			'square_webhook_token'         => $webhook_token,
			'square_connection_verified'   => $square_credentials_changed ? 0 : (int) ( $existing['square_connection_verified'] ?? 0 ),
			'square_connection_message'    => $square_credentials_changed ? '' : sanitize_text_field( $existing['square_connection_message'] ?? '' ),
			'square_connection_tested_at'  => $square_credentials_changed ? '' : sanitize_text_field( $existing['square_connection_tested_at'] ?? '' ),
			'bunny_api_key'                => '' !== $bunny_key ? $bunny_key : sanitize_text_field( $existing['bunny_api_key'] ?? '' ),
			'bunny_library_id'             => $library_id,
			'bunny_token_key'              => '' !== $token_key ? $token_key : sanitize_text_field( $existing['bunny_token_key'] ?? '' ),
			'bunny_cdn_hostname'           => sanitize_text_field( $input['bunny_cdn_hostname'] ?? ( $existing['bunny_cdn_hostname'] ?? '' ) ),
			'bunny_webhook_token'          => $bunny_webhook_token,
			'bunny_readonly_api_key'       => $readonly_key,
			'bunny_account_api_key'        => $account_key,
			'bunny_connection_verified'    => $credentials_changed ? 0 : (int) ( $existing['bunny_connection_verified'] ?? 0 ),
			'bunny_connection_message'     => $credentials_changed ? '' : sanitize_text_field( $existing['bunny_connection_message'] ?? '' ),
			'bunny_connection_tested_at'   => $credentials_changed ? '' : sanitize_text_field( $existing['bunny_connection_tested_at'] ?? '' ),
		);
	}

	/**
	 * @param array<string, mixed> $input    Raw tab input.
	 * @param array<string, mixed> $existing Existing saved values.
	 * @return array<string, mixed>
	 */
	private static function sanitize_email( $input, $existing ) {
		if ( ! is_array( $input ) ) {
			return $existing;
		}

		$admin_email = sanitize_email( $input['admin_email'] ?? '' );

		if ( ! is_email( $admin_email ) ) {
			$admin_email = sanitize_email( $existing['admin_email'] ?? '' );
		}

		if ( ! is_email( $admin_email ) ) {
			$admin_email = sanitize_email( $existing['sender_email'] ?? get_bloginfo( 'admin_email' ) );
		}

		$sender_email = sanitize_email( $input['sender_email'] ?? '' );
		if ( ! is_email( $sender_email ) ) {
			$sender_email = sanitize_email( $existing['sender_email'] ?? $admin_email );
		}

		$sender_name = sanitize_text_field( $input['sender_name'] ?? ( $existing['sender_name'] ?? get_bloginfo( 'name' ) ) );

		return array(
			'admin_email'     => $admin_email,
			'sender_name'     => $sender_name,
			'sender_email'    => $sender_email,
			'smtp_enabled'    => (int) ( $existing['smtp_enabled'] ?? 0 ),
			'smtp_host'       => sanitize_text_field( $existing['smtp_host'] ?? '' ),
			'smtp_port'       => (string) absint( $existing['smtp_port'] ?? 587 ),
			'smtp_encryption' => sanitize_key( $existing['smtp_encryption'] ?? 'tls' ),
			'smtp_username'   => sanitize_text_field( $existing['smtp_username'] ?? '' ),
			'smtp_password'   => (string) ( $existing['smtp_password'] ?? '' ),
			'templates'       => self::sanitize_email_templates( $input['templates'] ?? array(), $existing['templates'] ?? array() ),
		);
	}

	/**
	 * Sanitize editable email templates.
	 *
	 * @param mixed                $input    Raw templates input.
	 * @param array<string, mixed> $existing Existing templates.
	 * @return array<string, array<string, mixed>>
	 */
	private static function sanitize_email_templates( $input, $existing ) {
		$defaults = DOA_Email_Types::get_default_templates();
		$output   = array();

		if ( ! is_array( $input ) ) {
			$input = array();
		}

		foreach ( $defaults as $key => $default_template ) {
			$current = array();

			if ( isset( $existing[ $key ] ) && is_array( $existing[ $key ] ) ) {
				$current = $existing[ $key ];
			}

			$raw = isset( $input[ $key ] ) && is_array( $input[ $key ] ) ? $input[ $key ] : array();

			$output[ $key ] = array(
				'enabled' => empty( $raw['enabled'] ) ? 0 : 1,
				'subject' => sanitize_text_field( $raw['subject'] ?? ( $current['subject'] ?? $default_template['subject'] ) ),
				'body'    => sanitize_textarea_field( $raw['body'] ?? ( $current['body'] ?? $default_template['body'] ) ),
			);
		}

		return $output;
	}

	/**
	 * @param array<string, mixed> $input    Raw tab input.
	 * @param array<string, mixed> $defaults Tab defaults.
	 * @return array<string, mixed>
	 */
	private static function sanitize_subscriptions( $input, $defaults ) {
		if ( ! is_array( $input ) ) {
			return $defaults;
		}

		$price = isset( $input['monthly_price'] ) ? $input['monthly_price'] : $defaults['monthly_price'];
		$price = is_numeric( $price ) ? (string) $price : $defaults['monthly_price'];
		$currency = strtoupper( sanitize_text_field( $input['currency'] ?? $defaults['currency'] ) );
		$plan_name = 'Academy Monthly';
		$new_hash = md5( $plan_name . '|' . $price . '|' . $currency );
		$old_hash = sanitize_text_field( $defaults['square_catalog_hash'] ?? '' );

		$output = array(
			'monthly_price' => sanitize_text_field( $price ),
			'currency'      => $currency,
			'trial_days'    => max( 0, absint( $input['trial_days'] ?? 0 ) ),
		);

		if ( $new_hash === $old_hash ) {
			$output['square_subscription_plan_id'] = sanitize_text_field( $defaults['square_subscription_plan_id'] ?? '' );
			$output['square_plan_variation_id']    = sanitize_text_field( $defaults['square_plan_variation_id'] ?? '' );
			$output['square_catalog_hash']         = $old_hash;
		} else {
			$output['square_subscription_plan_id'] = '';
			$output['square_plan_variation_id']    = '';
			$output['square_catalog_hash']         = '';
		}

		return $output;
	}

	/**
	 * @param array<string, mixed> $input    Raw tab input.
	 * @param array<string, mixed> $defaults Tab defaults.
	 * @return array<string, int>
	 */
	private static function sanitize_pages( $input, $defaults ) {
		$output = $defaults;

		if ( ! is_array( $input ) ) {
			return $output;
		}

		foreach ( $defaults as $key => $default_value ) {
			if ( isset( $input[ $key ] ) ) {
				$output[ $key ] = absint( $input[ $key ] );
			}
		}

		return $output;
	}

	/**
	 * @param array<string, mixed> $input    Raw tab input.
	 * @param array<string, mixed> $defaults Tab defaults.
	 * @param array<string, int>   $existing Previously saved values.
	 * @return array<string, int>
	 */
	private static function sanitize_member_sidebar( $input, $defaults, $existing ) {
		unset( $input['_submitted'] );

		$output = $defaults;

		if ( ! is_array( $input ) ) {
			return is_array( $existing ) ? $existing : $output;
		}

		foreach ( array_keys( $defaults ) as $key ) {
			$output[ $key ] = ! empty( $input[ $key ] ) ? 1 : 0;
		}

		$enabled_count = array_sum( array_map( 'intval', $output ) );

		if ( $enabled_count < 1 ) {
			add_settings_error(
				DOA_Admin_Settings::SETTINGS_GROUP,
				'doa_member_sidebar_min_one',
				__( 'This is not possible. Please keep at least one member sidebar page enabled.', 'dr-organics-academy' ),
				'error'
			);

			return is_array( $existing ) ? $existing : $defaults;
		}

		return $output;
	}

	/**
	 * Sanitize a hex color or return the default.
	 *
	 * @param string $color   Raw color value.
	 * @param string $default Fallback color.
	 * @return string
	 */
	private static function sanitize_hex_color_or_default( $color, $default ) {
		$sanitized = self::normalize_hex_color_input( $color );

		return $sanitized ? $sanitized : $default;
	}

	/**
	 * Normalize a user-entered hex color value.
	 *
	 * @param string $color Raw color value.
	 * @return string
	 */
	private static function normalize_hex_color_input( $color ) {
		$color = trim( (string) $color );

		if ( '' === $color ) {
			return '';
		}

		if ( '#' !== $color[0] ) {
			$color = '#' . $color;
		}

		return sanitize_hex_color( $color ) ? strtolower( sanitize_hex_color( $color ) ) : '';
	}
}
