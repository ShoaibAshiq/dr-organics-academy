<?php
/**
 * Bunny.net Stream API client.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Bunny
 */
class DOA_Bunny {

	const API_BASE = 'https://video.bunnycdn.com';
	const EMBED_BASE = 'https://iframe.mediadelivery.net/embed';

	/**
	 * Temporary credentials used while testing a connection.
	 *
	 * @var array{api_key?:string,library_id?:string}|null
	 */
	private static $runtime_credentials = null;

	/**
	 * Whether Bunny credentials are configured.
	 *
	 * @param array<string, string> $overrides Optional credential overrides.
	 * @return bool
	 */
	public static function is_configured( $overrides = array() ) {
		return '' !== self::resolve_api_key( $overrides ) && '' !== self::resolve_library_id( $overrides );
	}

	/**
	 * Resolve the Bunny API key from overrides, runtime context, or saved settings.
	 *
	 * @param array<string, string> $overrides Optional credential overrides.
	 * @return string
	 */
	private static function resolve_api_key( $overrides = array() ) {
		if ( ! empty( $overrides['bunny_api_key'] ) ) {
			return sanitize_text_field( $overrides['bunny_api_key'] );
		}

		if ( is_array( self::$runtime_credentials ) && ! empty( self::$runtime_credentials['api_key'] ) ) {
			return sanitize_text_field( self::$runtime_credentials['api_key'] );
		}

		return doa_get_bunny_api_key();
	}

	/**
	 * Resolve the Bunny library ID from overrides, runtime context, or saved settings.
	 *
	 * @param array<string, string> $overrides Optional credential overrides.
	 * @return string
	 */
	private static function resolve_library_id( $overrides = array() ) {
		if ( ! empty( $overrides['bunny_library_id'] ) ) {
			return sanitize_text_field( $overrides['bunny_library_id'] );
		}

		if ( is_array( self::$runtime_credentials ) && ! empty( self::$runtime_credentials['library_id'] ) ) {
			return sanitize_text_field( self::$runtime_credentials['library_id'] );
		}

		return doa_get_bunny_library_id();
	}

	/**
	 * Resolve the Bunny account API key (api.bunny.net — not the Stream library key).
	 *
	 * @param array<string, string> $overrides Optional credential overrides.
	 * @return string
	 */
	private static function resolve_account_api_key( $overrides = array() ) {
		if ( ! empty( $overrides['bunny_account_api_key'] ) ) {
			return sanitize_text_field( $overrides['bunny_account_api_key'] );
		}

		if ( is_array( self::$runtime_credentials ) && ! empty( self::$runtime_credentials['account_api_key'] ) ) {
			return sanitize_text_field( self::$runtime_credentials['account_api_key'] );
		}

		return doa_get_bunny_account_api_key();
	}

	/**
	 * Use temporary credentials for subsequent API calls in this request.
	 *
	 * @param string $api_key    Bunny API key.
	 * @param string $library_id Bunny library ID.
	 */
	private static function use_runtime_credentials( $api_key, $library_id, $account_api_key = '' ) {
		self::$runtime_credentials = array(
			'api_key'         => sanitize_text_field( $api_key ),
			'library_id'      => sanitize_text_field( $library_id ),
			'account_api_key' => sanitize_text_field( $account_api_key ),
		);
	}

	/**
	 * Clear temporary credentials after a connection test or cache flush.
	 */
	public static function clear_credential_cache() {
		self::clear_runtime_credentials();
	}

	/**
	 * Clear temporary credentials after a connection test.
	 */
	private static function clear_runtime_credentials() {
		self::$runtime_credentials = null;
	}

