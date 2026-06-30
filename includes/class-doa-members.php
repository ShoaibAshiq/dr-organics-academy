<?php
/**
 * Data access for doa_members.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Members
 */
class DOA_Members {

	/**
	 * Get member row by ID.
	 *
	 * @param int $member_id Member ID.
	 * @return object|null
	 */
	public static function get_by_id( $member_id ) {
		global $wpdb;

		$table = doa_table( 'members' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		return $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM `{$table}` WHERE id = %d LIMIT 1",
				absint( $member_id )
			)
		);
	}

	/**
	 * Get member row by WordPress user ID.
	 *
	 * @param int $user_id WordPress user ID.
	 * @return object|null
	 */
	public static function get_by_user_id( $user_id ) {
		global $wpdb;

		$table = doa_table( 'members' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		return $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM `{$table}` WHERE user_id = %d LIMIT 1",
				absint( $user_id )
			)
		);
	}

	/**
	 * Get member row by email.
	 *
	 * @param string $email Member email.
	 * @return object|null
	 */
	public static function get_by_email( $email ) {
		global $wpdb;

		$table = doa_table( 'members' );
		$email = sanitize_email( $email );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		return $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM `{$table}` WHERE email = %s LIMIT 1",
				$email
			)
		);
	}

	/**
	 * Whether an email is already registered as a member.
	 *
	 * @param string $email Email address.
	 * @return bool
	 */
	public static function email_exists( $email ) {
		return null !== self::get_by_email( $email );
	}

	/**
	 * Insert a new member record.
	 *
	 * @param array<string, mixed> $data Member data.
	 * @return int|false Member ID or false on failure.
	 */
	public static function create( $data ) {
		global $wpdb;

		$now = current_time( 'mysql' );

		$inserted = $wpdb->insert(
			doa_table( 'members' ),
			array(
				'user_id'    => absint( $data['user_id'] ?? 0 ),
				'full_name'  => sanitize_text_field( $data['full_name'] ?? '' ),
				'email'      => sanitize_email( $data['email'] ?? '' ),
				'phone'      => sanitize_text_field( $data['phone'] ?? '' ),
				'avatar'     => esc_url_raw( $data['avatar'] ?? '' ),
				'status'     => sanitize_key( $data['status'] ?? 'active' ),
				'created_at' => $now,
			),
			array( '%d', '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		if ( false === $inserted ) {
			return false;
		}

		DOA_Admin_Stats::flush_cache();

		return (int) $wpdb->insert_id;
	}

	/**
	 * Update a member record.
	 *
	 * @param int                  $member_id Member ID.
	 * @param array<string, mixed> $data      Fields to update.
	 * @return bool
	 */
	public static function update( $member_id, $data ) {
		global $wpdb;

		$allowed = array(
			'full_name'      => '%s',
			'phone'          => '%s',
			'avatar'         => '%s',
			'status'         => '%s',
			'videos_watched' => '%d',
		);

		$update  = array();
		$formats = array();

		foreach ( $allowed as $field => $format ) {
			if ( ! array_key_exists( $field, $data ) ) {
				continue;
			}

			if ( 'videos_watched' === $field ) {
				$update[ $field ] = absint( $data[ $field ] );
			} elseif ( 'avatar' === $field ) {
				$update[ $field ] = esc_url_raw( $data[ $field ] );
			} elseif ( 'status' === $field ) {
				$update[ $field ] = sanitize_key( $data[ $field ] );
			} else {
				$update[ $field ] = sanitize_text_field( $data[ $field ] );
			}

			$formats[] = $format;
		}

		if ( empty( $update ) ) {
			return false;
		}

		$result = $wpdb->update(
			doa_table( 'members' ),
			$update,
			array( 'id' => absint( $member_id ) ),
			$formats,
			array( '%d' )
		);

		return false !== $result;
	}

	/**
	 * Get all member IDs.
	 *
	 * @return int[]
	 */
	public static function get_all_ids() {
		global $wpdb;

		$table = doa_table( 'members' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		$rows = $wpdb->get_col( "SELECT id FROM `{$table}` WHERE status = 'active' ORDER BY id ASC" );

		return array_map( 'intval', is_array( $rows ) ? $rows : array() );
	}

	/**
	 * Get members for admin select lists.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_all_for_select() {
		global $wpdb;

		$table = doa_table( 'members' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		$rows = $wpdb->get_results( "SELECT id, full_name, email FROM `{$table}` ORDER BY full_name ASC" );

		$members = array();

		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				$members[] = array(
					'id'   => (int) $row->id,
					'name' => $row->full_name ? $row->full_name : $row->email,
				);
			}
		}

		return $members;
	}

	/**
	 * Count comments posted by a member.
	 *
	 * @param int $member_id Member ID.
	 * @return int
	 */
	public static function count_comments( $member_id ) {
		global $wpdb;

		$table = doa_table( 'comments' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM `{$table}` WHERE member_id = %d",
				absint( $member_id )
			)
		);
	}

	/**
	 * Whether the member account may log in.
	 *
	 * @param object $member Member row.
	 * @return bool
	 */
	public static function is_active( $member ) {
		if ( ! $member || empty( $member->status ) ) {
			return false;
		}

		return 'active' === $member->status;
	}

	/**
	 * Whether the member account is suspended.
	 *
	 * @param object $member Member row.
	 * @return bool
	 */
	public static function is_suspended( $member ) {
		if ( ! $member || empty( $member->status ) ) {
			return false;
		}

		return 'suspended' === $member->status;
	}

	const PER_PAGE = 20;

	/**
	 * Query members for admin list.
	 *
	 * @param array<string, mixed> $args Query args.
	 * @return array{members: object[], total: int, pages: int}
	 */
	public static function query_admin( $args = array() ) {
		global $wpdb;

		$defaults = array(
			'status'   => '',
			'search'   => '',
			'page'     => 1,
			'per_page' => self::PER_PAGE,
		);

		$args   = wp_parse_args( $args, $defaults );
		$table  = doa_table( 'members' );
		$where  = array( '1=1' );
		$params = array();

		if ( 'expired' === $args['status'] ) {
			$expired_ids = DOA_Subscriptions::get_expired_member_ids();
			if ( empty( $expired_ids ) ) {
				return array( 'members' => array(), 'total' => 0, 'pages' => 0 );
			}
			$placeholders = implode( ', ', array_fill( 0, count( $expired_ids ), '%d' ) );
			$where[]      = "id IN ({$placeholders})";
			$params       = array_merge( $params, $expired_ids );
		} elseif ( '' !== $args['status'] && 'all' !== $args['status'] ) {
			$where[]  = 'status = %s';
			$params[] = sanitize_key( $args['status'] );
		}

		if ( '' !== $args['search'] ) {
			$like     = '%' . $wpdb->esc_like( sanitize_text_field( $args['search'] ) ) . '%';
			$where[]  = '(full_name LIKE %s OR email LIKE %s)';
			$params[] = $like;
			$params[] = $like;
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
		$members = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM `{$table}` WHERE {$where_sql} ORDER BY created_at DESC LIMIT %d OFFSET %d",
				$list_params
			)
		);

		return array(
			'members' => is_array( $members ) ? $members : array(),
			'total'   => $total,
			'pages'   => (int) ceil( $total / $per_page ),
		);
	}

	/**
	 * Get full member details for admin view.
	 *
	 * @param int $member_id Member ID.
	 * @return array<string, mixed>|null
	 */
	public static function get_admin_details( $member_id ) {
		$member = self::get_by_id( $member_id );

		if ( ! $member ) {
			return null;
		}

		global $wpdb;

		$comments_table = doa_table( 'comments' );
		$subs           = $wpdb->get_results(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
				"SELECT * FROM `" . doa_table( 'subscriptions' ) . "` WHERE member_id = %d ORDER BY created_at DESC",
				absint( $member_id )
			)
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		$comments = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT c.*, v.title AS video_title FROM `{$comments_table}` c
				LEFT JOIN `" . doa_table( 'videos' ) . "` v ON v.id = c.video_id
				WHERE c.member_id = %d ORDER BY c.created_at DESC LIMIT 20",
				absint( $member_id )
			)
		);

		$subscription_history = array();
		if ( is_array( $subs ) ) {
			foreach ( $subs as $sub ) {
				$subscription_history[] = DOA_Subscriptions::format_admin_list_item( $sub );
			}
		}

		$comment_items = array();
		if ( is_array( $comments ) ) {
			foreach ( $comments as $comment ) {
				$comment_items[] = array(
					'id'          => (int) $comment->id,
					'video_title' => $comment->video_title ?? '',
					'comment'     => $comment->comment,
					'status'      => $comment->status,
					'time_ago'    => doa_human_time_diff( $comment->created_at ),
				);
			}
		}

		$details = self::format_admin_list_item( $member );
		$details['phone']                  = $member->phone;
		$details['avatar']                 = $member->avatar;
		$details['videos_watched']         = (int) $member->videos_watched;
		$details['comments_count']         = self::count_comments( $member_id );
		$details['subscription_history']   = $subscription_history;
		$details['comments']               = $comment_items;

		return $details;
	}

	/**
	 * Delete a member and related data.
	 *
	 * @param int $member_id Member ID.
	 * @return true|WP_Error
	 */
	public static function delete_member( $member_id ) {
		global $wpdb;

		$member = self::get_by_id( $member_id );

		if ( ! $member ) {
			return new WP_Error( 'doa_member_missing', __( 'Member not found.', 'dr-organics-academy' ) );
		}

		$tables = array(
			doa_table( 'notifications' ),
			doa_table( 'comments' ),
			doa_table( 'subscriptions' ),
			doa_table( 'password_resets' ),
			doa_table( 'members' ),
		);

		foreach ( $tables as $table ) {
			if ( doa_table( 'members' ) === $table ) {
				$wpdb->delete( $table, array( 'id' => absint( $member_id ) ), array( '%d' ) );
				continue;
			}

			$wpdb->delete( $table, array( 'member_id' => absint( $member_id ) ), array( '%d' ) );
		}

		if ( ! empty( $member->user_id ) ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
			wp_delete_user( (int) $member->user_id );
		}

		return true;
	}

	/**
	 * Format member for admin tables.
	 *
	 * @param object $member Member row.
	 * @return array<string, mixed>
	 */
	public static function format_admin_list_item( $member ) {
		$subscription      = DOA_Subscriptions::get_active_for_member( (int) $member->id );
		$latest_subscription = DOA_Subscriptions::get_latest_for_member( (int) $member->id );
		$sub_status        = 'none';

		if ( $subscription ) {
			$sub_status = 'active';
		} elseif ( $latest_subscription ) {
			$sub_status = $latest_subscription->status;
			if ( strtotime( $latest_subscription->end_date ) < current_time( 'timestamp' ) ) {
				$sub_status = 'expired';
			}
		}

		return array(
			'id'                  => (int) $member->id,
			'full_name'           => $member->full_name,
			'email'               => $member->email,
			'status'              => $member->status,
			'status_label'        => ucfirst( $member->status ),
			'subscription_status' => $sub_status,
			'joined_label'        => doa_format_date( $member->created_at ),
			'joined_at'           => $member->created_at,
			'time_ago'            => doa_human_time_diff( $member->created_at ),
		);
	}
}
