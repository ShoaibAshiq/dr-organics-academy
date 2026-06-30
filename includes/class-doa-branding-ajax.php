<?php
/**
 * AJAX handlers for branding settings.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Branding_Ajax
 */
class DOA_Branding_Ajax {

	/**
	 * Register AJAX actions.
	 */
	public static function init() {
		add_action( 'wp_ajax_doa_branding_replace_start', array( __CLASS__, 'replace_start' ) );
		add_action( 'wp_ajax_doa_branding_replace_step', array( __CLASS__, 'replace_step' ) );
		add_action( 'wp_ajax_doa_branding_replace_finish', array( __CLASS__, 'replace_finish' ) );
		add_action( 'wp_ajax_doa_branding_delete_history', array( __CLASS__, 'delete_history' ) );
	}

	/**
	 * Verify AJAX request permissions.
	 *
	 * @return bool
	 */
	private static function verify_request() {
		if ( ! current_user_can( DOA_ADMIN_CAPABILITY ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'dr-organics-academy' ) ),
				403
			);
		}

		check_ajax_referer( 'doa_branding_ajax', 'nonce' );
	}

	/**
	 * Start a color replace job and return the file list.
	 */
	public static function replace_start() {
		self::verify_request();

		$find    = isset( $_POST['find'] ) ? wp_unslash( $_POST['find'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$replace = isset( $_POST['replace'] ) ? wp_unslash( $_POST['replace'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		$result = DOA_Branding_Replacer::create_job( $find, $replace );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success(
			array_merge(
				$result,
				array(
					'message' => __( 'Scanning files...', 'dr-organics-academy' ),
				)
			)
		);
	}

	/**
	 * Process one file in the replace job.
	 */
	public static function replace_step() {
		self::verify_request();

		$job_id = isset( $_POST['job_id'] ) ? sanitize_key( wp_unslash( $_POST['job_id'] ) ) : '';
		$index  = isset( $_POST['index'] ) ? absint( wp_unslash( $_POST['index'] ) ) : 0;

		$result = DOA_Branding_Replacer::process_job_step( $job_id, $index );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success( $result );
	}

	/**
	 * Finish replace job and save history.
	 */
	public static function replace_finish() {
		self::verify_request();

		$job_id = isset( $_POST['job_id'] ) ? sanitize_key( wp_unslash( $_POST['job_id'] ) ) : '';
		$result = DOA_Branding_Replacer::finish_job( $job_id );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success(
			array(
				'entry'        => $result['entry'],
				'message'      => $result['message'],
				'history_html' => self::get_history_table_html(),
			)
		);
	}

	/**
	 * Delete one history row without reverting files.
	 */
	public static function delete_history() {
		self::verify_request();

		$entry_id = isset( $_POST['entry_id'] ) ? sanitize_text_field( wp_unslash( $_POST['entry_id'] ) ) : '';

		if ( ! DOA_Branding_Replacer::delete_history_entry( $entry_id ) ) {
			wp_send_json_error(
				array( 'message' => __( 'History entry could not be deleted.', 'dr-organics-academy' ) )
			);
		}

		wp_send_json_success(
			array(
				'message'      => __( 'History entry deleted.', 'dr-organics-academy' ),
				'history_html' => self::get_history_table_html(),
			)
		);
	}

	/**
	 * Render the history table HTML for AJAX refresh.
	 *
	 * @return string
	 */
	private static function get_history_table_html() {
		ob_start();
		DOA_Admin_Settings::get_instance()->render_color_history_table( DOA_Branding_Replacer::get_history() );
		return (string) ob_get_clean();
	}
}