	/**
	 * Persist credentials that were used in a successful connection test.
	 *
	 * @param array<string, string> $overrides Submitted credential overrides.
	 */
	public static function persist_test_credentials( $overrides ) {
		if ( ! is_array( $overrides ) ) {
			return;
		}

		$settings = get_option( DOA_OPTION_SETTINGS, array() );

		if ( ! is_array( $settings ) ) {
			$settings = array();
		}

		if ( ! isset( $settings['api_keys'] ) || ! is_array( $settings['api_keys'] ) ) {
			$settings['api_keys'] = array();
		}

		if ( ! empty( $overrides['bunny_api_key'] ) ) {
			$settings['api_keys']['bunny_api_key'] = sanitize_text_field( $overrides['bunny_api_key'] );
		}

		if ( ! empty( $overrides['bunny_library_id'] ) ) {
			$settings['api_keys']['bunny_library_id'] = sanitize_text_field( $overrides['bunny_library_id'] );
		}

		if ( ! empty( $overrides['bunny_token_key'] ) ) {
			$settings['api_keys']['bunny_token_key'] = sanitize_text_field( $overrides['bunny_token_key'] );
		}

		if ( ! empty( $overrides['bunny_cdn_hostname'] ) ) {
			$settings['api_keys']['bunny_cdn_hostname'] = sanitize_text_field( $overrides['bunny_cdn_hostname'] );
		}

		if ( array_key_exists( 'bunny_account_api_key', $overrides ) ) {
			$settings['api_keys']['bunny_account_api_key'] = ! empty( $overrides['bunny_account_api_key'] )
				? sanitize_text_field( $overrides['bunny_account_api_key'] )
				: '';
		}

		update_option( DOA_OPTION_SETTINGS, $settings );
	}

	/**
	 * Whether the last Bunny connection test succeeded.
	 *
	 * @return bool
	 */
	public static function is_connection_verified() {
		return self::is_configured() && (bool) doa_get_setting( 'api_keys', 'bunny_connection_verified', false );
	}

	/**
	 * Get the webhook endpoint URL for Bunny Stream library settings.
	 *
	 * @return string
	 */
	public static function get_webhook_url() {
		$token = self::get_webhook_token();

		if ( '' === $token ) {
			$token = self::ensure_webhook_token();
		}

		return add_query_arg(
			'token',
			rawurlencode( $token ),
			rest_url( 'doa/v1/bunny-webhook' )
		);
	}

	/**
	 * Get the saved webhook URL token.
	 *
	 * @return string
	 */
	public static function get_webhook_token() {
		return sanitize_text_field( doa_get_setting( 'api_keys', 'bunny_webhook_token', '' ) );
	}

	/**
	 * Ensure a webhook token exists in saved settings.
	 *
	 * @return string
	 */
	public static function ensure_webhook_token() {
		$token = self::get_webhook_token();

		if ( '' !== $token ) {
			return $token;
		}

		return self::save_webhook_token( wp_generate_password( 32, false, false ) );
	}

	/**
	 * Regenerate the webhook URL token.
	 *
	 * @return string New webhook URL.
	 */
	public static function regenerate_webhook_token() {
		self::save_webhook_token( wp_generate_password( 32, false, false ) );

		return self::get_webhook_url();
	}

	/**
	 * Persist a webhook token in plugin settings.
	 *
	 * @param string $token Webhook token.
	 * @return string
	 */
	private static function save_webhook_token( $token ) {
		$settings = get_option( DOA_OPTION_SETTINGS, array() );

		if ( ! is_array( $settings ) ) {
			$settings = array();
		}

		if ( ! isset( $settings['api_keys'] ) || ! is_array( $settings['api_keys'] ) ) {
			$settings['api_keys'] = array();
		}

		$settings['api_keys']['bunny_webhook_token'] = sanitize_text_field( $token );
		update_option( DOA_OPTION_SETTINGS, $settings );

		return sanitize_text_field( $token );
	}

	/**
	 * Store Bunny connection test results.
	 *
	 * @param bool   $verified Whether the test passed.
	 * @param string $message  Human-readable result message.
	 */
	public static function save_connection_status( $verified, $message ) {
		$settings = get_option( DOA_OPTION_SETTINGS, array() );

		if ( ! is_array( $settings ) ) {
			$settings = array();
		}

		if ( ! isset( $settings['api_keys'] ) || ! is_array( $settings['api_keys'] ) ) {
			$settings['api_keys'] = array();
		}

		$settings['api_keys']['bunny_connection_verified'] = $verified ? 1 : 0;
		$settings['api_keys']['bunny_connection_message']  = sanitize_text_field( $message );
		$settings['api_keys']['bunny_connection_tested_at']  = current_time( 'mysql' );

		update_option( DOA_OPTION_SETTINGS, $settings );
	}

