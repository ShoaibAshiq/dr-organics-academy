<?php
/**
 * Scan plugin files and replace color codes.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Branding_Replacer
 */
class DOA_Branding_Replacer {

	/**
	 * File extensions scanned for color codes.
	 */
	const ALLOWED_EXTENSIONS = array( 'php', 'css', 'html', 'js' );

	/**
	 * Transient prefix for in-progress replace jobs.
	 */
	const JOB_TRANSIENT_PREFIX = 'doa_branding_job_';

	/**
	 * Allowed Google Font choices.
	 *
	 * @return array<string, string>
	 */
	public static function get_google_fonts() {
		return array(
			'Roboto'   => 'Roboto',
			'Poppins'  => 'Poppins',
			'Inter'    => 'Inter',
			'Lato'     => 'Lato',
			'Open Sans' => 'Open Sans',
		);
	}

	/**
	 * Normalize and validate a hex color string.
	 *
	 * @param string $color Raw color input.
	 * @return string Empty string when invalid.
	 */
	public static function normalize_hex_color( $color ) {
		$color = trim( (string) $color );

		if ( '' === $color ) {
			return '';
		}

		if ( '#' !== $color[0] ) {
			$color = '#' . $color;
		}

		$sanitized = sanitize_hex_color( $color );

		return $sanitized ? strtolower( $sanitized ) : '';
	}

	/**
	 * Build common hex variants for case-insensitive matching.
	 *
	 * @param string $color Hex color.
	 * @return string[]
	 */
	public static function get_color_variants( $color ) {
		$color    = strtolower( ltrim( trim( $color ), '#' ) );
		$full     = '#' . $color;
		$variants = array( $full, strtoupper( $full ) );

		if ( 6 === strlen( $color ) && $color[0] === $color[1] && $color[2] === $color[3] && $color[4] === $color[5] ) {
			$short      = $color[0] . $color[2] . $color[4];
			$variants[] = '#' . $short;
			$variants[] = strtoupper( '#' . $short );
		}

		return array_values( array_unique( $variants ) );
	}

	/**
	 * Replace one color inside file contents.
	 *
	 * @param string $content File contents.
	 * @param string $find    Color to find.
	 * @param string $replace Replacement color.
	 * @return string
	 */
	public static function replace_color_in_content( $content, $find, $replace ) {
		$replace_norm = '#' . ltrim( strtolower( $replace ), '#' );

		foreach ( self::get_color_variants( $find ) as $variant ) {
			$content = str_ireplace( $variant, $replace_norm, $content );
		}

		return $content;
	}

	/**
	 * Get all scannable plugin files relative to the plugin root.
	 *
	 * @return array<int, array<string, string>>
	 */
	public static function get_scannable_files() {
		$plugin_root = wp_normalize_path( DOA_PLUGIN_DIR );
		$files       = array();

		if ( ! is_dir( $plugin_root ) ) {
			return $files;
		}

		$iterator = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator( $plugin_root, FilesystemIterator::SKIP_DOTS )
		);

		foreach ( $iterator as $file ) {
			if ( ! $file instanceof SplFileInfo || ! $file->isFile() ) {
				continue;
			}

			$extension = strtolower( $file->getExtension() );

			if ( ! in_array( $extension, self::ALLOWED_EXTENSIONS, true ) ) {
				continue;
			}

			$absolute = wp_normalize_path( $file->getPathname() );

			if ( 0 !== strpos( $absolute, $plugin_root ) ) {
				continue;
			}

			$relative = ltrim( substr( $absolute, strlen( $plugin_root ) ), '/' );

			$files[] = array(
				'absolute' => $absolute,
				'relative' => $relative,
				'name'     => basename( $absolute ),
			);
		}

		usort(
			$files,
			static function ( $a, $b ) {
				return strcmp( $a['relative'], $b['relative'] );
			}
		);

