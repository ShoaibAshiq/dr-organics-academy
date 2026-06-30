<?php
/**
 * Admin category management AJAX handlers.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Admin_Category_Ajax
 */
class DOA_Admin_Category_Ajax {

	/**
	 * Register AJAX actions.
	 */
	public static function init() {
		add_action( 'wp_ajax_doa_admin_create_category', array( __CLASS__, 'create_category' ) );
		add_action( 'wp_ajax_doa_admin_delete_category', array( __CLASS__, 'delete_category' ) );
	}

	/**
	 * Create a video category.
	 */
	public static function create_category() {
		self::verify_admin_request( 'doa_admin_create_category' );

		$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( '' === $name ) {
			wp_send_json_error(
				array(
					'message' => __( 'Category name is required.', 'dr-organics-academy' ),
				),
				400
			);
		}

		$result = DOA_Categories::create( $name );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error(
				array(
					'message' => $result->get_error_message(),
				),
				400
			);
		}

		wp_send_json_success(
			array(
				'message'    => __( 'Category added successfully.', 'dr-organics-academy' ),
				'categories' => DOA_Categories::format_all_for_api(),
			)
		);
	}

	/**
	 * Delete a video category.
	 */
	public static function delete_category() {
		self::verify_admin_request( 'doa_admin_delete_category' );

		$slug = isset( $_POST['slug'] ) ? sanitize_title( wp_unslash( $_POST['slug'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( '' === $slug ) {
			wp_send_json_error(
				array(
					'message' => __( 'Category slug is required.', 'dr-organics-academy' ),
				),
				400
			);
		}

		$result = DOA_Categories::delete_by_slug( $slug );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error(
				array(
					'message' => $result->get_error_message(),
				),
				400
			);
		}

		wp_send_json_success(
			array(
				'message'    => __( 'Category deleted.', 'dr-organics-academy' ),
				'categories' => DOA_Categories::format_all_for_api(),
			)
		);
	}

	/**
	 * Verify nonce and admin capability.
	 *
	 * @param string $action Nonce action.
	 */
	private static function verify_admin_request( $action ) {
		if ( ! current_user_can( DOA_ADMIN_CAPABILITY ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'You do not have permission to perform this action.', 'dr-organics-academy' ),
				),
				403
			);
		}

		$nonce = isset( $_REQUEST['nonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['nonce'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( ! wp_verify_nonce( $nonce, $action ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Security check failed. Please refresh the page.', 'dr-organics-academy' ),
				),
				403
			);
		}
	}
}