	/**
	 * Get the last Bunny connection test message.
	 *
	 * @return string
	 */
	public static function get_connection_message() {
		return sanitize_text_field( doa_get_setting( 'api_keys', 'bunny_connection_message', '' ) );
	}

	/**
	 * Verify a Bunny Stream webhook signature.
	 *
	 * @param string $raw_body   Raw request body.
	 * @param string $signature  Signature header value.
	 * @param string $version    Signature version header.
	 * @param string $algorithm  Signature algorithm header.
	 * @return bool
	 */
	public static function verify_webhook_signature( $raw_body, $signature, $version, $algorithm ) {
		$secret = doa_get_bunny_readonly_api_key();

		if ( '' === $secret || '' === $signature ) {
			return false;
		}

		if ( 'v1' !== $version || 'hmac-sha256' !== $algorithm ) {
			return false;
		}

		$signature = strtolower( $signature );

		if ( 64 !== strlen( $signature ) || ! ctype_xdigit( $signature ) ) {
			return false;
		}

		$expected = hash_hmac( 'sha256', $raw_body, $secret );

		return hash_equals( $expected, $signature );
	}

	/**
	 * Test Bunny API access and sync the webhook URL to the video library.
	 *
	 * @param array<string, string> $overrides Optional values from the settings form.
	 * @return array{success:bool,message:string,checks:array<string,array{ok:bool,message:string}>}
	 */
	public static function test_connection( $overrides = array() ) {
		$overrides  = is_array( $overrides ) ? $overrides : array();
		$api_key    = self::resolve_api_key( $overrides );
		$library_id = self::resolve_library_id( $overrides );

		$checks = array(
			'api'     => array(
				'ok'      => false,
				'message' => __( 'API key and library ID are required.', 'dr-organics-academy' ),
			),
			'webhook' => array(
				'ok'      => false,
				'message' => __( 'Webhook URL has not been checked yet.', 'dr-organics-academy' ),
			),
		);

		if ( '' === $api_key || '' === $library_id ) {
			$message = __( 'Enter your Bunny.net API key and Video Library ID in the fields above, then click Test Connection.', 'dr-organics-academy' );
			self::save_connection_status( false, $message );

			return array(
				'success' => false,
				'message' => $message,
				'checks'  => $checks,
			);
		}

		// During a connection test, only use an account key typed in the form — not a saved DB value.
		$account_api_key = '';
		if ( ! empty( $overrides['bunny_account_api_key'] ) ) {
			$account_api_key = sanitize_text_field( $overrides['bunny_account_api_key'] );
		}

		self::use_runtime_credentials( $api_key, $library_id, $account_api_key );

		$list = self::request( 'GET', '/library/' . rawurlencode( $library_id ) . '/videos?page=1&itemsPerPage=1&orderBy=date' );

		if ( is_wp_error( $list ) ) {
			self::clear_runtime_credentials();
			$checks['api']['message'] = $list->get_error_message();
			self::save_connection_status( false, $checks['api']['message'] );

			return array(
				'success' => false,
				'message' => $checks['api']['message'],
				'checks'  => $checks,
			);
		}

		$checks['api'] = array(
			'ok'      => true,
			'message' => __( 'Connected to Bunny.net Stream API.', 'dr-organics-academy' ),
		);

		$checks['webhook'] = array(
			'ok'      => true,
			'message' => __( 'Webhook configured in Bunny → Stream → your library → API.', 'dr-organics-academy' ),
		);

		if ( '' !== $account_api_key ) {
			$library = self::get_library_details();

			if ( is_wp_error( $library ) ) {
				$checks['webhook']['message'] = __( 'Stream connected. Webhook is set in Bunny manually. Account API Key was not accepted — leave it empty if you configure the webhook yourself.', 'dr-organics-academy' );
			} else {
				if ( ! empty( $library['ReadOnlyApiKey'] ) ) {
					self::save_readonly_api_key( sanitize_text_field( $library['ReadOnlyApiKey'] ) );
				}

				self::maybe_save_cdn_hostname( $library );

				$sync = self::sync_webhook_url();

				if ( is_wp_error( $sync ) ) {
					$checks['webhook']['message'] = __( 'Stream connected. Webhook is set in Bunny manually (auto-sync did not run).', 'dr-organics-academy' );
				} else {
					$checks['webhook']['message'] = __( 'Webhook URL registered with Bunny.net automatically.', 'dr-organics-academy' );
				}
			}
		}

		$success = $checks['api']['ok'];
		$message = $success
			? __( 'Bunny.net Stream is connected and ready.', 'dr-organics-academy' )
			: ( $checks['api']['message'] ?: $checks['webhook']['message'] );

		self::clear_runtime_credentials();

		if ( $success ) {
			self::persist_test_credentials( $overrides );
		}

		self::save_connection_status( $success, $message );

		return array(
			'success' => $success,
			'message' => $message,
			'checks'  => $checks,
		);
	}