		return $files;
	}

	/**
	 * Replace colors inside one plugin file.
	 *
	 * @param string $absolute_path Absolute file path.
	 * @param string $find          Find color.
	 * @param string $replace       Replace color.
	 * @return bool Whether the file content changed.
	 */
	public static function replace_in_file( $absolute_path, $find, $replace ) {
		$absolute_path = wp_normalize_path( $absolute_path );
		$plugin_root   = wp_normalize_path( DOA_PLUGIN_DIR );

		if ( 0 !== strpos( $absolute_path, $plugin_root ) || ! is_readable( $absolute_path ) || ! is_writable( $absolute_path ) ) {
			return false;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$content = file_get_contents( $absolute_path );

		if ( false === $content ) {
			return false;
		}

		$updated = self::replace_color_in_content( $content, $find, $replace );

		if ( $updated === $content ) {
			return false;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		return false !== file_put_contents( $absolute_path, $updated );
	}

	/**
	 * Create a replace job stored in a transient.
	 *
	 * @param string $find    Find color.
	 * @param string $replace Replace color.
	 * @return array<string, mixed>|WP_Error
	 */
	public static function create_job( $find, $replace ) {
		$find    = self::normalize_hex_color( $find );
		$replace = self::normalize_hex_color( $replace );

		if ( ! $find || ! $replace ) {
			return new WP_Error( 'invalid_color', __( 'Please enter valid hex color codes.', 'dr-organics-academy' ) );
		}

		if ( $find === $replace ) {
			return new WP_Error( 'same_color', __( 'Find and replace colors must be different.', 'dr-organics-academy' ) );
		}

		$files  = self::get_scannable_files();
		$job_id = wp_generate_password( 16, false, false );

		$job = array(
			'find'    => $find,
			'replace' => $replace,
			'files'   => $files,
			'updated' => array(),
			'user_id' => get_current_user_id(),
		);

		set_transient( self::get_job_transient_key( $job_id ), $job, 15 * MINUTE_IN_SECONDS );

		return array(
			'job_id' => $job_id,
			'total'  => count( $files ),
			'files'  => array_map(
				static function ( $file ) {
					return array(
						'name'     => $file['name'],
						'relative' => $file['relative'],
					);
				},
				$files
			),
		);
	}

	/**
	 * Process one file in a replace job.
	 *
	 * @param string $job_id Job ID.
	 * @param int    $index  File index.
	 * @return array<string, mixed>|WP_Error
	 */
	public static function process_job_step( $job_id, $index ) {
		$job = self::get_job( $job_id );

		if ( is_wp_error( $job ) ) {
			return $job;
		}

		$index = absint( $index );
		$files = $job['files'];

		if ( ! isset( $files[ $index ] ) ) {
			return new WP_Error( 'invalid_index', __( 'Invalid file index.', 'dr-organics-academy' ) );
		}

		$file     = $files[ $index ];
		$changed  = self::replace_in_file( $file['absolute'], $job['find'], $job['replace'] );
		$progress = (int) round( ( ( $index + 1 ) / max( 1, count( $files ) ) ) * 100 );

		if ( $changed ) {
			$job['updated'][] = $file['relative'];
		}

		set_transient( self::get_job_transient_key( $job_id ), $job, 15 * MINUTE_IN_SECONDS );

		return array(
			'index'    => $index,
			'total'    => count( $files ),
			'progress' => $progress,
			'filename' => $file['name'],
			'relative' => $file['relative'],
			'changed'  => $changed,
			'message'  => sprintf(
				/* translators: %s: file name */
				__( 'Replacing in %s...', 'dr-organics-academy' ),
				$file['name']
			),
			'done'     => ( $index + 1 ) >= count( $files ),
		);
	}

	/**
	 * Finish a replace job and append history.
	 *
	 * @param string $job_id Job ID.
	 * @return array<string, mixed>|WP_Error
	 */
	public static function finish_job( $job_id ) {
		$job = self::get_job( $job_id );

		if ( is_wp_error( $job ) ) {
			return $job;
		}

		$entry = array(
			'id'           => uniqid( 'doa_', true ),
			'find'         => $job['find'],
			'replace'      => $job['replace'],
			'files_count'  => count( array_unique( $job['updated'] ) ),
			'date'         => current_time( 'mysql' ),
			'user'         => get_current_user_id(),
		);

		self::append_history_entry( $entry );
		delete_transient( self::get_job_transient_key( $job_id ) );

		return array(
			'entry'   => $entry,
			'message' => sprintf(
				/* translators: %d: number of updated files */
				__( 'Done! %d files updated.', 'dr-organics-academy' ),
				$entry['files_count']
			),
		);
	}

	/**
	 * Append one history row to settings.
	 *
	 * @param array<string, mixed> $entry History entry.
	 */
	public static function append_history_entry( $entry ) {
		$settings = get_option( DOA_OPTION_SETTINGS, array() );

		if ( ! is_array( $settings ) ) {
			$settings = DOA_Admin_Settings::get_defaults();
		}

		if ( ! isset( $settings['branding'] ) || ! is_array( $settings['branding'] ) ) {
			$settings['branding'] = DOA_Admin_Settings::get_defaults()['branding'];
		}

		if ( ! isset( $settings['branding']['color_replacements'] ) || ! is_array( $settings['branding']['color_replacements'] ) ) {
			$settings['branding']['color_replacements'] = array();
		}

		$settings['branding']['color_replacements'][] = $entry;

		update_option( DOA_OPTION_SETTINGS, $settings );
	}

	/**
	 * Delete one history row by ID.
	 *
	 * @param string $entry_id History entry ID.
	 * @return bool
	 */
	public static function delete_history_entry( $entry_id ) {
		$entry_id = sanitize_text_field( $entry_id );

		if ( '' === $entry_id ) {
			return false;
		}

		$settings = get_option( DOA_OPTION_SETTINGS, array() );

		if ( ! is_array( $settings ) || empty( $settings['branding']['color_replacements'] ) ) {
			return false;
		}

		$history  = $settings['branding']['color_replacements'];
		$filtered = array();

		foreach ( $history as $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}

			if ( ( $entry['id'] ?? '' ) === $entry_id ) {
				continue;
			}

			$filtered[] = $entry;
		}

		$settings['branding']['color_replacements'] = array_values( $filtered );
		update_option( DOA_OPTION_SETTINGS, $settings );

		return count( $filtered ) !== count( $history );
	}

	/**
	 * Get sanitized color replacement history.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_history() {
		$history = doa_get_setting( 'branding', 'color_replacements', array() );
		$output  = array();

		if ( ! is_array( $history ) ) {
			return $output;
		}

		foreach ( $history as $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}

			$find    = self::normalize_hex_color( $entry['find'] ?? '' );
			$replace = self::normalize_hex_color( $entry['replace'] ?? '' );

			if ( ! $find || ! $replace ) {
				continue;
			}

			$output[] = array(
				'id'          => sanitize_text_field( $entry['id'] ?? uniqid( 'doa_', true ) ),
				'find'        => $find,
				'replace'     => $replace,
				'files_count' => absint( $entry['files_count'] ?? 0 ),
				'date'        => sanitize_text_field( $entry['date'] ?? '' ),
				'user'        => absint( $entry['user'] ?? 0 ),
			);
		}

		return $output;
	}

	/**
	 * Load a replace job from transient storage.
	 *
	 * @param string $job_id Job ID.
	 * @return array<string, mixed>|WP_Error
	 */
	private static function get_job( $job_id ) {
		$job_id = sanitize_key( $job_id );

		if ( '' === $job_id ) {
			return new WP_Error( 'invalid_job', __( 'Invalid replace job.', 'dr-organics-academy' ) );
		}

		$job = get_transient( self::get_job_transient_key( $job_id ) );

		if ( ! is_array( $job ) ) {
			return new WP_Error( 'expired_job', __( 'Replace job expired. Please start again.', 'dr-organics-academy' ) );
		}

		if ( (int) ( $job['user_id'] ?? 0 ) !== get_current_user_id() ) {
			return new WP_Error( 'forbidden_job', __( 'You cannot access this replace job.', 'dr-organics-academy' ) );
		}

		return $job;
	}

	/**
	 * Build transient key for a replace job.
	 *
	 * @param string $job_id Job ID.
	 * @return string
	 */
	private static function get_job_transient_key( $job_id ) {
		return self::JOB_TRANSIENT_PREFIX . sanitize_key( $job_id );
	}
}
