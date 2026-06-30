<?php
/**
 * AJAX handlers for member dashboard and profile.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Member_Ajax
 */
class DOA_Member_Ajax {

	/**
	 * Register AJAX actions.
	 */
	public static function init() {
		$actions = array(
			'doa_get_dashboard'      => 'get_dashboard',
			'doa_get_profile'        => 'get_profile',
			'doa_update_profile'     => 'update_profile',
			'doa_get_member_header'  => 'get_member_header',
		);

		foreach ( $actions as $action => $method ) {
			add_action( 'wp_ajax_' . $action, array( __CLASS__, $method ) );
		}
	}

	/**
	 * Fetch dashboard data.
	 */
	public static function get_dashboard() {
		self::verify_request( 'doa_get_dashboard', true );

		$member = self::get_member_or_fail();
		$data   = DOA_Dashboard::get_data( $member );

		wp_send_json_success( $data );
	}

	/**
	 * Fetch lightweight member header data for all member pages.
	 */
	public static function get_member_header() {
		self::verify_request( 'doa_get_member_header' );

		$member = self::get_member_or_fail();
		$recent = array();

		foreach ( DOA_Notifications::get_unread_for_member( (int) $member->id, 3 ) as $notification ) {
			$recent[] = DOA_Notifications::format_for_api( $notification );
		}

		wp_send_json_success(
			array(
				'member'        => DOA_Dashboard::format_member( $member ),
				'unread_count'  => DOA_Notifications::count_unread( (int) $member->id ),
				'notifications' => $recent,
				'urls'          => array(
					'notifications' => doa_page_url( 'notifications' ),
					'profile'       => doa_page_url( 'profile' ),
				),
			)
		);
	}

	/**
	 * Fetch profile data.
	 */
	public static function get_profile() {
		self::verify_request( 'doa_get_profile' );

		$member = self::get_member_or_fail();
		$data   = DOA_Member_Profile::get_data( $member );

		wp_send_json_success( $data );
	}

	/**
	 * Update profile data.
	 */
	public static function update_profile() {
		self::verify_request( 'doa_update_profile' );

		$member = self::get_member_or_fail();
		$result = DOA_Member_Profile::update( $member, wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( empty( $result['success'] ) ) {
			wp_send_json_error( $result );
		}

		wp_send_json_success( $result );
	}

	/**
	 * Verify nonce and login state.
	 *
	 * @param string $action Nonce action.
	 */
	private static function verify_request( $action, $require_subscription = false ) {
		DOA_Security::verify_member_ajax(
			$action,
			array(
				'require_subscription'   => $require_subscription,
				'require_active_account' => true,
			)
		);
	}

	/**
	 * Get the current member or send JSON error.
	 *
	 * @return object
	 */
	private static function get_member_or_fail() {
		$member = doa_get_current_member();

		if ( ! $member ) {
			wp_send_json_error(
				array(
					'message' => __( 'Academy membership not found.', 'dr-organics-academy' ),
				),
				403
			);
		}

		return $member;
	}
}