	/**
	 * Fetch Bunny video library settings (includes ReadOnly API key).
	 *
	 * @return array<string, mixed>|WP_Error
	 */
	public static function get_library_details() {
		$library_id = self::resolve_library_id();
		$api_key    = self::resolve_account_api_key();

		if ( '' === $library_id || '' === $api_key ) {
			return new WP_Error( 'doa_bunny_not_configured', __( 'Bunny.net account API key and library ID are required for library settings.', 'dr-organics-academy' ) );
		}

		$response   = wp_remote_get(
			'https://api.bunny.net/videolibrary/' . absint( $library_id ),
			array(
				'timeout' => 30,
				'headers' => array(
					'AccessKey' => $api_key,
					'Accept'    => 'application/json',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( $code < 200 || $code >= 300 || ! is_array( $data ) ) {
			$message = __( 'Could not load Bunny video library settings.', 'dr-organics-academy' );

			if ( is_array( $data ) && ! empty( $data['Message'] ) ) {
				$message = sanitize_text_field( $data['Message'] );
			}

			return new WP_Error( 'doa_bunny_library_error', $message, array( 'status' => $code ) );
		}

		return $data;
	}

	/**
	 * Resolve the Bunny pull zone hostname used for thumbnails.
	 *
	 * @return string
	 */
	public static function get_cdn_hostname() {
		$cdn = trim( (string) doa_get_setting( 'api_keys', 'bunny_cdn_hostname', '' ) );

		if ( '' !== $cdn ) {
			return self::normalize_cdn_hostname( $cdn );
		}

		$cached = DOA_Cache::remember(
			'bunny_cdn_hostname',
			function () {
				$library = self::get_library_details();

				if ( is_wp_error( $library ) ) {
					return '';
				}

				$hostname = '';

				if ( ! empty( $library['Hostname'] ) ) {
					$hostname = sanitize_text_field( $library['Hostname'] );
				} elseif ( ! empty( $library['PullZoneHostname'] ) ) {
					$hostname = sanitize_text_field( $library['PullZoneHostname'] );
				}

				return self::normalize_cdn_hostname( $hostname );
			},
			DOA_Cache::TTL_LONG
		);

		return is_string( $cached ) ? $cached : '';
	}

	/**
	 * Build a Bunny Stream thumbnail URL for a video GUID.
	 *
	 * @param string $guid Bunny video GUID.
	 * @return string
	 */
	public static function build_thumbnail_url( $guid ) {
		$guid = sanitize_text_field( $guid );

		if ( '' === $guid ) {
			return '';
		}

		$cdn = self::get_cdn_hostname();

		if ( '' === $cdn ) {
			return '';
		}

		return 'https://' . trailingslashit( $cdn ) . $guid . '/thumbnail.jpg';
	}

	/**
	 * Normalize a CDN hostname value from settings or Bunny API.
	 *
	 * @param string $hostname Raw hostname.
	 * @return string
	 */
	private static function normalize_cdn_hostname( $hostname ) {
		$hostname = trim( (string) $hostname );

		if ( '' === $hostname ) {
			return '';
		}

		return untrailingslashit( preg_replace( '#^https?://#i', '', $hostname ) );
	}

	/**
	 * Save Bunny CDN hostname from library settings when missing locally.
	 *
	 * @param array<string, mixed> $library Bunny library payload.
	 */
	private static function maybe_save_cdn_hostname( $library ) {
		if ( ! is_array( $library ) ) {
			return;
		}

		$hostname = '';

		if ( ! empty( $library['Hostname'] ) ) {
			$hostname = self::normalize_cdn_hostname( $library['Hostname'] );
		} elseif ( ! empty( $library['PullZoneHostname'] ) ) {
			$hostname = self::normalize_cdn_hostname( $library['PullZoneHostname'] );
		}

		if ( '' === $hostname ) {
			return;
		}

		$settings = get_option( DOA_OPTION_SETTINGS, array() );

		if ( ! is_array( $settings ) ) {
			$settings = array();
		}

		if ( ! isset( $settings['api_keys'] ) || ! is_array( $settings['api_keys'] ) ) {
			$settings['api_keys'] = array();
		}

		if ( ! empty( $settings['api_keys']['bunny_cdn_hostname'] ) ) {
			return;
		}

		$settings['api_keys']['bunny_cdn_hostname'] = $hostname;
		update_option( DOA_OPTION_SETTINGS, $settings );
		DOA_Cache::forget( 'bunny_cdn_hostname' );
	}

	/**
	 * Push the plugin webhook URL to Bunny Stream library settings.
	 *
	 * @return true|WP_Error
	 */
	public static function sync_webhook_url() {
		$library_id = self::resolve_library_id();
		$api_key    = self::resolve_account_api_key();

		if ( '' === $library_id || '' === $api_key ) {
			return new WP_Error( 'doa_bunny_not_configured', __( 'Bunny.net account API key and library ID are required to sync the webhook.', 'dr-organics-academy' ) );
		}

		$response   = wp_remote_post(
			'https://api.bunny.net/videolibrary/' . absint( $library_id ),
			array(
				'timeout' => 30,
				'headers' => array(
					'AccessKey'    => $api_key,
					'Content-Type' => 'application/json',
					'Accept'       => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'WebhookUrl' => self::get_webhook_url(),
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );

		if ( $code < 200 || $code >= 300 ) {
			$data    = json_decode( wp_remote_retrieve_body( $response ), true );
			$message = __( 'Bunny.net rejected the webhook URL update.', 'dr-organics-academy' );

			if ( is_array( $data ) && ! empty( $data['Message'] ) ) {
				$message = sanitize_text_field( $data['Message'] );
			}

			return new WP_Error( 'doa_bunny_webhook_sync_failed', $message, array( 'status' => $code ) );
		}

		return true;
	}

	/**
	 * Save the Bunny read-only API key used for webhook signature validation.
	 *
	 * @param string $key Read-only API key.
	 */
	private static function save_readonly_api_key( $key ) {
		if ( '' === $key ) {
			return;
		}

		$settings = get_option( DOA_OPTION_SETTINGS, array() );

		if ( ! is_array( $settings ) ) {
			$settings = array();
		}

		if ( ! isset( $settings['api_keys'] ) || ! is_array( $settings['api_keys'] ) ) {
			$settings['api_keys'] = array();
		}

		$settings['api_keys']['bunny_readonly_api_key'] = sanitize_text_field( $key );
		update_option( DOA_OPTION_SETTINGS, $settings );
	}

	/**
	 * Create a video object in Bunny Stream.
	 *
	 * @param string $title Video title.
	 * @return array<string, mixed>|WP_Error
	 */
	public static function create_video( $title ) {
		$library_id = doa_get_bunny_library_id();

		return DOA_Error_Logger::api_call(
			'bunny_create_video',
			function () use ( $library_id, $title ) {
				return self::request(
					'POST',
					'/library/' . rawurlencode( $library_id ) . '/videos',
					array(
						'title' => sanitize_text_field( $title ),
					)
				);
			},
			__( 'Could not prepare video upload. Please try again.', 'dr-organics-academy' )
		);
	}

	/**
	 * Get Bunny video details.
	 *
	 * @param string $bunny_video_id Bunny video GUID.
	 * @return array<string, mixed>|WP_Error
	 */
	public static function get_video( $bunny_video_id ) {
		$library_id = doa_get_bunny_library_id();

		return self::request(
			'GET',
			'/library/' . rawurlencode( $library_id ) . '/videos/' . rawurlencode( $bunny_video_id )
		);
	}

	/**
	 * Delete a Bunny video.
	 *
	 * @param string $bunny_video_id Bunny video GUID.
	 * @return true|WP_Error
	 */
	public static function delete_video( $bunny_video_id ) {
		$result = self::request(
			'DELETE',
			'/library/' . rawurlencode( doa_get_bunny_library_id() ) . '/videos/' . rawurlencode( $bunny_video_id )
		);

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return true;
	}

	/**
	 * Direct upload URL for browser PUT requests.
	 *
	 * @param string $bunny_video_id Bunny video GUID.
	 * @return string
	 */
	public static function get_upload_url( $bunny_video_id ) {
		return self::API_BASE . '/library/' . rawurlencode( doa_get_bunny_library_id() ) . '/videos/' . rawurlencode( $bunny_video_id );
	}

	/**
	 * Upload headers for browser-side Bunny upload.
	 *
	 * @deprecated 1.7.0 Server-side proxy uploads are used instead.
	 * @return array<string, string>
	 */
	public static function get_upload_headers() {
		return array();
	}

	/**
	 * Upload a video file to Bunny via server-side proxy.
	 *
	 * @param string $bunny_video_id Bunny video GUID.
	 * @param string $file_path      Local temp file path.
	 * @return true|WP_Error
	 */
	public static function upload_video_file( $bunny_video_id, $file_path ) {
		return DOA_Error_Logger::api_call(
			'bunny_upload_video',
			function () use ( $bunny_video_id, $file_path ) {
				return self::do_upload_video_file( $bunny_video_id, $file_path );
			},
			__( 'Video upload failed. Please try again.', 'dr-organics-academy' )
		);
	}

	/**
	 * Upload video bytes to Bunny.
	 *
	 * @param string $bunny_video_id Bunny video GUID.
	 * @param string $file_path      Local temp file path.
	 * @return true|WP_Error
	 */
	private static function do_upload_video_file( $bunny_video_id, $file_path ) {
		if ( ! self::is_configured() ) {
			return new WP_Error( 'doa_bunny_not_configured', __( 'Bunny.net API credentials are not configured.', 'dr-organics-academy' ) );
		}

		if ( ! is_readable( $file_path ) ) {
			return new WP_Error( 'doa_bunny_upload_missing', __( 'Uploaded file could not be read.', 'dr-organics-academy' ) );
		}

		$body = file_get_contents( $file_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents

		if ( false === $body ) {
			return new WP_Error( 'doa_bunny_upload_read', __( 'Uploaded file could not be read.', 'dr-organics-academy' ) );
		}

		$url = self::get_upload_url( $bunny_video_id );

		$response = wp_remote_request(
			$url,
			array(
				'method'  => 'PUT',
				'timeout' => 300,
				'headers' => array(
					'AccessKey'    => doa_get_bunny_api_key(),
					'Content-Type' => 'application/octet-stream',
				),
				'body'    => $body,
			)
		);

		if ( is_wp_error( $response ) ) {
			DOA_Error_Logger::log( 'bunny_upload', $response, array(), true );
			return new WP_Error( 'doa_bunny_upload_failed', __( 'Video upload failed. Please try again.', 'dr-organics-academy' ) );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );

		if ( $code < 200 || $code >= 300 ) {
			DOA_Error_Logger::log( 'bunny_upload', 'HTTP ' . $code, array( 'video_id' => $bunny_video_id ), true );
			return new WP_Error( 'doa_bunny_upload_failed', __( 'Video upload failed. Please try again.', 'dr-organics-academy' ) );
		}

		return true;
	}

	/**
	 * Generate a signed Bunny embed URL.
	 *
	 * @param string $bunny_video_id Bunny video GUID.
	 * @param bool   $autoplay       Whether to autoplay.
	 * @return string
	 */
	public static function get_signed_embed_url( $bunny_video_id, $autoplay = true ) {
		$library_id   = doa_get_bunny_library_id();
		$security_key = doa_get_bunny_signing_key();
		$expires      = time() + HOUR_IN_SECONDS;
		$hash         = hash( 'sha256', $security_key . $bunny_video_id . $expires, true );
		$token        = rtrim( strtr( base64_encode( $hash ), '+/', '-_' ), '=' );

		$url = self::EMBED_BASE . '/' . rawurlencode( $library_id ) . '/' . rawurlencode( $bunny_video_id );
		$url = add_query_arg(
			array(
				'token'    => $token,
				'expires'  => $expires,
				'autoplay' => $autoplay ? 'true' : 'false',
			),
			$url
		);

		return $url;
	}

	/**
	 * Format Bunny length seconds to display duration.
	 *
	 * @param int $seconds Duration in seconds.
	 * @return string
	 */
	public static function format_duration( $seconds ) {
		$seconds = max( 0, absint( $seconds ) );
		$hours   = (int) floor( $seconds / 3600 );
		$minutes = (int) floor( ( $seconds % 3600 ) / 60 );
		$secs    = $seconds % 60;

		if ( $hours > 0 ) {
			return sprintf( '%d:%02d:%02d', $hours, $minutes, $secs );
		}

		return sprintf( '%d:%02d', $minutes, $secs );
	}

	/**
	 * Extract useful metadata from a Bunny API response.
	 *
	 * @param array<string, mixed> $bunny_video Bunny API response.
	 * @return array<string, string>
	 */
	public static function extract_metadata( $bunny_video ) {
		$duration = '';
		$thumb    = '';

		if ( isset( $bunny_video['length'] ) ) {
			$duration = self::format_duration( (int) $bunny_video['length'] );
		}

		if ( ! empty( $bunny_video['thumbnailUrl'] ) ) {
			$thumb = esc_url_raw( $bunny_video['thumbnailUrl'] );
		} elseif ( ! empty( $bunny_video['guid'] ) ) {
			$thumb = self::build_thumbnail_url( $bunny_video['guid'] );
		}

		return array(
			'duration'  => $duration,
			'thumbnail' => $thumb,
		);
	}

	/**
	 * Perform an API request.
	 *
	 * @param string               $method HTTP method.
	 * @param string               $path   API path.
	 * @param array<string, mixed> $body   Optional JSON body.
	 * @return array<string, mixed>|WP_Error
	 */
	private static function request( $method, $path, $body = null ) {
		$api_key    = self::resolve_api_key();
		$library_id = self::resolve_library_id();

		if ( '' === $api_key || '' === $library_id ) {
			return new WP_Error( 'doa_bunny_not_configured', __( 'Bunny.net API credentials are not configured.', 'dr-organics-academy' ) );
		}

		$args = array(
			'method'  => $method,
			'timeout' => 45,
			'headers' => array(
				'AccessKey'    => $api_key,
				'Content-Type' => 'application/json',
				'Accept'       => 'application/json',
			),
		);

		if ( null !== $body ) {
			$args['body'] = wp_json_encode( $body );
		}

		$response = wp_remote_request( self::API_BASE . $path, $args );

		if ( is_wp_error( $response ) ) {
			DOA_Error_Logger::log( 'bunny_api', $response, array( 'path' => $path ), true );
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$raw  = wp_remote_retrieve_body( $response );
		$data = json_decode( $raw, true );

		if ( $code < 200 || $code >= 300 ) {
			$message = __( 'Bunny.net API request failed.', 'dr-organics-academy' );

			if ( is_array( $data ) ) {
				if ( ! empty( $data['Message'] ) ) {
					$message = sanitize_text_field( $data['Message'] );
				} elseif ( ! empty( $data['message'] ) ) {
					$message = sanitize_text_field( $data['message'] );
				}
			}

			return new WP_Error( 'doa_bunny_api_error', $message, array( 'status' => $code ) );
		}

		if ( 'DELETE' === $method ) {
			return array( 'success' => true );
		}

		return is_array( $data ) ? $data : array();
	}
}
