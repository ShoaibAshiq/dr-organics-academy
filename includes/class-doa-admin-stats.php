<?php
/**
 * Admin dashboard statistics.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Admin_Stats
 */
class DOA_Admin_Stats {

	/**
	 * Overview stats for the admin dashboard.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_overview() {
		return DOA_Cache::remember(
			'admin_stats_overview',
			function () {
				return self::build_overview();
			},
			DOA_Cache::TTL_SHORT
		);
	}

	/**
	 * Build overview stats without caching.
	 *
	 * @return array<string, mixed>
	 */
	private static function build_overview() {
		global $wpdb;

		$members_table        = doa_table( 'members' );
		$subscriptions_table  = doa_table( 'subscriptions' );
		$videos_table         = doa_table( 'videos' );
		$now                  = current_time( 'mysql' );
		$month_start          = gmdate( 'Y-m-01 00:00:00', current_time( 'timestamp' ) );
		$month_end            = gmdate( 'Y-m-t 23:59:59', current_time( 'timestamp' ) );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		$total_members = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$members_table}`" );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		$active_subscriptions = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM `{$subscriptions_table}` WHERE status = %s AND start_date <= %s AND end_date >= %s",
				'active',
				$now,
				$now
			)
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		$revenue_month = (float) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COALESCE(SUM(price), 0) FROM `{$subscriptions_table}` WHERE status = %s AND created_at BETWEEN %s AND %s",
				'active',
				$month_start,
				$month_end
			)
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		$total_videos = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$videos_table}`" );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		$new_members_month = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM `{$members_table}` WHERE created_at BETWEEN %s AND %s",
				$month_start,
				$month_end
			)
		);

		$retention = $total_members > 0 ? round( ( $active_subscriptions / $total_members ) * 100 ) : 0;

		$currency = doa_get_setting( 'subscriptions', 'currency', 'GBP' );

		return array(
			'total_members'        => $total_members,
			'active_subscriptions' => $active_subscriptions,
			'revenue_month'        => $revenue_month,
			'revenue_month_label'  => doa_get_currency_symbol( $currency ) . number_format_i18n( $revenue_month, 2 ),
			'total_videos'         => $total_videos,
			'new_members_month'    => $new_members_month,
			'retention_rate'       => $retention,
			'pending_comments'     => DOA_Comments::count_pending(),
		);
	}

	/**
	 * Extended analytics for admin dashboard.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_analytics() {
		return DOA_Cache::remember(
			'admin_stats_analytics',
			function () {
				return self::build_analytics();
			},
			DOA_Cache::TTL_SHORT
		);
	}

	/**
	 * Invalidate cached admin statistics.
	 */
	public static function flush_cache() {
		DOA_Cache::forget( 'admin_stats_overview' );
		DOA_Cache::forget( 'admin_stats_analytics' );
	}

	/**
	 * Build analytics without caching.
	 *
	 * @return array<string, mixed>
	 */
	private static function build_analytics() {
		global $wpdb;

		$members_table       = doa_table( 'members' );
		$subscriptions_table = doa_table( 'subscriptions' );
		$videos_table        = doa_table( 'videos' );
		$comments_table      = doa_table( 'comments' );

		$this_month_start = gmdate( 'Y-m-01 00:00:00', current_time( 'timestamp' ) );
		$this_month_end   = gmdate( 'Y-m-t 23:59:59', current_time( 'timestamp' ) );
		$last_month_start = gmdate( 'Y-m-01 00:00:00', strtotime( '-1 month', current_time( 'timestamp' ) ) );
		$last_month_end   = gmdate( 'Y-m-t 23:59:59', strtotime( '-1 month', current_time( 'timestamp' ) ) );
		$now              = current_time( 'mysql' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		$revenue_this = (float) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COALESCE(SUM(price), 0) FROM `{$subscriptions_table}` WHERE status = %s AND created_at BETWEEN %s AND %s",
				'active',
				$this_month_start,
				$this_month_end
			)
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		$revenue_last = (float) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COALESCE(SUM(price), 0) FROM `{$subscriptions_table}` WHERE status = %s AND created_at BETWEEN %s AND %s",
				'active',
				$last_month_start,
				$last_month_end
			)
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		$members_this = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM `{$members_table}` WHERE created_at BETWEEN %s AND %s",
				$this_month_start,
				$this_month_end
			)
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		$members_last = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM `{$members_table}` WHERE created_at BETWEEN %s AND %s",
				$last_month_start,
				$last_month_end
			)
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		$active_count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM `{$subscriptions_table}` WHERE status = %s AND start_date <= %s AND end_date >= %s",
				'active',
				$now,
				$now
			)
		);

		$expired_count = count( DOA_Subscriptions::get_expired_member_ids() );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		$top_watched = $wpdb->get_results(
			"SELECT id, title, views FROM `{$videos_table}` WHERE status = 'published' ORDER BY views DESC LIMIT 5"
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		$top_commented = $wpdb->get_results(
			"SELECT v.id, v.title, COUNT(c.id) AS comment_count
			FROM `{$videos_table}` v
			INNER JOIN `{$comments_table}` c ON c.video_id = v.id
			WHERE c.status = 'approved'
			GROUP BY v.id, v.title
			ORDER BY comment_count DESC
			LIMIT 5"
		);

		$currency = doa_get_setting( 'subscriptions', 'currency', 'GBP' );
		$symbol   = doa_get_currency_symbol( $currency );

		return array(
			'revenue'       => array(
				'this_month'       => $revenue_this,
				'last_month'       => $revenue_last,
				'this_month_label' => $symbol . number_format_i18n( $revenue_this, 2 ),
				'last_month_label' => $symbol . number_format_i18n( $revenue_last, 2 ),
				'change_percent'   => self::percent_change( $revenue_last, $revenue_this ),
			),
			'new_members'   => array(
				'this_month'     => $members_this,
				'last_month'     => $members_last,
				'change_percent' => self::percent_change( $members_last, $members_this ),
			),
			'subscriptions' => array(
				'active'  => $active_count,
				'expired' => $expired_count,
			),
			'top_watched'   => self::format_video_rank( is_array( $top_watched ) ? $top_watched : array(), 'views' ),
			'top_commented' => self::format_video_rank( is_array( $top_commented ) ? $top_commented : array(), 'comment_count' ),
		);
	}

	/**
	 * Recent members for dashboard table.
	 *
	 * @param int $limit Limit.
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_recent_members( $limit = 5 ) {
		global $wpdb;

		$table = doa_table( 'members' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM `{$table}` ORDER BY created_at DESC LIMIT %d",
				absint( $limit )
			)
		);

		$members = array();

		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				$members[] = DOA_Members::format_admin_list_item( $row );
			}
		}

		return $members;
	}

	/**
	 * Recent subscription payments.
	 *
	 * @param int $limit Limit.
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_recent_payments( $limit = 5 ) {
		return DOA_Subscriptions::get_recent_payments( $limit );
	}

	/**
	 * Build admin alert dropdown items from live data.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_alerts() {
		$overview  = self::get_overview();
		$alerts    = array();
		$page_urls = array(
			'admin_comments'      => doa_page_url( 'admin_comments' ),
			'admin_members'       => doa_page_url( 'admin_members' ),
			'admin_subscriptions' => doa_page_url( 'admin_subscriptions' ),
			'admin_videos'        => doa_page_url( 'admin_videos' ),
			'admin_notifications' => doa_page_url( 'admin_notifications' ),
		);

		if ( ! empty( $overview['pending_comments'] ) ) {
			$alerts[] = array(
				'id'         => 'pending_comments_' . (int) $overview['pending_comments'],
				'url'        => $page_urls['admin_comments'],
				'icon_class' => 'dro-notif-orange',
				'icon'       => 'fas fa-comments',
				'text'       => sprintf(
					/* translators: %d: pending comment count */
					__( '<strong>%d comments</strong> need moderation', 'dr-organics-academy' ),
					(int) $overview['pending_comments']
				),
				'time'       => __( 'Pending review', 'dr-organics-academy' ),
				'unread'     => true,
			);
		}

		foreach ( self::get_recent_members( 1 ) as $member ) {
			$alerts[] = array(
				'id'         => 'new_member_' . (int) ( $member['id'] ?? 0 ),
				'url'        => $page_urls['admin_members'],
				'icon_class' => 'dro-notif-green',
				'icon'       => 'fas fa-user-plus',
				'text'       => sprintf(
					/* translators: %s: member name */
					__( 'New member signup: <strong>%s</strong>', 'dr-organics-academy' ),
					$member['full_name']
				),
				'time'       => $member['joined_label'] ?? '',
				'unread'     => true,
			);
			break;
		}

		foreach ( self::get_recent_likes( 2 ) as $like ) {
			$alerts[] = array(
				'id'         => 'video_like_' . (int) ( $like['id'] ?? 0 ),
				'url'        => $page_urls['admin_videos'],
				'icon_class' => 'dro-notif-grey',
				'icon'       => 'fas fa-thumbs-up',
				'text'       => sprintf(
					/* translators: 1: member name, 2: video title */
					__( '<strong>%1$s</strong> liked "%2$s"', 'dr-organics-academy' ),
					$like['member_name'],
					$like['video_title']
				),
				'time'       => $like['time_ago'],
				'unread'     => true,
			);
		}

		foreach ( self::get_recent_payments( 3 ) as $payment ) {
			$status         = $payment['display_status'] ?? $payment['status'] ?? '';
			$payment_id     = (int) ( $payment['id'] ?? 0 );
			$payment_key    = 'subscription_' . $payment_id;

			if ( in_array( $status, array( 'failed', 'pending' ), true ) ) {
				$alerts[] = array(
					'id'         => 'payment_issue_' . $payment_id,
					'url'        => $page_urls['admin_subscriptions'],
					'icon_class' => 'dro-notif-red',
					'icon'       => 'fas fa-exclamation-circle',
					'text'       => sprintf(
						/* translators: %s: member name */
						__( 'Payment issue from <strong>%s</strong>', 'dr-organics-academy' ),
						$payment['member_name']
					),
					'time'       => $payment['date_label'] ?? '',
					'unread'     => true,
				);
				continue;
			}

			$alerts[] = array(
				'id'         => $payment_key,
				'url'        => $page_urls['admin_subscriptions'],
				'icon_class' => 'dro-notif-grey',
				'icon'       => 'fas fa-credit-card',
				'text'       => sprintf(
					/* translators: %s: member name */
					__( 'New subscription: <strong>%s</strong>', 'dr-organics-academy' ),
					$payment['member_name']
				),
				'time'       => $payment['date_label'] ?? '',
				'unread'     => true,
			);
		}

		return $alerts;
	}

	/**
	 * Recent video likes for admin alerts.
	 *
	 * @param int $limit Limit.
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_recent_likes( $limit = 3 ) {
		global $wpdb;

		$table         = doa_table( 'video_likes' );
		$videos_table  = doa_table( 'videos' );
		$members_table = doa_table( 'members' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table names are plugin-controlled.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT l.id, l.created_at, m.full_name AS member_name, v.title AS video_title
				FROM `{$table}` l
				INNER JOIN `{$members_table}` m ON m.id = l.member_id
				INNER JOIN `{$videos_table}` v ON v.id = l.video_id
				ORDER BY l.created_at DESC
				LIMIT %d",
				absint( $limit )
			)
		);

		$likes = array();

		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				$likes[] = array(
					'id'          => (int) $row->id,
					'member_name' => $row->member_name,
					'video_title' => $row->video_title,
					'time_ago'    => doa_human_time_diff( $row->created_at ),
				);
			}
		}

		return $likes;
	}

	/**
	 * Calculate percent change.
	 *
	 * @param float $old Old value.
	 * @param float $new New value.
	 * @return float
	 */
	private static function percent_change( $old, $new ) {
		$old = (float) $old;
		$new = (float) $new;

		if ( $old <= 0 ) {
			return $new > 0 ? 100 : 0;
		}

		return round( ( ( $new - $old ) / $old ) * 100, 1 );
	}

	/**
	 * Format ranked video rows.
	 *
	 * @param object[] $rows  Video rows.
	 * @param string   $field Metric field.
	 * @return array<int, array<string, mixed>>
	 */
	private static function format_video_rank( $rows, $field ) {
		$formatted = array();

		foreach ( $rows as $row ) {
			$formatted[] = array(
				'id'     => (int) $row->id,
				'title'  => $row->title,
				'metric' => (int) ( $row->$field ?? 0 ),
			);
		}

		return $formatted;
	}
}
