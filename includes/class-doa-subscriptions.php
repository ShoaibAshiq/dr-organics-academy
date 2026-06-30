<?php
/**
 * Subscription data access and status checks.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Subscriptions
 */
class DOA_Subscriptions {

	/**
	 * Subscription statuses treated as active access.
	 *
	 * @return string[]
	 */
	public static function get_active_statuses() {
		return array( 'active' );
	}

	/**
	 * Get the latest subscription row for a member.
	 *
	 * @param int $member_id Member ID.
	 * @return object|null
	 */
	public static function get_latest_for_member( $member_id ) {
		global $wpdb;

		$table = doa_table( 'subscriptions' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		return $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM `{$table}` WHERE member_id = %d ORDER BY id DESC LIMIT 1",
				absint( $member_id )
			)
		);
	}

	/**
	 * Get the current active subscription for a member.
	 *
	 * @param int $member_id Member ID.
	 * @return object|null
	 */
	public static function get_active_for_member( $member_id ) {
		global $wpdb;

		$table      = doa_table( 'subscriptions' );
		$now        = current_time( 'mysql' );
		$statuses   = self::get_active_statuses();
		$placeholders = implode( ', ', array_fill( 0, count( $statuses ), '%s' ) );

		$query = "SELECT * FROM `{$table}`
			WHERE member_id = %d
			AND status IN ({$placeholders})
			AND start_date <= %s
			AND end_date >= %s
			ORDER BY id DESC
			LIMIT 1";

		$prepare_args = array_merge(
			array( absint( $member_id ) ),
			$statuses,
			array( $now, $now )
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- dynamic IN list uses placeholders.
		return $wpdb->get_row( $wpdb->prepare( $query, $prepare_args ) );
	}

	/**
	 * Whether a member has an active, non-expired subscription.
	 *
	 * @param int $member_id Member ID.
	 * @return bool
	 */
	public static function has_active_subscription( $member_id ) {
		return null !== self::get_active_for_member( $member_id );
	}

	/**
	 * Create a new active subscription for a member.
	 *
	 * @param int                  $member_id Member ID.
	 * @param array<string, mixed> $args      Optional subscription data.
	 * @return int|WP_Error Subscription ID on success.
	 */
	public static function create_for_member( $member_id, $args = array() ) {
		global $wpdb;

		$member_id = absint( $member_id );

		if ( $member_id < 1 ) {
			return new WP_Error(
				'doa_invalid_member',
				__( 'Invalid member account.', 'dr-organics-academy' )
			);
		}

		if ( self::has_active_subscription( $member_id ) ) {
			return new WP_Error(
				'doa_already_subscribed',
				__( 'You already have an active subscription.', 'dr-organics-academy' )
			);
		}

		$defaults = array(
			'plan_name'              => __( 'Academy Monthly', 'dr-organics-academy' ),
			'price'                  => doa_get_setting( 'subscriptions', 'monthly_price', '5' ),
			'currency'               => doa_get_setting( 'subscriptions', 'currency', 'GBP' ),
			'square_subscription_id' => '',
		);

		$args = wp_parse_args( $args, $defaults );

		$now = current_time( 'mysql' );
		$end = gmdate(
			'Y-m-d H:i:s',
			strtotime( '+1 month', current_time( 'timestamp' ) )
		);

		$inserted = $wpdb->insert(
			doa_table( 'subscriptions' ),
			array(
				'member_id'              => $member_id,
				'plan_name'              => sanitize_text_field( $args['plan_name'] ),
				'price'                  => (float) $args['price'],
				'currency'               => strtoupper( sanitize_text_field( $args['currency'] ) ),
				'status'                 => 'active',
				'start_date'             => $now,
				'end_date'               => $end,
				'square_subscription_id' => sanitize_text_field( $args['square_subscription_id'] ),
				'created_at'             => $now,
			),
			array( '%d', '%s', '%f', '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		if ( ! $inserted ) {
			return new WP_Error(
				'doa_subscription_create_failed',
				__( 'Could not activate your subscription. Please try again.', 'dr-organics-academy' )
			);
		}

		$subscription_id = (int) $wpdb->insert_id;

		self::notify_payment_success( $member_id, $subscription_id );
		DOA_Admin_Stats::flush_cache();

		return $subscription_id;
	}

	/**
	 * Get member IDs with an active subscription.
	 *
	 * @return int[]
	 */
	public static function get_active_member_ids() {
		global $wpdb;

		$table        = doa_table( 'subscriptions' );
		$members_table = doa_table( 'members' );
		$now          = current_time( 'mysql' );
		$statuses     = self::get_active_statuses();
		$placeholders = implode( ', ', array_fill( 0, count( $statuses ), '%s' ) );

		$query = "SELECT DISTINCT s.member_id
			FROM `{$table}` s
			INNER JOIN `{$members_table}` m ON m.id = s.member_id
			WHERE s.status IN ({$placeholders})
			AND s.start_date <= %s
			AND s.end_date >= %s
			AND m.status = 'active'";

		$prepare_args = array_merge( $statuses, array( $now, $now ) );

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- dynamic IN list uses placeholders.
		$rows = $wpdb->get_col( $wpdb->prepare( $query, $prepare_args ) );

		return array_map( 'intval', is_array( $rows ) ? $rows : array() );
	}

	/**
	 * Get member IDs with an expired subscription and no active one.
	 *
	 * @return int[]
	 */
	public static function get_expired_member_ids() {
		global $wpdb;

		$table         = doa_table( 'subscriptions' );
		$members_table = doa_table( 'members' );
		$now           = current_time( 'mysql' );
		$active_ids    = self::get_active_member_ids();

		$query = "SELECT DISTINCT s.member_id
			FROM `{$table}` s
			INNER JOIN `{$members_table}` m ON m.id = s.member_id
			WHERE s.end_date < %s
			AND m.status = 'active'";

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table names are plugin-controlled.
		$rows = $wpdb->get_col( $wpdb->prepare( $query, $now ) );
		$rows = array_map( 'intval', is_array( $rows ) ? $rows : array() );

		if ( empty( $active_ids ) ) {
			return $rows;
		}

		return array_values( array_diff( $rows, $active_ids ) );
	}

	/**
	 * Get subscriptions expiring in exactly three days.
	 *
	 * @return object[]
	 */
	public static function get_expiring_in_three_days() {
		global $wpdb;

		$table = doa_table( 'subscriptions' );
		$start = gmdate( 'Y-m-d 00:00:00', strtotime( '+3 days', current_time( 'timestamp' ) ) );
		$end   = gmdate( 'Y-m-d 23:59:59', strtotime( '+3 days', current_time( 'timestamp' ) ) );
		$statuses = self::get_active_statuses();
		$placeholders = implode( ', ', array_fill( 0, count( $statuses ), '%s' ) );

		$query = "SELECT * FROM `{$table}`
			WHERE status IN ({$placeholders})
			AND end_date BETWEEN %s AND %s";

		$prepare_args = array_merge( $statuses, array( $start, $end ) );

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- dynamic IN list uses placeholders.
		$rows = $wpdb->get_results( $wpdb->prepare( $query, $prepare_args ) );

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Get subscriptions that expired within the last day.
	 *
	 * @return object[]
	 */
	public static function get_recently_expired() {
		global $wpdb;

		$table = doa_table( 'subscriptions' );
		$start = gmdate( 'Y-m-d 00:00:00', strtotime( '-1 day', current_time( 'timestamp' ) ) );
		$end   = current_time( 'mysql' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM `{$table}` WHERE end_date BETWEEN %s AND %s ORDER BY end_date DESC",
				$start,
				$end
			)
		);

		return is_array( $rows ) ? $rows : array();
	}

	const PER_PAGE = 20;

	/**
	 * Query subscriptions for admin list.
	 *
	 * @param array<string, mixed> $args Query args.
	 * @return array{subscriptions: object[], total: int, pages: int}
	 */
	public static function query_admin( $args = array() ) {
		global $wpdb;

		$defaults = array(
			'status'   => '',
			'search'   => '',
			'page'     => 1,
			'per_page' => self::PER_PAGE,
		);

		$args          = wp_parse_args( $args, $defaults );
		$table         = doa_table( 'subscriptions' );
		$members_table = doa_table( 'members' );
		$now           = current_time( 'mysql' );
		$where         = array( '1=1' );
		$params        = array();

		if ( 'active' === $args['status'] ) {
			$where[]  = 's.status = %s AND s.start_date <= %s AND s.end_date >= %s';
			$params[] = 'active';
			$params[] = $now;
			$params[] = $now;
		} elseif ( 'expired' === $args['status'] ) {
			$where[]  = '(s.status = %s OR s.end_date < %s)';
			$params[] = 'expired';
			$params[] = $now;
		} elseif ( 'cancelled' === $args['status'] ) {
			$where[]  = 's.status = %s';
			$params[] = 'cancelled';
		}

		if ( '' !== $args['search'] ) {
			$like     = '%' . $wpdb->esc_like( sanitize_text_field( $args['search'] ) ) . '%';
			$where[]  = '(m.full_name LIKE %s OR m.email LIKE %s)';
			$params[] = $like;
			$params[] = $like;
		}

		$where_sql = implode( ' AND ', $where );
		$per_page  = max( 1, absint( $args['per_page'] ) );
		$page      = max( 1, absint( $args['page'] ) );
		$offset    = ( $page - 1 ) * $per_page;

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- table names are plugin-controlled.
		$total = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM `{$table}` s
				INNER JOIN `{$members_table}` m ON m.id = s.member_id
				WHERE {$where_sql}",
				$params
			)
		);

		$list_params   = $params;
		$list_params[] = $per_page;
		$list_params[] = $offset;

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- table names are plugin-controlled.
		$subscriptions = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT s.*, m.full_name AS member_name, m.email AS member_email
				FROM `{$table}` s
				INNER JOIN `{$members_table}` m ON m.id = s.member_id
				WHERE {$where_sql}
				ORDER BY s.created_at DESC
				LIMIT %d OFFSET %d",
				$list_params
			)
		);

		return array(
			'subscriptions' => is_array( $subscriptions ) ? $subscriptions : array(),
			'total'         => $total,
			'pages'         => (int) ceil( $total / $per_page ),
		);
	}

	/**
	 * Get subscription by ID.
	 *
	 * @param int $subscription_id Subscription ID.
	 * @return object|null
	 */
	public static function get_by_id( $subscription_id ) {
		global $wpdb;

		$table = doa_table( 'subscriptions' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		return $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM `{$table}` WHERE id = %d LIMIT 1",
				absint( $subscription_id )
			)
		);
	}

	/**
	 * Cancel a subscription manually.
	 *
	 * @param int $subscription_id Subscription ID.
	 * @return true|WP_Error
	 */
	public static function cancel( $subscription_id ) {
		global $wpdb;

		$subscription = self::get_by_id( $subscription_id );

		if ( ! $subscription ) {
			return new WP_Error( 'doa_subscription_missing', __( 'Subscription not found.', 'dr-organics-academy' ) );
		}

		$updated = $wpdb->update(
			doa_table( 'subscriptions' ),
			array( 'status' => 'cancelled' ),
			array( 'id' => absint( $subscription_id ) ),
			array( '%s' ),
			array( '%d' )
		);

		if ( false === $updated ) {
			return new WP_Error( 'doa_subscription_cancel_failed', __( 'Could not cancel subscription.', 'dr-organics-academy' ) );
		}

		$member = DOA_Members::get_by_id( (int) $subscription->member_id );
		if ( $member ) {
			DOA_Email::send_subscription_cancelled( $member, $subscription );
		}

		return true;
	}

	/**
	 * Extend a subscription by adding days to end date.
	 *
	 * @param int $subscription_id Subscription ID.
	 * @param int $days            Days to add.
	 * @return true|WP_Error
	 */
	public static function extend( $subscription_id, $days ) {
		global $wpdb;

		$subscription = self::get_by_id( $subscription_id );
		$days         = absint( $days );

		if ( ! $subscription ) {
			return new WP_Error( 'doa_subscription_missing', __( 'Subscription not found.', 'dr-organics-academy' ) );
		}

		if ( $days < 1 ) {
			return new WP_Error( 'doa_subscription_invalid_days', __( 'Please enter at least one day.', 'dr-organics-academy' ) );
		}

		$base_date = strtotime( $subscription->end_date ) > current_time( 'timestamp' )
			? $subscription->end_date
			: current_time( 'mysql' );

		$new_end = gmdate( 'Y-m-d H:i:s', strtotime( '+' . $days . ' days', strtotime( $base_date ) ) );

		$updated = $wpdb->update(
			doa_table( 'subscriptions' ),
			array(
				'end_date' => $new_end,
				'status'   => 'active',
			),
			array( 'id' => absint( $subscription_id ) ),
			array( '%s', '%s' ),
			array( '%d' )
		);

		if ( false === $updated ) {
			return new WP_Error( 'doa_subscription_extend_failed', __( 'Could not extend subscription.', 'dr-organics-academy' ) );
		}

		return true;
	}

	/**
	 * Payment history for a member.
	 *
	 * @param int $member_id Member ID.
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_payment_history_for_member( $member_id ) {
		global $wpdb;

		$table = doa_table( 'subscriptions' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM `{$table}` WHERE member_id = %d ORDER BY created_at DESC",
				absint( $member_id )
			)
		);

		$history = array();

		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				$history[] = self::format_admin_list_item( $row );
			}
		}

		return $history;
	}

	/**
	 * Recent payments for dashboard.
	 *
	 * @param int $limit Limit.
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_recent_payments( $limit = 5 ) {
		global $wpdb;

		$table         = doa_table( 'subscriptions' );
		$members_table = doa_table( 'members' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table names are plugin-controlled.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT s.*, m.full_name AS member_name
				FROM `{$table}` s
				INNER JOIN `{$members_table}` m ON m.id = s.member_id
				ORDER BY s.created_at DESC
				LIMIT %d",
				absint( $limit )
			)
		);

		$payments = array();

		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				$formatted = self::format_admin_list_item( $row );
				$formatted['member_name'] = $row->member_name;
				$payments[] = $formatted;
			}
		}

		return $payments;
	}

	/**
	 * Count failed/pending payment attempts.
	 *
	 * @return int
	 */
	public static function count_failed_payments() {
		global $wpdb;

		$table = doa_table( 'subscriptions' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM `{$table}` WHERE status = %s",
				'pending'
			)
		);
	}

	/**
	 * Build CSV export rows.
	 *
	 * @param array<string, mixed> $args Query args.
	 * @return array<int, string[]>
	 */
	public static function get_csv_rows( $args = array() ) {
		$result = self::query_admin(
			array_merge(
				$args,
				array(
					'page'     => 1,
					'per_page' => 10000,
				)
			)
		);

		$rows = array(
			array( 'Member', 'Email', 'Plan', 'Price', 'Currency', 'Status', 'Start Date', 'End Date', 'Created' ),
		);

		foreach ( $result['subscriptions'] as $subscription ) {
			$formatted = self::format_admin_list_item( $subscription );
			$rows[]    = array(
				$subscription->member_name ?? '',
				$subscription->member_email ?? '',
				$formatted['plan_name'],
				$formatted['price'],
				$formatted['currency'],
				$formatted['status_label'],
				$formatted['start_date'],
				$formatted['end_date'],
				$formatted['created_at'],
			);
		}

		return $rows;
	}

	/**
	 * Format subscription for admin API responses.
	 *
	 * @param object $subscription Subscription row.
	 * @return array<string, mixed>
	 */
	public static function format_admin_list_item( $subscription ) {
		$currency = $subscription->currency ?? doa_get_setting( 'subscriptions', 'currency', 'GBP' );
		$symbol   = doa_get_currency_symbol( $currency );
		$display  = self::get_display_status( $subscription );

		return array(
			'id'              => (int) $subscription->id,
			'member_id'       => (int) $subscription->member_id,
			'member_name'     => $subscription->member_name ?? '',
			'plan_name'       => $subscription->plan_name,
			'price'           => (float) $subscription->price,
			'price_label'     => $symbol . number_format_i18n( (float) $subscription->price, 2 ),
			'currency'        => $currency,
			'status'          => $subscription->status,
			'status_label'    => ucfirst( $display ),
			'display_status'  => $display,
			'badge_class'     => self::get_status_badge_class( $display ),
			'start_date'      => $subscription->start_date,
			'end_date'        => $subscription->end_date,
			'start_label'     => doa_format_date( $subscription->start_date ),
			'end_label'       => doa_format_date( $subscription->end_date ),
			'date_label'      => doa_format_date( $subscription->created_at ),
			'created_at'      => $subscription->created_at,
			'time_ago'        => doa_human_time_diff( $subscription->created_at ),
		);
	}

	/**
	 * Map subscription row to UI display status.
	 *
	 * @param object $subscription Subscription row.
	 * @return string
	 */
	public static function get_display_status( $subscription ) {
		$now = current_time( 'timestamp' );

		if ( 'cancelled' === $subscription->status ) {
			return 'cancelled';
		}

		if ( 'pending' === $subscription->status ) {
			return 'failed';
		}

		if ( 'active' === $subscription->status && strtotime( $subscription->end_date ) >= $now ) {
			return 'completed';
		}

		if ( 'expired' === $subscription->status || strtotime( $subscription->end_date ) < $now ) {
			return 'expired';
		}

		return sanitize_key( $subscription->status );
	}

	/**
	 * CSS badge class for display status.
	 *
	 * @param string $display_status Display status.
	 * @return string
	 */
	public static function get_status_badge_class( $display_status ) {
		$map = array(
			'completed' => 'dro-status-completed',
			'active'    => 'dro-status-active',
			'failed'    => 'dro-status-failed',
			'pending'   => 'dro-status-pending',
			'cancelled' => 'dro-status-refunded',
			'expired'   => 'dro-status-suspended',
		);

		return $map[ $display_status ] ?? 'dro-status-pending';
	}

	/**
	 * Fire payment success hook for email and integrations.
	 *
	 * @param int $member_id       Member ID.
	 * @param int $subscription_id Subscription ID.
	 */
	public static function notify_payment_success( $member_id, $subscription_id ) {
		do_action( 'doa_payment_success', absint( $member_id ), absint( $subscription_id ) );
	}

	/**
	 * Fire payment failed hook for email and integrations.
	 *
	 * @param int    $member_id       Member ID.
	 * @param int    $subscription_id Subscription ID.
	 * @param string $reason          Failure reason.
	 */
	public static function notify_payment_failed( $member_id, $subscription_id, $reason = '' ) {
		do_action(
			'doa_payment_failed',
			absint( $member_id ),
			absint( $subscription_id ),
			sanitize_text_field( $reason )
		);
	}
}
