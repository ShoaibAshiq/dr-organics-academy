<?php
/**
 * Member profile read/update logic.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Member_Profile
 */
class DOA_Member_Profile {

	const AVATAR_MAX_BYTES = 2097152;

	/**
	 * Build profile page payload.
	 *
	 * @param object $member Member row.
	 * @return array<string, mixed>
	 */
	public static function get_data( $member ) {
		$dashboard = DOA_Dashboard::get_data( $member );

		return array(
			'member'       => $dashboard['member'],
			'subscription' => $dashboard['subscription'],
			'stats'        => array(
				'videos_watched'      => $dashboard['stats']['videos_watched'],
				'comments_count'      => $dashboard['stats']['comments_count'],
				'member_status'       => ucfirst( $member->status ),
				'subscription_plan'   => $dashboard['subscription']['plan_name'],
				'member_since_label'  => $dashboard['stats']['member_since_label'],
			),
			'urls'         => $dashboard['urls'],
		);
	}

	/**
	 * Update the logged-in member profile.
	 *
	 * @param object               $member Member row.
	 * @param array<string, mixed> $input  Request data.
	 * @return array<string, mixed>
	 */
	public static function update( $member, $input ) {
		$full_name         = sanitize_text_field( $input['fullname'] ?? $input['full_name'] ?? '' );
		$phone             = sanitize_text_field( $input['phone'] ?? '' );
		$current_password  = $input['current_password'] ?? '';
		$new_password      = $input['password'] ?? $input['new_password'] ?? '';
		$confirm_password  = $input['confirm_password'] ?? '';
		$remove_photo      = ! empty( $input['remove_photo'] );

		if ( '' === $full_name ) {
			return self::error( __( 'Please enter your full name.', 'dr-organics-academy' ) );
		}

		$update_data = array(
			'full_name' => $full_name,
			'phone'     => $phone,
		);

		if ( $remove_photo ) {
			$update_data['avatar'] = '';
		}

		if ( ! empty( $_FILES['photo']['name'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$avatar_result = self::handle_avatar_upload( $member );

			if ( is_wp_error( $avatar_result ) ) {
				return self::error( $avatar_result->get_error_message() );
			}

			$update_data['avatar'] = $avatar_result;
		}

		if ( '' !== $new_password ) {
			$password_result = self::validate_password_change( $member, $current_password, $new_password, $confirm_password );

			if ( is_wp_error( $password_result ) ) {
				return self::error( $password_result->get_error_message() );
			}
		}

		$updated = DOA_Members::update( (int) $member->id, $update_data );

		if ( ! $updated ) {
			return self::error( __( 'Unable to save profile changes. Please try again.', 'dr-organics-academy' ) );
		}

		wp_update_user(
			array(
				'ID'           => (int) $member->user_id,
				'display_name' => $full_name,
				'first_name'   => $full_name,
			)
		);

		$fresh_member = DOA_Members::get_by_id( (int) $member->id );

		return self::success(
			__( 'Profile updated successfully.', 'dr-organics-academy' ),
			array(
				'profile' => self::get_data( $fresh_member ),
			)
		);
	}

	/**
	 * Validate and apply a password change.
	 *
	 * @param object $member           Member row.
	 * @param string $current_password Current password.
	 * @param string $new_password     New password.
	 * @param string $confirm_password Confirm password.
	 * @return true|WP_Error
	 */
	private static function validate_password_change( $member, $current_password, $new_password, $confirm_password ) {
		if ( '' === $current_password ) {
			return new WP_Error( 'doa_missing_current_password', __( 'Please enter your current password.', 'dr-organics-academy' ) );
		}

		$user = get_user_by( 'id', (int) $member->user_id );

		if ( ! $user || ! wp_check_password( $current_password, $user->user_pass, $user->ID ) ) {
			return new WP_Error( 'doa_invalid_current_password', __( 'Your current password is incorrect.', 'dr-organics-academy' ) );
		}

		$strength = DOA_Auth::validate_password_strength( $new_password );

		if ( is_wp_error( $strength ) ) {
			return $strength;
		}

		if ( $new_password !== $confirm_password ) {
			return new WP_Error( 'doa_password_mismatch', __( 'New passwords do not match.', 'dr-organics-academy' ) );
		}

		wp_set_password( $new_password, (int) $member->user_id );
		wp_set_auth_cookie( (int) $member->user_id, true );

		return true;
	}

	/**
	 * Handle avatar file upload.
	 *
	 * @param object $member Member row.
	 * @return string|WP_Error Uploaded file URL.
	 */
	private static function handle_avatar_upload( $member ) {
		if ( empty( $_FILES['photo'] ) || ! is_array( $_FILES['photo'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return new WP_Error( 'doa_missing_photo', __( 'No profile photo uploaded.', 'dr-organics-academy' ) );
		}

		$file = $_FILES['photo']; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( ! empty( $file['error'] ) ) {
			return new WP_Error( 'doa_upload_error', __( 'Unable to upload profile photo.', 'dr-organics-academy' ) );
		}

		if ( (int) $file['size'] > self::AVATAR_MAX_BYTES ) {
			return new WP_Error( 'doa_upload_size', __( 'Profile photo must be 2MB or smaller.', 'dr-organics-academy' ) );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';

		$upload = wp_handle_upload(
			$file,
			array(
				'test_form' => false,
				'mimes'     => DOA_File_Validator::get_profile_upload_mimes(),
			)
		);

		if ( isset( $upload['error'] ) ) {
			return new WP_Error( 'doa_upload_error', sanitize_text_field( $upload['error'] ) );
		}

		return esc_url_raw( $upload['url'] );
	}

	/**
	 * @param string $message Error message.
	 * @return array<string, mixed>
	 */
	private static function error( $message ) {
		return array(
			'success' => false,
			'message' => $message,
		);
	}

	/**
	 * @param string               $message Success message.
	 * @param array<string, mixed> $data    Extra payload.
	 * @return array<string, mixed>
	 */
	private static function success( $message, $data = array() ) {
		return array_merge(
			array(
				'success' => true,
				'message' => $message,
			),
			$data
		);
	}
}
