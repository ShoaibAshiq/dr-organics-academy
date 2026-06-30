<?php
/**
 * Video category lookups.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Categories
 */
class DOA_Categories {

	/**
	 * Get a category by slug.
	 *
	 * @param string $slug Category slug.
	 * @return object|null
	 */
	public static function get_by_slug( $slug ) {
		global $wpdb;

		if ( '' === $slug ) {
			return null;
		}

		$table = doa_table( 'categories' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		return $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM `{$table}` WHERE slug = %s LIMIT 1",
				sanitize_title( $slug )
			)
		);
	}

	/**
	 * Whether a category slug exists.
	 *
	 * @param string $slug Category slug.
	 * @return bool
	 */
	public static function slug_exists( $slug ) {
		return null !== self::get_by_slug( $slug );
	}

	/**
	 * Get all categories ordered for display.
	 *
	 * @return object[]
	 */
	public static function get_all() {
		global $wpdb;

		$table = doa_table( 'categories' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		$rows = $wpdb->get_results(
			"SELECT * FROM `{$table}` ORDER BY sort_order ASC, name ASC"
		);

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Format categories for API responses.
	 *
	 * @return array<int, array<string, string>>
	 */
	public static function format_all_for_api() {
		return DOA_Cache::remember(
			'categories_api',
			function () {
				$formatted = array();

				foreach ( self::get_all() as $category ) {
					$formatted[] = array(
						'id'    => (int) $category->id,
						'name'  => $category->name,
						'slug'  => $category->slug,
						'color' => $category->color,
					);
				}

				return $formatted;
			},
			DOA_Cache::TTL_LONG
		);
	}

	/**
	 * Create a category.
	 *
	 * @param string $name  Display name.
	 * @param string $color Optional color key.
	 * @return int|WP_Error Category ID.
	 */
	public static function create( $name, $color = '' ) {
		global $wpdb;

		$name = sanitize_text_field( $name );

		if ( '' === $name ) {
			return new WP_Error( 'doa_category_name_required', __( 'Category name is required.', 'dr-organics-academy' ) );
		}

		$slug = sanitize_title( $name );

		if ( self::slug_exists( $slug ) ) {
			return new WP_Error( 'doa_category_exists', __( 'This category already exists.', 'dr-organics-academy' ) );
		}

		$allowed_colors = array( 'green', 'orange', 'blue', 'purple', 'red' );
		$color          = sanitize_key( $color );
		$existing       = self::get_all();

		if ( ! in_array( $color, $allowed_colors, true ) ) {
			$color = $allowed_colors[ count( $existing ) % count( $allowed_colors ) ];
		}

		$table = doa_table( 'categories' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$inserted = $wpdb->insert(
			$table,
			array(
				'name'       => $name,
				'slug'       => $slug,
				'color'      => $color,
				'sort_order' => count( $existing ),
				'created_at' => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%s', '%d', '%s' )
		);

		if ( ! $inserted ) {
			return new WP_Error( 'doa_category_create_failed', __( 'Could not create category.', 'dr-organics-academy' ) );
		}

		DOA_Cache::forget( 'categories_api' );

		return (int) $wpdb->insert_id;
	}

	/**
	 * Delete a category by slug when no videos use it.
	 *
	 * @param string $slug Category slug.
	 * @return true|WP_Error
	 */
	public static function delete_by_slug( $slug ) {
		global $wpdb;

		$slug = sanitize_title( $slug );

		if ( '' === $slug ) {
			return new WP_Error( 'doa_category_slug_required', __( 'Category slug is required.', 'dr-organics-academy' ) );
		}

		if ( ! self::slug_exists( $slug ) ) {
			return new WP_Error( 'doa_category_not_found', __( 'Category not found.', 'dr-organics-academy' ) );
		}

		if ( count( self::get_all() ) <= 1 ) {
			return new WP_Error( 'doa_category_last', __( 'You must keep at least one category.', 'dr-organics-academy' ) );
		}

		if ( DOA_Videos::count_by_category( $slug ) > 0 ) {
			return new WP_Error(
				'doa_category_in_use',
				__( 'This category is used by existing videos and cannot be deleted.', 'dr-organics-academy' )
			);
		}

		$table = doa_table( 'categories' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$deleted = $wpdb->delete( $table, array( 'slug' => $slug ), array( '%s' ) );

		if ( ! $deleted ) {
			return new WP_Error( 'doa_category_delete_failed', __( 'Could not delete category.', 'dr-organics-academy' ) );
		}

		DOA_Cache::forget( 'categories_api' );

		return true;
	}
}
