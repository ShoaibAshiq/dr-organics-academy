<?php
/**
 * Video queries and CRUD.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Videos
 */
class DOA_Videos {

	const PER_PAGE = 12;

	/**
	 * Get recent published videos.
	 *
	 * @param int $limit Result limit.
	 * @return object[]
	 */
	public static function get_recent( $limit = 6 ) {
		global $wpdb;

		$table = doa_table( 'videos' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM `{$table}` WHERE status = %s ORDER BY created_at DESC LIMIT %d",
				'published',
				absint( $limit )
			)
		);
	}

	/**
	 * Count published videos.
	 *
	 * @return int
	 */
	public static function count_published() {
		return self::count_videos( 'published' );
	}

	/**
	 * Count videos by status.
	 *
	 * @param string $status Optional status filter.
	 * @return int
	 */
	public static function count_videos( $status = '' ) {
		global $wpdb;

		$table = doa_table( 'videos' );
		$sql   = "SELECT COUNT(*) FROM `{$table}`";
		$args  = array();

		if ( '' !== $status ) {
			$sql   .= ' WHERE status = %s';
			$args[] = sanitize_key( $status );
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- table name is plugin-controlled.
		return (int) $wpdb->get_var( $wpdb->prepare( $sql, $args ) );
	}

	/**
	 * Query videos with filters and pagination.
	 *
	 * @param array<string, mixed> $args Query args.
	 * @return array{videos: object[], total: int, pages: int}
	 */
	public static function query( $args = array() ) {
		global $wpdb;

		$defaults = array(
			'status'   => 'published',
			'category' => '',
			'search'   => '',
			'page'     => 1,
			'per_page' => self::PER_PAGE,
			'exclude'  => 0,
		);

		$args   = wp_parse_args( $args, $defaults );
		$table  = doa_table( 'videos' );
		$where  = array( '1=1' );
		$params = array();

		if ( '' !== $args['status'] ) {
			$where[]  = 'status = %s';
			$params[] = sanitize_key( $args['status'] );
		}

		if ( '' !== $args['category'] && 'all' !== $args['category'] ) {
			$where[]  = 'category = %s';
			$params[] = sanitize_title( $args['category'] );
		}

		if ( '' !== $args['search'] ) {
			$where[]  = 'title LIKE %s';
			$params[] = '%' . $wpdb->esc_like( sanitize_text_field( $args['search'] ) ) . '%';
		}

		if ( ! empty( $args['exclude'] ) ) {
			$where[]  = 'id != %d';
			$params[] = absint( $args['exclude'] );
		}

		$where_sql = implode( ' AND ', $where );
		$per_page  = max( 1, absint( $args['per_page'] ) );
		$page      = max( 1, absint( $args['page'] ) );
		$offset    = ( $page - 1 ) * $per_page;

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- table name is plugin-controlled.
		$total = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM `{$table}` WHERE {$where_sql}",
				$params
			)
		);

		$list_params   = $params;
		$list_params[] = $per_page;
		$list_params[] = $offset;

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- table name is plugin-controlled.
		$videos = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM `{$table}` WHERE {$where_sql} ORDER BY created_at DESC LIMIT %d OFFSET %d",
				$list_params
			)
		);

		return array(
			'videos' => is_array( $videos ) ? $videos : array(),
			'total'  => $total,
			'pages'  => (int) ceil( $total / $per_page ),
		);
	}

	/**
	 * Get a video by ID.
	 *
	 * @param int $video_id Video ID.
	 * @return object|null
	 */
	public static function get_by_id( $video_id ) {
		global $wpdb;

		$table = doa_table( 'videos' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		return $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM `{$table}` WHERE id = %d LIMIT 1",
				absint( $video_id )
			)
		);
	}

	/**
	 * Get a video row by Bunny Stream GUID.
	 *
	 * @param string $bunny_video_id Bunny video GUID.
	 * @return object|null
	 */
	public static function get_by_bunny_video_id( $bunny_video_id ) {
		global $wpdb;

		$bunny_video_id = sanitize_text_field( $bunny_video_id );

		if ( '' === $bunny_video_id ) {
			return null;
		}

		$table = doa_table( 'videos' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		return $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM `{$table}` WHERE bunny_video_id = %s LIMIT 1",
				$bunny_video_id
			)
		);
	}

	/**
	 * Get related published videos.
	 *
	 * @param object $video Source video.
	 * @param int    $limit Max results.
	 * @return object[]
	 */
	public static function get_related( $video, $limit = 4 ) {
		$result = self::query(
			array(
				'status'   => 'published',
				'category' => $video->category,
				'exclude'  => (int) $video->id,
				'per_page' => absint( $limit ),
				'page'     => 1,
			)
		);

		return $result['videos'];
	}

	/**
	 * Increment view count.
	 *
	 * @param int $video_id Video ID.
	 * @return int Updated view count.
	 */
	public static function increment_views( $video_id ) {
		global $wpdb;

		$table = doa_table( 'videos' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE `{$table}` SET views = views + 1 WHERE id = %d",
				absint( $video_id )
			)
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT views FROM `{$table}` WHERE id = %d",
				absint( $video_id )
			)
		);
	}

	/**
	 * Count comments for a video.
	 *
	 * @param int $video_id Video ID.
	 * @return int
	 */
	public static function count_comments( $video_id ) {
		global $wpdb;

		$table = doa_table( 'comments' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM `{$table}` WHERE video_id = %d AND status = %s",
				absint( $video_id ),
				'approved'
			)
		);
	}

	/**
	 * Count videos assigned to a category slug.
	 *
	 * @param string $slug Category slug.
	 * @return int
	 */
	public static function count_by_category( $slug ) {
		global $wpdb;

		$slug = sanitize_title( $slug );

		if ( '' === $slug ) {
			return 0;
		}

		$table = doa_table( 'videos' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM `{$table}` WHERE category = %s",
				$slug
			)
		);
	}

	/**
	 * Insert a video row.
	 *
	 * @param array<string, mixed> $data Video data.
	 * @return int|false
	 */
	public static function insert( $data ) {
		global $wpdb;

		$now = current_time( 'mysql' );

		$inserted = $wpdb->insert(
			doa_table( 'videos' ),
			array(
				'title'          => sanitize_text_field( $data['title'] ?? '' ),
				'description'    => wp_kses_post( $data['description'] ?? '' ),
				'category'       => sanitize_title( $data['category'] ?? '' ),
				'bunny_video_id' => sanitize_text_field( $data['bunny_video_id'] ?? '' ),
				'thumbnail'      => esc_url_raw( $data['thumbnail'] ?? '' ),
				'duration'       => sanitize_text_field( $data['duration'] ?? '' ),
				'status'         => sanitize_key( $data['status'] ?? 'draft' ),
				'created_at'     => $now,
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		return $inserted ? (int) $wpdb->insert_id : false;
	}

	/**
	 * Update a video row.
	 *
	 * @param int                  $video_id Video ID.
	 * @param array<string, mixed> $data     Fields to update.
	 * @return bool
	 */
	public static function update( $video_id, $data ) {
		global $wpdb;

		$fields  = array();
		$formats = array();

		if ( isset( $data['title'] ) ) {
			$fields['title'] = sanitize_text_field( $data['title'] );
			$formats[]       = '%s';
		}

		if ( isset( $data['description'] ) ) {
			$fields['description'] = wp_kses_post( $data['description'] );
			$formats[]             = '%s';
		}

		if ( isset( $data['category'] ) ) {
			$fields['category'] = sanitize_title( $data['category'] );
			$formats[]          = '%s';
		}

		if ( isset( $data['thumbnail'] ) ) {
			$fields['thumbnail'] = esc_url_raw( $data['thumbnail'] );
			$formats[]           = '%s';
		}

		if ( isset( $data['duration'] ) ) {
			$fields['duration'] = sanitize_text_field( $data['duration'] );
			$formats[]          = '%s';
		}

		if ( isset( $data['status'] ) ) {
			$fields['status'] = sanitize_key( $data['status'] );
			$formats[]        = '%s';
		}

		if ( empty( $fields ) ) {
			return false;
		}

		return false !== $wpdb->update(
			doa_table( 'videos' ),
			$fields,
			array( 'id' => absint( $video_id ) ),
			$formats,
			array( '%d' )
		);
	}

	/**
	 * Delete a video row.
	 *
	 * @param int $video_id Video ID.
	 * @return bool
	 */
	public static function delete( $video_id ) {
		global $wpdb;

		return false !== $wpdb->delete(
			doa_table( 'videos' ),
			array( 'id' => absint( $video_id ) ),
			array( '%d' )
		);
	}

	/**
	 * Toggle published/draft status.
	 *
	 * @param int $video_id Video ID.
	 * @return string|false New status.
	 */
	public static function toggle_status( $video_id ) {
		$video = self::get_by_id( $video_id );

		if ( ! $video ) {
			return false;
		}

		$new_status = ( 'published' === $video->status ) ? 'draft' : 'published';

		self::update( $video_id, array( 'status' => $new_status ) );

		return $new_status;
	}

	/**
	 * Format a video row for frontend consumption.
	 *
	 * @param object $video Video row.
	 * @param bool   $admin Include admin-only fields.
	 * @return array<string, mixed>
	 */
	public static function format_for_api( $video, $admin = false ) {
		$category = DOA_Categories::get_by_slug( $video->category ?? '' );

		$url = add_query_arg(
			'video_id',
			(int) $video->id,
			doa_page_url( 'single_video' )
		);

		$formatted = array(
			'id'          => (int) $video->id,
			'title'       => $video->title,
			'description' => wp_strip_all_tags( $video->description ),
			'category'    => array(
				'slug'  => $video->category,
				'name'  => $category ? $category->name : ucwords( str_replace( '-', ' ', $video->category ) ),
				'color' => $category ? $category->color : 'green',
			),
			'thumbnail'   => self::resolve_thumbnail( $video ),
			'duration'    => $video->duration,
			'views'       => (int) ( $video->views ?? 0 ),
			'views_label' => self::format_views( (int) ( $video->views ?? 0 ) ),
			'likes_count' => DOA_Video_Likes::count( (int) $video->id ),
			'url'         => $url,
			'created_at'  => $video->created_at,
			'time_ago'    => doa_human_time_diff( $video->created_at ),
		);

		if ( $admin ) {
			$formatted['status']          = $video->status;
			$formatted['bunny_video_id']  = $video->bunny_video_id;
			$formatted['comments_count']  = self::count_comments( (int) $video->id );
			$formatted['likes_count']     = DOA_Video_Likes::count( (int) $video->id );
			$formatted['published_label'] = doa_human_time_diff( $video->created_at );
		}

		return $formatted;
	}

	/**
	 * Format single video payload with embed URL.
	 *
	 * @param object $video Video row.
	 * @return array<string, mixed>
	 */
	public static function format_single_for_api( $video ) {
		$category = DOA_Categories::get_by_slug( $video->category ?? '' );
		$embed    = '';

		if ( ! empty( $video->bunny_video_id ) && DOA_Bunny::is_configured() ) {
			$embed = DOA_Bunny::get_signed_embed_url( $video->bunny_video_id );
		}

		$description_html = wpautop( wp_kses_post( $video->description ) );
		$member           = doa_get_current_member();
		$member_id        = $member ? (int) $member->id : 0;

		return array(
			'id'               => (int) $video->id,
			'title'            => $video->title,
			'description'      => wp_strip_all_tags( $video->description ),
			'description_html' => $description_html,
			'category'         => array(
				'slug'  => $video->category,
				'name'  => $category ? $category->name : ucwords( str_replace( '-', ' ', $video->category ) ),
				'color' => $category ? $category->color : 'green',
			),
			'thumbnail'        => self::resolve_thumbnail( $video ),
			'duration'         => $video->duration,
			'views'            => (int) ( $video->views ?? 0 ),
			'views_label'      => number_format_i18n( (int) ( $video->views ?? 0 ) ),
			'comments_count'   => self::count_comments( (int) $video->id ),
			'likes_count'      => DOA_Video_Likes::count( (int) $video->id ),
			'member_liked'     => $member_id > 0 ? DOA_Video_Likes::member_has_liked( (int) $video->id, $member_id ) : false,
			'published_label'  => doa_format_date( $video->created_at ),
			'embed_url'        => $embed,
			'bunny_video_id'   => $video->bunny_video_id,
		);
	}

	/**
	 * Resolve the best available thumbnail URL for a video.
	 *
	 * @param object $video Video row.
	 * @return string
	 */
	public static function resolve_thumbnail( $video ) {
		if ( ! empty( $video->thumbnail ) ) {
			return esc_url_raw( $video->thumbnail );
		}

		if ( empty( $video->bunny_video_id ) || ! DOA_Bunny::is_configured() ) {
			return '';
		}

		$url = DOA_Bunny::build_thumbnail_url( $video->bunny_video_id );

		if ( $url ) {
			return $url;
		}

		$cache_key = 'doa_bunny_thumb_' . md5( $video->bunny_video_id );
		$cached    = get_transient( $cache_key );

		if ( false === $cached ) {
			$bunny  = DOA_Bunny::get_video( $video->bunny_video_id );
			$cached = is_wp_error( $bunny ) ? '' : ( DOA_Bunny::extract_metadata( $bunny )['thumbnail'] ?? '' );
			set_transient( $cache_key, $cached, 15 * MINUTE_IN_SECONDS );
		}

		return is_string( $cached ) ? esc_url_raw( $cached ) : '';
	}

	/**
	 * Format view counts for cards.
	 *
	 * @param int $views View count.
	 * @return string
	 */
	public static function format_views( $views ) {
		$views = absint( $views );

		if ( $views >= 1000000 ) {
			return round( $views / 1000000, 1 ) . 'm';
		}

		if ( $views >= 1000 ) {
			return round( $views / 1000, 1 ) . 'k';
		}

		return (string) $views;
	}
}
