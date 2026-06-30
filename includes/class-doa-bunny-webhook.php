<?php
/**
 * Bunny.net Stream webhook REST endpoint.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Bunny_Webhook
 */
class DOA_Bunny_Webhook {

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
			'/bunny-webhook',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'handle_webhook' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Handle incoming Bunny Stream webhook notifications.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function handle_webhook( WP_REST_Request $request ) {
		$token = sanitize_text_field( $request->get_param( 'token' ) );
		$saved = DOA_Bunny::get_webhook_token();

		if ( '' === $saved || ! hash_equals( $saved, $token ) ) {
			return new WP_Error(
				'doa_bunny_webhook_forbidden',
				__( 'Invalid webhook token.', 'dr-organics-academy' ),
				array( 'status' => 403 )
			);
		}

		$raw_body  = $request->get_body();
		$signature = sanitize_text_field( $request->get_header( 'x-bunnystream-signature' ) );
		$version   = sanitize_text_field( $request->get_header( 'x-bunnystream-signature-version' ) );
		$algorithm = sanitize_text_field( $request->get_header( 'x-bunnystream-signature-algorithm' ) );

		if ( '' !== doa_get_bunny_readonly_api_key() ) {
			if ( ! DOA_Bunny::verify_webhook_signature( $raw_body, $signature, $version, $algorithm ) ) {
				return new WP_Error(
					'doa_bunny_webhook_invalid_signature',
					__( 'Invalid webhook signature.', 'dr-organics-academy' ),
					array( 'status' => 403 )
				);
			}
		}

		$payload = json_decode( $raw_body, true );

		if ( ! is_array( $payload ) ) {
			return new WP_Error(
				'doa_bunny_webhook_invalid_payload',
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
	 * Process a verified Bunny webhook event.
	 *
	 * @param array<string, mixed> $payload Webhook payload.
	 */
	private static function process_event( $payload ) {
		$library_id = absint( $payload['VideoLibraryId'] ?? 0 );
		$guid       = sanitize_text_field( $payload['VideoGuid'] ?? '' );
		$status     = absint( $payload['Status'] ?? -1 );

		if ( '' === $guid ) {
			return;
		}

		$configured_library = absint( doa_get_bunny_library_id() );
		if ( $configured_library > 0 && $library_id > 0 && $library_id !== $configured_library ) {
			return;
		}

		$video = DOA_Videos::get_by_bunny_video_id( $guid );

		if ( ! $video ) {
			do_action( 'doa_bunny_webhook_received', $status, $payload, null );
			return;
		}

		if ( in_array( $status, array( 3, 4 ), true ) ) {
			self::mark_video_ready( $video, $guid );
		} elseif ( in_array( $status, array( 5, 8 ), true ) ) {
			self::mark_video_failed( $video, $guid, $status );
		}

		do_action( 'doa_bunny_webhook_received', $status, $payload, $video );
	}

	/**
	 * Update local video metadata when Bunny finishes encoding.
	 *
	 * @param object $video Local video row.
	 * @param string $guid  Bunny video GUID.
	 */
	private static function mark_video_ready( $video, $guid ) {
		$bunny = DOA_Bunny::get_video( $guid );
		$meta  = is_wp_error( $bunny ) ? array() : DOA_Bunny::extract_metadata( $bunny );

		$updates = array();

		if ( ! empty( $meta['duration'] ) ) {
			$updates['duration'] = $meta['duration'];
		}

		if ( ! empty( $meta['thumbnail'] ) ) {
			$updates['thumbnail'] = $meta['thumbnail'];
		}

		if ( 'processing' === $video->status ) {
			$intent = get_transient( 'doa_bunny_intent_' . md5( $guid ) );
			$updates['status'] = in_array( $intent, array( 'published', 'draft' ), true ) ? $intent : 'draft';
			delete_transient( 'doa_bunny_intent_' . md5( $guid ) );
		}

		if ( empty( $updates ) ) {
			return;
		}

		DOA_Videos::update( (int) $video->id, $updates );

		if ( isset( $updates['status'] ) && 'published' === $updates['status'] ) {
			$fresh = DOA_Videos::get_by_id( (int) $video->id );
			if ( $fresh ) {
				DOA_Notifications::notify_new_video( $fresh );
			}
		}

		DOA_Admin_Stats::flush_cache();
	}

	/**
	 * Move a failed encode back to draft and log the error.
	 *
	 * @param object $video  Local video row.
	 * @param string $guid   Bunny video GUID.
	 * @param int    $status Bunny status code.
	 */
	private static function mark_video_failed( $video, $guid, $status ) {
		delete_transient( 'doa_bunny_intent_' . md5( $guid ) );

		if ( 'processing' === $video->status ) {
			DOA_Videos::update(
				(int) $video->id,
				array(
					'status' => 'draft',
				)
			);
		}

		DOA_Error_Logger::log(
			'bunny_webhook',
			'Video encoding failed',
			array(
				'bunny_video_id' => $guid,
				'status'         => $status,
				'video_id'       => (int) $video->id,
			),
			true
		);
	}
}
