<?php
/**
 * Admin profile read/update logic (WordPress user).
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Admin_Profile
 */
class DOA_Admin_Profile {

	const META_AVATAR     = 'doa_admin_avatar';
	const AVATAR_MAX_BYTES = 2097152;

	/**
	 * Build admin profile payload for the profile page.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_data() {
		$user = wp_get_current_user();

		if ( ! $user || ! $user->exists() ) {
			return array();
		}

		$overview    = DOA_Admin_Stats::get_overview();
		$full_name   = $user->display_name ? $user->display_name : $user->user_login;
		$avatar      = (string) get_user_meta( $user->ID, self::META_AVATAR, true );
		$since_label = sprintf(
			/* translators: %s: formatted date */
			__( 'Admin since %s', 'dr-organics-academy' ),
			date_i18n( 'j M Y', strtotime( $user->user_registered ) )
		);

		return array(
			'admin' => array(
				'full_name'   => $full_name,
				'email'       => $user->user_email,
				'avatar'      => $avatar,
				'initials'    => doa_get_initials( $full_name ),
				'role_label'  => __( 'Administrator', 'dr-organics-academy' ),
				'since_label' => $since_label,
			),
			'stats' => array(
				'role'              => __( 'Administrator', 'dr-organics-academy' ),
				'videos_uploaded'   => (int) ( $overview['total_videos'] ?? 0 ),
				'members_managed'   => (int) ( $overview['total_members'] ?? 0 ),
				'last_login_label'  => self::get_last_login_label( $user ),
			),
		);
	}

	/**
	 * Update the logged-in admin profile.
	 *
	 * @param array<string, mixed> $input Request data.
	 * @return array<string, mixed>
	 */
	public static function update( $input ) {
		$user = wp_get_current_user();

		if ( ! $user || ! $user->exists() ) {
			return self::error( __( 'You must be logged in to update your profile.', 'dr-organics-academy' ) );
		}

		$full_name    = sanitize_text_field( $input['fullname'] ?? $input['full_name'] ?? '' );
		$email        = sanitize_email( $input['email'] ?? '' );
		$new_password = $input['password'] ?? $input['new_password'] ?? '';
		$remove_photo = ! empty( $input['remove_photo'] );

		if ( '' === $full_name ) {
			return self::error( __( 'Please enter your full name.', 'dr-organics-academy' ) );
		}

		if ( '' === $email || ! is_email( $email ) ) {
			return self::error( __( 'Please enter a valid email address.', 'dr-organics-academy' ) );
		}

		$existing = email_exists( $email );
		if ( $existing && (int) $existing !== (int) $user->ID ) {
			return self::error( __( 'That email address is already in use.', 'dr-organics-academy' ) );
		}

		$user_update = array(
			'ID'           => (int) $user->ID,
			'display_name' => $full_name,
			'first_name'   => $full_name,
			'user_email'   => $email,
		);

		if ( '' !== $new_password ) {
			$strength = DOA_Auth::validate_password_strength( $new_password );

			if ( is_wp_error( $strength ) ) {
				return self::error( $strength->get_error_message() );
			}

			$user_update['user_pass'] = $new_password;
		}

		$result = wp_update_user( $user_update );

		if ( is_wp_error( $result ) ) {
			return self::error( $result->get_error_message() );
		}

		if ( $remove_photo ) {
			delete_user_meta( $user->ID, self::META_AVATAR );
		}

		if ( ! empty( $_FILES['photo']['name'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$avatar_result = self::handle_avatar_upload();

			if ( is_wp_error( $avatar_result ) ) {
				return self::error( $avatar_result->get_error_message() );
			}

			update_user_meta( $user->ID, self::META_AVATAR, $avatar_result );
		}

		if ( '' !== $new_password ) {
			wp_set_auth_cookie( (int) $user->ID, true );
		}

		return self::success(
			__( 'Profile updated successfully.', 'dr-organics-academy' ),
			array(
				'profile' => self::get_data(),
			)
		);
	}

	/**
	 * Handle avatar file upload.
	 *
	 * @return string|WP_Error Uploaded file URL.
	 */
	private static function handle_avatar_upload() {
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
	 * Human-readable last login label.
	 *
	 * @param WP_User $user WordPress user.
	 * @return string
	 */
	private static function get_last_login_label( $user ) {
		$last_login = get_user_meta( $user->ID, 'doa_last_login', true );

		if ( $last_login ) {
			return doa_human_time_diff( $last_login );
		}

		return __( 'Today', 'dr-organics-academy' );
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
