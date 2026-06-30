<?php
/**
 * Square API client (server-side only).
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Square
 */
class DOA_Square {

	const API_BASE_PRODUCTION = 'https://connect.squareup.com/v2';
	const API_BASE_SANDBOX    = 'https://connect.squareupsandbox.com/v2';

	/**
	 * Temporary credentials used while testing a connection.
	 *
	 * @var array{api_key?:string,location_id?:string,environment?:string}|null
	 */
	private static $runtime_credentials = null;

	/**
	 * Whether Square credentials are configured.
	 *
	 * @param array<string, string> $overrides Optional credential overrides.
	 * @return bool
	 */
	public static function is_configured( $overrides = array() ) {
		return '' !== self::resolve_api_key( $overrides ) && '' !== self::resolve_location_id( $overrides );
	}

	/**
	 * Resolve the Square access token from overrides, runtime context, or saved settings.
	 *
	 * @param array<string, string> $overrides Optional credential overrides.
	 * @return string
	 */
	private static function resolve_api_key( $overrides = array() ) {
		if ( ! empty( $overrides['square_api_key'] ) ) {
			return sanitize_text_field( $overrides['square_api_key'] );
		}

		if ( is_array( self::$runtime_credentials ) && ! empty( self::$runtime_credentials['api_key'] ) ) {
			return sanitize_text_field( self::$runtime_credentials['api_key'] );
		}

		return doa_get_square_api_key();
	}

	/**
	 * Resolve the Square location ID from overrides, runtime context, or saved settings.
	 *
	 * @param array<string, string> $overrides Optional credential overrides.
	 * @return string
	 */
	private static function resolve_location_id( $overrides = array() ) {
		if ( ! empty( $overrides['square_location_id'] ) ) {
			return sanitize_text_field( $overrides['square_location_id'] );
		}

		if ( is_array( self::$runtime_credentials ) && ! empty( self::$runtime_credentials['location_id'] ) ) {
			return sanitize_text_field( self::$runtime_credentials['location_id'] );
		}

		return doa_get_square_location_id();
	}

	/**
	 * Resolve the Square environment from overrides, runtime context, or saved settings.
	 *
	 * @param array<string, string> $overrides Optional credential overrides.
	 * @return string
	 */
	private static function resolve_environment( $overrides = array() ) {
		$environment = '';

		if ( ! empty( $overrides['square_environment'] ) ) {
			$environment = sanitize_key( $overrides['square_environment'] );
		} elseif ( is_array( self::$runtime_credentials ) && ! empty( self::$runtime_credentials['environment'] ) ) {
			$environment = sanitize_key( self::$runtime_credentials['environment'] );
		} else {
			$environment = doa_get_square_environment();
		}

		return in_array( $environment, array( 'production', 'sandbox' ), true ) ? $environment : 'production';
	}

	/**
	 * Use temporary credentials for subsequent API calls in this request.
	 *
	 * @param string $api_key      Square access token.
	 * @param string $location_id  Square location ID.
	 * @param string $environment  Square environment.
	 */
	private static function use_runtime_credentials( $api_key, $location_id, $environment ) {
		self::$runtime_credentials = array(
			'api_key'     => sanitize_text_field( $api_key ),
			'location_id' => sanitize_text_field( $location_id ),
			'environment' => self::resolve_environment( array( 'square_environment' => $environment ) ),
		);
	}

	/**
	 * Clear temporary credentials after a connection test or cache flush.
	 */
	public static function clear_credential_cache() {
		self::$runtime_credentials = null;
	}

	/**
	 * Whether the last Square connection test succeeded.
	 *
	 * @return bool
	 */
	public static function is_connection_verified() {
		return self::is_configured() && (bool) doa_get_setting( 'api_keys', 'square_connection_verified', false );
	}

	/**
	 * Get the last Square connection test message.
	 *
	 * @return string
	 */
	public static function get_connection_message() {
		return sanitize_text_field( doa_get_setting( 'api_keys', 'square_connection_message', '' ) );
	}

