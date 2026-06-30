<?php
/**
 * Square webhook REST endpoint.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Square_Webhook
 */
class DOA_Square_Webhook {

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Register REST routes.
	 */
	public static function register_routes() {
		register_rest_route(
			'doa/v1',
			'/square-webhook',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'handle_webhook' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Handle incoming Square webhook notifications.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function handle_webhook( WP_REST_Request $request ) {
		$token = sanitize_text_field( $request->get_param( 'token' ) );
		$saved = DOA_Square::get_webhook_token();

		if ( '' === $saved || ! hash_equals( $saved, $token ) ) {
			return new WP_Error(
				'doa_square_webhook_forbidden',
				__( 'Invalid webhook token.', 'dr-organics-academy' ),
				array( 'status' => 403 )
			);
		}

		$raw_body  = $request->get_body();
		$signature = sanitize_text_field( $request->get_header( 'x-square-hmacsha256-signature' ) );
		$url       = self::get_notification_url( $request );

		if ( '' !== doa_get_square_webhook_signature_key() ) {
			if ( ! DOA_Square::verify_webhook_signature( $url, $raw_body, $signature ) ) {
				return new WP_Error(
					'doa_square_webhook_invalid_signature',
					__( 'Invalid webhook signature.', 'dr-organics-academy' ),
					array( 'status' => 403 )
				);
			}
		}

		$payload = json_decode( $raw_body, true );

		if ( ! is_array( $payload ) ) {
			return new WP_Error(
				'doa_square_webhook_invalid_payload',
				__( 'Invalid webhook payload.', 'dr-organics-academy' ),
				array( 'status' => 400 )
			);
		}

		self::process_event( $payload );

		return new WP_REST_Response(
			array(
				'received' => true,
			),
			200
		);
	}

	/**
	 * Build the notification URL Square signed against.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return string
	 */
	private static function get_notification_url( WP_REST_Request $request ) {
		$token = sanitize_text_field( $request->get_param( 'token' ) );

		return add_query_arg(
			'token',
			rawurlencode( $token ),
			rest_url( 'doa/v1/square-webhook' )
		);
	}

	/**
	 * Process a verified Square webhook event.
	 *
	 * @param array<string, mixed> $payload Webhook payload.
	 */
	private static function process_event( $payload ) {
		$type = sanitize_text_field( $payload['type'] ?? '' );
		$data = is_array( $payload['data'] ?? null ) ? $payload['data'] : array();
		$obj  = is_array( $data['object'] ?? null ) ? $data['object'] : array();

		switch ( $type ) {
			case 'subscription.updated':
			case 'subscription.created':
				self::sync_subscription_status( $obj['subscription'] ?? $obj );
				break;

			case 'invoice.payment_made':
				self::handle_renewal_payment( $obj );
				do_action( 'doa_square_payment_success', $payload );
				break;

			case 'payment.completed':
				do_action( 'doa_square_payment_success', $payload );
				break;

			case 'invoice.payment_failed':
				do_action( 'doa_square_payment_failed', $payload );
				break;
		}

		do_action( 'doa_square_webhook_received', $type, $payload );
	}

	/**
	 * Extend a member's subscription end_date when a Square renewal invoice is paid.
	 *
	 * Skips invoice_number 1 (initial payment already handled by checkout code).
	 * Uses a transient to deduplicate repeated webhook deliveries.
	 *
	 * @param array<string, mixed> $obj Webhook data.object payload.
	 */
	private static function handle_renewal_payment( $obj ) {
		$invoice = is_array( $obj['invoice'] ?? null ) ? $obj['invoice'] : $obj;

		if ( ! is_array( $invoice ) ) {
			return;
		}

		$invoice_id      = sanitize_text_field( $invoice['id'] ?? '' );
		$subscription_id = sanitize_text_field( $invoice['subscription_id'] ?? '' );
		$invoice_number  = (int) ( $invoice['invoice_number'] ?? 1 );

		// invoice_number 1 is the initial charge — already handled by checkout.
		if ( $invoice_number <= 1 || '' === $subscription_id ) {
			return;
		}

		// Deduplicate: Square can redeliver the same webhook.
		if ( '' !== $invoice_id ) {
			$transient_key = 'doa_inv_' . substr( md5( $invoice_id ), 0, 16 );
			if ( get_transient( $transient_key ) ) {
				return;
			}
			set_transient( $transient_key, 1, 35 * DAY_IN_SECONDS );
		}

		global $wpdb;
		$table = doa_table( 'subscriptions' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM `{$table}` WHERE square_subscription_id = %s ORDER BY id DESC LIMIT 1",
				$subscription_id
			)
		);

		if ( ! $row ) {
			return;
		}

		DOA_Subscriptions::extend( (int) $row->id, 30 );
		DOA_Subscriptions::notify_payment_success( (int) $row->member_id, (int) $row->id );
		DOA_Admin_Stats::flush_cache();
	}

	/**
	 * Update local subscription status from a Square subscription object.
	 *
	 * @param array<string, mixed> $subscription Square subscription data.
	 */
	private static function sync_subscription_status( $subscription ) {
		if ( ! is_array( $subscription ) ) {
			return;
		}

		$square_id = sanitize_text_field( $subscription['id'] ?? '' );
		$status    = sanitize_key( $subscription['status'] ?? '' );

		if ( '' === $square_id || '' === $status ) {
			return;
		}

		global $wpdb;

		$table = doa_table( 'subscriptions' );
		$row   = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, member_id, status FROM `{$table}` WHERE square_subscription_id = %s ORDER BY id DESC LIMIT 1",
				$square_id
			)
		);

		if ( ! $row ) {
			return;
		}

		$local_status = self::map_square_status( $status );

		if ( $local_status === $row->status ) {
			return;
		}

		if ( 'cancelled' === $local_status ) {
			DOA_Subscriptions::cancel( (int) $row->id );
			return;
		}

		$wpdb->update(
			$table,
			array( 'status' => $local_status ),
			array( 'id' => (int) $row->id ),
			array( '%s' ),
			array( '%d' )
		);
	}

	/**
	 * Map Square subscription status to local status.
	 *
	 * @param string $square_status Square status.
	 * @return string
	 */
	private static function map_square_status( $square_status ) {
		switch ( $square_status ) {
			case 'ACTIVE':
			case 'PENDING':
				return 'active';
			case 'CANCELED':
			case 'DEACTIVATED':
				return 'cancelled';
			case 'PAUSED':
				return 'paused';
			default:
				return 'inactive';
		}
	}
}
