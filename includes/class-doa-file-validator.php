<?php
/**
 * Upload file validation.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_File_Validator
 */
class DOA_File_Validator {

	const MAX_VIDEO_BYTES = 2147483648;
	const MAX_IMAGE_BYTES = 5242880;

	/**
	 * Allowed video MIME types.
	 *
	 * @return string[]
	 */
	public static function get_video_mimes() {
		return array(
			'video/mp4',
			'video/quicktime',
			'video/webm',
		);
	}

	/**
	 * Allowed image MIME types.
	 *
	 * @return string[]
	 */
	public static function get_image_mimes() {
		return array(
			'image/jpeg',
			'image/jfif',
			'image/pjpeg',
			'image/png',
			'image/webp',
		);
	}

	/**
	 * Allowed profile-photo extensions for wp_handle_upload().
	 *
	 * @return array<string, string>
	 */
	public static function get_profile_upload_mimes() {
		return array(
			'jpg|jpeg|jpe|jfif' => 'image/jpeg',
			'png'               => 'image/png',
			'webp'              => 'image/webp',
		);
	}

	/**
	 * Validate an uploaded video file.
	 *
	 * @param array<string, mixed> $file $_FILES item.
	 * @return true|WP_Error
	 */
	public static function validate_video_upload( $file ) {
		return self::validate_upload( $file, self::get_video_mimes(), self::MAX_VIDEO_BYTES, __( 'video', 'dr-organics-academy' ) );
	}

	/**
	 * Validate an uploaded image file.
	 *
	 * @param array<string, mixed> $file $_FILES item.
	 * @return true|WP_Error
	 */
	public static function validate_image_upload( $file ) {
		return self::validate_upload( $file, self::get_image_mimes(), self::MAX_IMAGE_BYTES, __( 'image', 'dr-organics-academy' ) );
	}

	/**
	 * Shared upload validation.
	 *
	 * @param array<string, mixed> $file      File array.
	 * @param string[]             $mimes     Allowed MIME types.
	 * @param int                    $max_bytes Max size.
	 * @param string                 $label     File label.
	 * @return true|WP_Error
	 */
	private static function validate_upload( $file, $mimes, $max_bytes, $label ) {
		if ( empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			return new WP_Error( 'doa_upload_missing', __( 'No file was uploaded.', 'dr-organics-academy' ) );
		}

		if ( ! empty( $file['error'] ) && UPLOAD_ERR_OK !== (int) $file['error'] ) {
			return new WP_Error( 'doa_upload_error', __( 'File upload failed. Please try again.', 'dr-organics-academy' ) );
		}

		$size = isset( $file['size'] ) ? (int) $file['size'] : 0;

		if ( $size < 1 || $size > $max_bytes ) {
			return new WP_Error(
				'doa_upload_size',
				sprintf(
					/* translators: %s: file type label */
					__( 'The uploaded %s exceeds the maximum allowed size.', 'dr-organics-academy' ),
					$label
				)
			);
		}

		$detected = '';

		if ( function_exists( 'finfo_open' ) ) {
			$finfo = finfo_open( FILEINFO_MIME_TYPE );
			if ( $finfo ) {
				$detected = finfo_file( $finfo, $file['tmp_name'] );
				finfo_close( $finfo );
			}
		}

		if ( '' === $detected && function_exists( 'mime_content_type' ) ) {
			$detected = mime_content_type( $file['tmp_name'] );
		}

		$detected = sanitize_text_field( (string) $detected );

		if ( '' === $detected || ! in_array( $detected, $mimes, true ) ) {
			return new WP_Error(
				'doa_upload_mime',
				sprintf(
					/* translators: %s: file type label */
					__( 'The uploaded %s type is not allowed.', 'dr-organics-academy' ),
					$label
				)
			);
		}

		return true;
	}
}