	/**
	 * Store Square connection test results.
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

		$settings['api_keys']['square_connection_verified']  = $verified ? 1 : 0;
		$settings['api_keys']['square_connection_message']   = sanitize_text_field( $message );
		$settings['api_keys']['square_connection_tested_at'] = current_time( 'mysql' );

		update_option( DOA_OPTION_SETTINGS, $settings );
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

		if ( ! empty( $overrides['square_api_key'] ) ) {
			$settings['api_keys']['square_api_key'] = sanitize_text_field( $overrides['square_api_key'] );
		}

		if ( ! empty( $overrides['square_location_id'] ) ) {
			$settings['api_keys']['square_location_id'] = sanitize_text_field( $overrides['square_location_id'] );
		}

		if ( ! empty( $overrides['square_environment'] ) ) {
			$settings['api_keys']['square_environment'] = self::resolve_environment( $overrides );
		}

		if ( ! empty( $overrides['square_application_id'] ) ) {
			$settings['api_keys']['square_application_id'] = sanitize_text_field( $overrides['square_application_id'] );
		}

		update_option( DOA_OPTION_SETTINGS, $settings );
	}

	/**
	 * Get the Square API base URL for the selected environment.
	 *
	 * @param array<string, string> $overrides Optional credential overrides.
	 * @return string
	 */
	public static function get_api_base( $overrides = array() ) {
		return 'sandbox' === self::resolve_environment( $overrides )
			? self::API_BASE_SANDBOX
			: self::API_BASE_PRODUCTION;
	}

	/**
	 * Get the webhook endpoint URL for Square dashboard configuration.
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
			rest_url( 'doa/v1/square-webhook' )
		);
	}

	/**
	 * Get the saved webhook URL token.
	 *
	 * @return string
	 */
	public static function get_webhook_token() {
		return sanitize_text_field( doa_get_setting( 'api_keys', 'square_webhook_token', '' ) );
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
		$token    = sanitize_text_field( $token );
		$settings = get_option( DOA_OPTION_SETTINGS, array() );

		if ( ! is_array( $settings ) ) {
			$settings = array();
		}

		if ( ! isset( $settings['api_keys'] ) || ! is_array( $settings['api_keys'] ) ) {
			$settings['api_keys'] = array();
		}

		$settings['api_keys']['square_webhook_token'] = $token;
		update_option( DOA_OPTION_SETTINGS, $settings );

		return $token;
	}

	/**
	 * Verify a Square webhook signature.
	 *
	 * @param string $notification_url Full notification URL.
	 * @param string $raw_body         Raw request body.
	 * @param string $signature        Signature header value.
	 * @return bool
	 */
	public static function verify_webhook_signature( $notification_url, $raw_body, $signature ) {
		$key = doa_get_square_webhook_signature_key();

		if ( '' === $key || '' === $signature ) {
			return false;
		}

		$expected = base64_encode( hash_hmac( 'sha256', $notification_url . $raw_body, $key, true ) );

		return hash_equals( $expected, $signature );
	}

	/**
	 * Perform a Square API request with error handling.
	 *
	 * @param string               $method   HTTP method.
	 * @param string               $endpoint API path.
	 * @param array<string, mixed> $body     Request body.
	 * @param string               $context  Log context.
	 * @return array<string, mixed>|WP_Error
	 */
	public static function request( $method, $endpoint, $body = array(), $context = 'square_api' ) {
		if ( ! self::is_configured() ) {
			return new WP_Error(
				'doa_square_not_configured',
				__( 'Square API credentials are not configured.', 'dr-organics-academy' )
			);
		}

		return DOA_Error_Logger::api_call(
			$context,
			function () use ( $method, $endpoint, $body ) {
				return self::do_request( $method, $endpoint, $body );
			},
			__( 'Payment service is temporarily unavailable. Please try again later.', 'dr-organics-academy' )
		);
	}

	/**
	 * Execute the HTTP request.
	 *
	 * @param string               $method   HTTP method.
	 * @param string               $endpoint API path.
	 * @param array<string, mixed> $body     Request body.
	 * @return array<string, mixed>|WP_Error
	 */
	private static function do_request( $method, $endpoint, $body = array() ) {
		$url = trailingslashit( self::get_api_base() ) . ltrim( $endpoint, '/' );

		$args = array(
			'method'  => strtoupper( sanitize_text_field( $method ) ),
			'timeout' => 30,
			'headers' => array(
				'Authorization'  => 'Bearer ' . self::resolve_api_key(),
				'Content-Type'   => 'application/json',
				'Square-Version' => '2024-01-18',
			),
		);

		if ( ! empty( $body ) ) {
			$args['body'] = wp_json_encode( $body );
		}

		$response = wp_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( $code < 200 || $code >= 300 ) {
			return new WP_Error(
				'doa_square_api_error',
				self::format_api_error_message( $data, $code )
			);
		}

		return is_array( $data ) ? $data : array();
	}

	/**
	 * Build a readable message from a Square API error payload.
	 *
	 * @param mixed $data Response body.
	 * @param int   $code HTTP status code.
	 * @return string
	 */
	private static function format_api_error_message( $data, $code ) {
		if ( ! is_array( $data ) || empty( $data['errors'] ) || ! is_array( $data['errors'] ) ) {
			return sprintf(
				/* translators: %d: HTTP status code */
				__( 'Square API request failed (HTTP %d).', 'dr-organics-academy' ),
				absint( $code )
			);
		}

		$parts = array();

		foreach ( $data['errors'] as $error ) {
			if ( ! is_array( $error ) ) {
				continue;
			}

			$detail = isset( $error['detail'] ) ? sanitize_text_field( $error['detail'] ) : '';
			$code   = isset( $error['code'] ) ? sanitize_text_field( $error['code'] ) : '';

			if ( '' !== $detail && '' !== $code ) {
				$parts[] = $detail . ' (' . $code . ')';
				continue;
			}

			if ( '' !== $detail ) {
				$parts[] = $detail;
			} elseif ( '' !== $code ) {
				$parts[] = $code;
			}
		}

		if ( empty( $parts ) ) {
			return __( 'Square API request failed.', 'dr-organics-academy' );
		}

		return implode( ' ', array_unique( $parts ) );
	}

	/**
	 * Test Square API access with the credentials entered in settings.
	 *
	 * @param array<string, string> $overrides Optional values from the settings form.
	 * @return array{success:bool,message:string,checks:array<string,array{ok:bool,message:string}>}
	 */
	public static function test_connection( $overrides = array() ) {
		$overrides   = is_array( $overrides ) ? $overrides : array();
		$api_key     = self::resolve_api_key( $overrides );
		$location_id = self::resolve_location_id( $overrides );
		$environment = self::resolve_environment( $overrides );

		$checks = array(
			'api'     => array(
				'ok'      => false,
				'message' => __( 'Access token and location ID are required.', 'dr-organics-academy' ),
			),
			'webhook' => array(
				'ok'      => false,
				'message' => __( 'Webhook signature key has not been checked yet.', 'dr-organics-academy' ),
			),
		);

		if ( '' === $api_key || '' === $location_id ) {
			$message = __( 'Enter your Square access token and location ID in the fields above, then click Test Connection.', 'dr-organics-academy' );
			self::save_connection_status( false, $message );

			return array(
				'success' => false,
				'message' => $message,
				'checks'  => $checks,
			);
		}

		self::use_runtime_credentials( $api_key, $location_id, $environment );

		$location = self::do_request( 'GET', '/locations/' . rawurlencode( $location_id ) );

		if ( is_wp_error( $location ) ) {
			self::clear_credential_cache();
			$checks['api']['message'] = $location->get_error_message();
			self::save_connection_status( false, $checks['api']['message'] );

			return array(
				'success' => false,
				'message' => $checks['api']['message'],
				'checks'  => $checks,
			);
		}

		$location_name = '';
		if ( is_array( $location ) && ! empty( $location['location']['name'] ) ) {
			$location_name = sanitize_text_field( $location['location']['name'] );
		}

		$env_label = 'sandbox' === $environment
			? __( 'Sandbox', 'dr-organics-academy' )
			: __( 'Production', 'dr-organics-academy' );

		$checks['api'] = array(
			'ok'      => true,
			'message' => '' !== $location_name
				/* translators: 1: environment label, 2: Square location name */
				? sprintf( __( 'Connected to Square %1$s API (%2$s).', 'dr-organics-academy' ), $env_label, $location_name )
				: sprintf( __( 'Connected to Square %s API.', 'dr-organics-academy' ), $env_label ),
		);

		$signature_key = ! empty( $overrides['square_webhook_signature_key'] )
			? sanitize_text_field( $overrides['square_webhook_signature_key'] )
			: doa_get_square_webhook_signature_key();

		if ( '' !== $signature_key ) {
			$checks['webhook'] = array(
				'ok'      => true,
				'message' => __( 'Webhook signature key is saved.', 'dr-organics-academy' ),
			);
		} else {
			$checks['webhook'] = array(
				'ok'      => false,
				'message' => __( 'Webhook signature key is missing — add it after creating the webhook in Square.', 'dr-organics-academy' ),
			);
		}

		$success = $checks['api']['ok'];
		$message = $success
			? __( 'Square is connected and ready for payments.', 'dr-organics-academy' )
			: $checks['api']['message'];

		self::clear_credential_cache();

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
	 * Whether Square checkout can run on the subscription page.
	 *
	 * @return bool
	 */
	public static function is_payments_ready() {
		return self::is_configured() && '' !== doa_get_square_application_id();
	}

	/**
	 * Square Web Payments SDK script URL for the active environment.
	 *
	 * @return string
	 */
	public static function get_web_payments_script_url() {
		return 'sandbox' === doa_get_square_environment()
			? 'https://sandbox.web.squarecdn.com/v1/square.js'
			: 'https://web.squarecdn.com/v1/square.js';
	}

	/**
	 * Public Square config for the browser checkout form.
	 *
	 * @return array{applicationId:string,locationId:string,environment:string}
	 */
	public static function get_checkout_config() {
		return array(
			'applicationId' => doa_get_square_application_id(),
			'locationId'    => doa_get_square_location_id(),
			'environment'   => doa_get_square_environment(),
		);
	}

	/**
	 * Complete a member subscription checkout using a Square payment token.
	 *
	 * @param int    $member_id Member ID.
	 * @param string $source_id Card token from the Web Payments SDK.
	 * @return int|WP_Error Local subscription ID on success.
	 */
	public static function process_member_checkout( $member_id, $source_id, $verification_token = '' ) {
		$member_id           = absint( $member_id );
		$source_id           = sanitize_text_field( $source_id );
		$verification_token  = sanitize_text_field( $verification_token );

		if ( $member_id < 1 ) {
			return new WP_Error(
				'doa_invalid_member',
				__( 'Invalid member account.', 'dr-organics-academy' )
			);
		}

		if ( '' === $source_id ) {
			return new WP_Error(
				'doa_missing_payment_token',
				__( 'Payment details are missing. Please try again.', 'dr-organics-academy' )
			);
		}

		if ( ! self::is_payments_ready() ) {
			return new WP_Error(
				'doa_square_not_ready',
				__( 'Square payments are not configured yet.', 'dr-organics-academy' )
			);
		}

		if ( DOA_Subscriptions::has_active_subscription( $member_id ) ) {
			return new WP_Error(
				'doa_already_subscribed',
				__( 'You already have an active subscription.', 'dr-organics-academy' )
			);
		}

		$member = DOA_Members::get_by_id( $member_id );

		if ( ! $member ) {
			return new WP_Error(
				'doa_invalid_member',
				__( 'Academy membership not found.', 'dr-organics-academy' )
			);
		}

		$plan_variation_id = self::ensure_subscription_plan_variation();

		if ( is_wp_error( $plan_variation_id ) ) {
			return $plan_variation_id;
		}

		$customer_id = self::get_or_create_customer_for_member( $member );

		if ( is_wp_error( $customer_id ) ) {
			return $customer_id;
		}

		$subscription = self::create_square_subscription( $customer_id, $plan_variation_id, '', $source_id );

		if ( is_wp_error( $subscription ) ) {
			$card_id = self::create_card_for_customer( $customer_id, $source_id, $verification_token );

			if ( is_wp_error( $card_id ) ) {
				return $card_id;
			}

			$subscription = self::create_square_subscription( $customer_id, $plan_variation_id, $card_id, '' );

			if ( is_wp_error( $subscription ) ) {
				return $subscription;
			}
		}

		$square_subscription_id = sanitize_text_field( $subscription['id'] ?? '' );

		if ( '' === $square_subscription_id ) {
			return new WP_Error(
				'doa_square_subscription_missing',
				__( 'Square did not return a subscription ID.', 'dr-organics-academy' )
			);
		}

		return DOA_Subscriptions::create_for_member(
			$member_id,
			array(
				'square_subscription_id' => $square_subscription_id,
			)
		);
	}

	/**
	 * Ensure a Square catalog plan variation exists for the configured monthly price.
	 *
	 * @return string|WP_Error Plan variation ID.
	 */
	public static function ensure_subscription_plan_variation() {
		$plan_name = __( 'Academy Monthly', 'dr-organics-academy' );
		$price     = doa_get_setting( 'subscriptions', 'monthly_price', '5' );
		$currency  = strtoupper( (string) doa_get_setting( 'subscriptions', 'currency', 'GBP' ) );
		$hash      = md5( $plan_name . '|' . $price . '|' . $currency );

		$stored_hash    = sanitize_text_field( doa_get_setting( 'subscriptions', 'square_catalog_hash', '' ) );
		$variation_id   = sanitize_text_field( doa_get_setting( 'subscriptions', 'square_plan_variation_id', '' ) );
		$stored_plan_id = sanitize_text_field( doa_get_setting( 'subscriptions', 'square_subscription_plan_id', '' ) );

		if ( $hash === $stored_hash && '' !== $variation_id ) {
			return $variation_id;
		}

		$amount = self::price_to_minor_units( $price, $currency );

		if ( $amount < 1 ) {
			return new WP_Error(
				'doa_invalid_subscription_price',
				__( 'Subscription price must be greater than zero.', 'dr-organics-academy' )
			);
		}

		$plan_id = $stored_plan_id;

		if ( '' === $plan_id || $hash !== $stored_hash ) {
			$plan_response = self::request(
				'POST',
				'/catalog/object',
				array(
					'idempotency_key' => self::idempotency_key( 'subscription_plan' ),
					'object'          => array(
						'type'                     => 'SUBSCRIPTION_PLAN',
						'id'                       => '#doa_academy_monthly_plan',
						'subscription_plan_data'   => array(
							'name' => $plan_name,
						),
					),
				),
				'square_catalog_plan'
			);

			if ( is_wp_error( $plan_response ) ) {
				return $plan_response;
			}

			$plan_id = sanitize_text_field( $plan_response['catalog_object']['id'] ?? '' );

			if ( '' === $plan_id ) {
				return new WP_Error(
					'doa_square_plan_missing',
					__( 'Could not create the Square subscription plan.', 'dr-organics-academy' )
				);
			}
		}

		$variation_response = self::request(
			'POST',
			'/catalog/object',
			array(
				'idempotency_key' => self::idempotency_key( 'subscription_plan_variation' ),
				'object'          => array(
					'type'                               => 'SUBSCRIPTION_PLAN_VARIATION',
					'id'                                 => '#doa_academy_monthly_variation',
					'subscription_plan_variation_data'   => array(
						'name'                 => $plan_name,
						'subscription_plan_id' => $plan_id,
						'phases'               => array(
							array(
								'cadence'  => 'MONTHLY',
								'ordinal'  => 0,
								'pricing'  => array(
									'type'        => 'STATIC',
									'price_money' => array(
										'amount'   => $amount,
										'currency' => $currency,
									),
								),
							),
						),
					),
				),
			),
			'square_catalog_variation'
		);

		if ( is_wp_error( $variation_response ) ) {
			return $variation_response;
		}

		$variation_id = sanitize_text_field( $variation_response['catalog_object']['id'] ?? '' );

		if ( '' === $variation_id ) {
			return new WP_Error(
				'doa_square_variation_missing',
				__( 'Could not create the Square subscription plan variation.', 'dr-organics-academy' )
			);
		}

		self::save_subscription_catalog_ids( $plan_id, $variation_id, $hash );

		return $variation_id;
	}

	/**
	 * Get or create a Square customer for an academy member.
	 *
	 * @param object $member Member row.
	 * @return string|WP_Error Customer ID.
	 */
	private static function get_or_create_customer_for_member( $member ) {
		$user_id = absint( $member->user_id ?? 0 );

		if ( $user_id < 1 ) {
			return new WP_Error(
				'doa_invalid_member',
				__( 'Member account is not linked to a WordPress user.', 'dr-organics-academy' )
			);
		}

		$customer_id = sanitize_text_field( (string) get_user_meta( $user_id, 'doa_square_customer_id', true ) );

		if ( '' !== $customer_id ) {
			return $customer_id;
		}

		$names = self::split_member_name( (string) ( $member->full_name ?? '' ) );

		$response = self::request(
			'POST',
			'/customers',
			array(
				'given_name'    => $names['given_name'],
				'family_name'   => $names['family_name'],
				'email_address' => sanitize_email( $member->email ?? '' ),
				'reference_id'  => 'doa_member_' . absint( $member->id ),
			),
			'square_customer'
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$customer_id = sanitize_text_field( $response['customer']['id'] ?? '' );

		if ( '' === $customer_id ) {
			return new WP_Error(
				'doa_square_customer_missing',
				__( 'Could not create a Square customer profile.', 'dr-organics-academy' )
			);
		}

		update_user_meta( $user_id, 'doa_square_customer_id', $customer_id );

		return $customer_id;
	}

	/**
	 * Store a card on file for a Square customer.
	 *
	 * @param string $customer_id Square customer ID.
	 * @param string $source_id   Payment token from Web Payments SDK.
	 * @return string|WP_Error Card ID.
	 */
	private static function create_card_for_customer( $customer_id, $source_id, $verification_token = '' ) {
		$body = array(
			'idempotency_key' => self::idempotency_key( 'card_' . $customer_id ),
			'source_id'       => $source_id,
			'card'            => array(
				'customer_id' => $customer_id,
			),
		);

		if ( '' !== $verification_token ) {
			$body['verification_token'] = $verification_token;
		}

		$response = self::request(
			'POST',
			'/cards',
			$body,
			'square_card'
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$card_id = sanitize_text_field( $response['card']['id'] ?? '' );

		if ( '' === $card_id ) {
			return new WP_Error(
				'doa_square_card_missing',
				__( 'Could not save your card with Square.', 'dr-organics-academy' )
			);
		}

		return $card_id;
	}

	/**
	 * Create a recurring Square subscription.
	 *
	 * @param string $customer_id       Square customer ID.
	 * @param string $plan_variation_id Square plan variation ID.
	 * @param string $card_id           Square card ID.
	 * @return array<string, mixed>|WP_Error
	 */
	private static function create_square_subscription( $customer_id, $plan_variation_id, $card_id = '', $source_id = '' ) {
		$card_id   = sanitize_text_field( $card_id );
		$source_id = sanitize_text_field( $source_id );

		$body = array(
			'idempotency_key'   => self::idempotency_key( 'subscription_' . $customer_id . '_' . ( $card_id ? $card_id : $source_id ) ),
			'location_id'       => doa_get_square_location_id(),
			'plan_variation_id' => $plan_variation_id,
			'customer_id'       => $customer_id,
			'start_date'        => gmdate( 'Y-m-d' ),
		);

		if ( '' !== $card_id ) {
			$body['card_id'] = $card_id;
		} elseif ( '' !== $source_id ) {
			$body['source_id'] = $source_id;
		} else {
			return new WP_Error(
				'doa_square_payment_missing',
				__( 'Payment details are missing. Please try again.', 'dr-organics-academy' )
			);
		}

		$response = self::request(
			'POST',
			'/subscriptions',
			$body,
			'square_subscription'
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$subscription = $response['subscription'] ?? null;

		if ( ! is_array( $subscription ) ) {
			return new WP_Error(
				'doa_square_subscription_missing',
				__( 'Square did not return subscription details.', 'dr-organics-academy' )
			);
		}

		return $subscription;
	}

	/**
	 * Persist catalog IDs used for recurring billing.
	 *
	 * @param string $plan_id      Square subscription plan ID.
	 * @param string $variation_id Square plan variation ID.
	 * @param string $hash         Catalog sync hash.
	 */
	private static function save_subscription_catalog_ids( $plan_id, $variation_id, $hash ) {
		$settings = get_option( DOA_OPTION_SETTINGS, array() );

		if ( ! is_array( $settings ) ) {
			$settings = array();
		}

		if ( ! isset( $settings['subscriptions'] ) || ! is_array( $settings['subscriptions'] ) ) {
			$settings['subscriptions'] = array();
		}

		$settings['subscriptions']['square_subscription_plan_id'] = sanitize_text_field( $plan_id );
		$settings['subscriptions']['square_plan_variation_id']    = sanitize_text_field( $variation_id );
		$settings['subscriptions']['square_catalog_hash']         = sanitize_text_field( $hash );

		update_option( DOA_OPTION_SETTINGS, $settings );
	}

	/**
	 * Convert a decimal price into Square minor currency units.
	 *
	 * @param string $price    Decimal price.
	 * @param string $currency ISO currency code.
	 * @return int
	 */
	private static function price_to_minor_units( $price, $currency ) {
		$currency = strtoupper( sanitize_text_field( $currency ) );
		$factor   = in_array( $currency, array( 'JPY', 'KRW' ), true ) ? 1 : 100;

		return (int) round( (float) $price * $factor );
	}

	/**
	 * Split a full name into given/family name parts.
	 *
	 * @param string $full_name Full name.
	 * @return array{given_name:string,family_name:string}
	 */
	private static function split_member_name( $full_name ) {
		$full_name = trim( sanitize_text_field( $full_name ) );

		if ( '' === $full_name ) {
			return array(
				'given_name'  => __( 'Academy', 'dr-organics-academy' ),
				'family_name' => __( 'Member', 'dr-organics-academy' ),
			);
		}

		$parts = preg_split( '/\s+/', $full_name );

		if ( ! is_array( $parts ) || count( $parts ) < 2 ) {
			return array(
				'given_name'  => $full_name,
				'family_name' => '-',
			);
		}

		$family_name = array_pop( $parts );

		return array(
			'given_name'  => implode( ' ', $parts ),
			'family_name' => $family_name,
		);
	}

	/**
	 * Generate a unique idempotency key for Square write requests.
	 *
	 * @param string $context Request context.
	 * @return string
	 */
	private static function idempotency_key( $context ) {
		return substr( md5( $context . '|' . microtime( true ) . '|' . wp_rand() ), 0, 45 );
	}
}
