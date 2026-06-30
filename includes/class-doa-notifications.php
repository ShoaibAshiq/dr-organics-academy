<?php
/**
 * Notification queries, delivery, and automation.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Notifications
 */
class DOA_Notifications {

	const MAX_TITLE_LENGTH   = 100;
	const MAX_MESSAGE_LENGTH = 500;
	const PER_PAGE           = 10;

	/**
	 * Allowed notification types.
	 *
	 * @return string[]
	 */
	public static function get_types() {
		return array( 'info', 'warning', 'success', 'announcement' );
	}

	/**
	 * Get unread notifications for a member.
	 *
	 * @param int $member_id Member ID.
	 * @param int $limit     Result limit.
	 * @return object[]
	 */
	public static function get_unread_for_member( $member_id, $limit = 3 ) {
		global $wpdb;

		$table = doa_table( 'notifications' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM `{$table}` WHERE member_id = %d AND is_read = 0 ORDER BY created_at DESC LIMIT %d",
				absint( $member_id ),
				absint( $limit )
			)
		);
	}

	/**
	 * Count unread notifications for a member.
	 *
	 * @param int $member_id Member ID.
	 * @return int
	 */
	public static function count_unread( $member_id ) {
		global $wpdb;

		$table = doa_table( 'notifications' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM `{$table}` WHERE member_id = %d AND is_read = 0",
				absint( $member_id )
			)
		);
	}

	/**
	 * Get paginated notifications for a member.
	 *
	 * @param int    $member_id Member ID.
	 * @param int    $page      Page number.
	 * @param string $type      Optional type filter.
	 * @return array{notifications: object[], total: int, pages: int}
	 */
	public static function get_for_member( $member_id, $page = 1, $type = '' ) {
		global $wpdb;

		$table    = doa_table( 'notifications' );
		$per_page = self::PER_PAGE;
		$page     = max( 1, absint( $page ) );
		$offset   = ( $page - 1 ) * $per_page;
		$where    = 'member_id = %d';
		$params   = array( absint( $member_id ) );

		if ( '' !== $type && 'all' !== $type && in_array( $type, self::get_types(), true ) ) {
			$where   .= ' AND type = %s';
			$params[] = sanitize_key( $type );
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- table name is plugin-controlled.
		$total = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM `{$table}` WHERE {$where}",
				$params
			)
		);

		$list_params   = $params;
		$list_params[] = $per_page;
		$list_params[] = $offset;

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- table name is plugin-controlled.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM `{$table}` WHERE {$where} ORDER BY created_at DESC LIMIT %d OFFSET %d",
				$list_params
			)
		);

		return array(
			'notifications' => is_array( $rows ) ? $rows : array(),
			'total'         => $total,
			'pages'         => (int) ceil( $total / $per_page ),
		);
	}

	/**
	 * Create a notification row.
	 *
	 * @param array<string, mixed> $data Notification data.
	 * @return int|false
	 */
	public static function create( $data ) {
		global $wpdb;

		$type = sanitize_key( $data['type'] ?? 'info' );
		if ( ! in_array( $type, self::get_types(), true ) ) {
			$type = 'info';
		}

		$inserted = $wpdb->insert(
			doa_table( 'notifications' ),
			array(
				'member_id'  => absint( $data['member_id'] ?? 0 ),
				'title'      => self::sanitize_title( $data['title'] ?? '' ),
				'message'    => self::sanitize_message( $data['message'] ?? '' ),
				'type'       => $type,
				'send_group' => sanitize_text_field( $data['send_group'] ?? '' ),
				'is_read'    => 0,
				'created_at' => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%s', '%s', '%s', '%d', '%s' )
		);

		return $inserted ? (int) $wpdb->insert_id : false;
	}

	/**
	 * Send notifications to multiple members.
	 *
	 * @param int[]                  $member_ids Member IDs.
	 * @param array<string, mixed>   $payload    Notification payload.
	 * @return int Number of notifications created.
	 */
	public static function send_to_members( $member_ids, $payload ) {
		$member_ids = array_filter( array_map( 'absint', $member_ids ) );

		if ( empty( $member_ids ) ) {
			return 0;
		}

		$send_group = ! empty( $payload['send_group'] ) ? sanitize_text_field( $payload['send_group'] ) : md5( uniqid( 'doa_notify_', true ) );
		$count      = 0;

		foreach ( $member_ids as $member_id ) {
			$created = self::create(
				array(
					'member_id'  => $member_id,
					'title'      => $payload['title'] ?? '',
					'message'    => $payload['message'] ?? '',
					'type'       => $payload['type'] ?? 'info',
					'send_group' => $send_group,
				)
			);

			if ( $created ) {
				$count++;
			}
		}

		if ( $count > 0 && ! empty( $payload['queue_email'] ) ) {
			DOA_Email::queue_member_announcements( $member_ids, $payload );
		}

		return $count;
	}

	/**
	 * Resolve member IDs for an audience key.
	 *
	 * @param string $audience  Audience key.
	 * @param int    $member_id Specific member ID.
	 * @return int[]
	 */
	public static function resolve_audience_member_ids( $audience, $member_id = 0 ) {
		switch ( $audience ) {
			case 'single':
				return $member_id > 0 ? array( absint( $member_id ) ) : array();
			case 'active_subscription':
				return DOA_Subscriptions::get_active_member_ids();
			case 'expired_subscription':
				return DOA_Subscriptions::get_expired_member_ids();
			case 'all':
			default:
				return DOA_Members::get_all_ids();
		}
	}

	/**
	 * Get admin send history grouped by batch.
	 *
	 * @param int $limit Result limit.
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_admin_history( $limit = 20 ) {
		global $wpdb;

		$table = doa_table( 'notifications' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT send_group, title, message, type, MIN(created_at) AS sent_at, COUNT(*) AS recipients
				FROM `{$table}`
				WHERE send_group != ''
				GROUP BY send_group, title, message, type
				ORDER BY sent_at DESC
				LIMIT %d",
				absint( $limit )
			)
		);

		if ( ! is_array( $rows ) ) {
			return array();
		}

		$history = array();

		foreach ( $rows as $row ) {
			$history[] = array(
				'send_group'  => $row->send_group,
				'title'       => $row->title,
				'message'     => $row->message,
				'type'        => $row->type,
				'recipients'  => (int) $row->recipients,
				'sent_at'     => $row->sent_at,
				'time_ago'    => doa_human_time_diff( $row->sent_at ),
			);
		}

		return $history;
	}

	/**
	 * Delete all notifications in a send group.
	 *
	 * @param string $send_group Send group UUID.
	 * @return bool
	 */
	public static function delete_send_group( $send_group ) {
		global $wpdb;

		$send_group = sanitize_text_field( $send_group );

		if ( '' === $send_group ) {
			return false;
		}

		return false !== $wpdb->delete(
			doa_table( 'notifications' ),
			array( 'send_group' => $send_group ),
			array( '%s' )
		);
	}

	/**
	 * Delete a member's own notification.
	 *
	 * @param int $notification_id Notification ID.
	 * @param int $member_id       Member ID.
	 * @return bool
	 */
	public static function delete_for_member( $notification_id, $member_id ) {
		global $wpdb;

		return false !== $wpdb->delete(
			doa_table( 'notifications' ),
			array(
				'id'        => absint( $notification_id ),
				'member_id' => absint( $member_id ),
			),
			array( '%d', '%d' )
		);
	}

	/**
	 * Mark a notification as read for a member.
	 *
	 * @param int $notification_id Notification ID.
	 * @param int $member_id       Member ID.
	 * @return bool
	 */
	public static function mark_read( $notification_id, $member_id ) {
		global $wpdb;

		return false !== $wpdb->update(
			doa_table( 'notifications' ),
			array( 'is_read' => 1 ),
			array(
				'id'        => absint( $notification_id ),
				'member_id' => absint( $member_id ),
			),
			array( '%d' ),
			array( '%d', '%d' )
		);
	}

	/**
	 * Mark all notifications as read for a member.
	 *
	 * @param int $member_id Member ID.
	 * @return bool
	 */
	public static function mark_all_read( $member_id ) {
		global $wpdb;

		$table = doa_table( 'notifications' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		return false !== $wpdb->query(
			$wpdb->prepare(
				"UPDATE `{$table}` SET is_read = 1 WHERE member_id = %d AND is_read = 0",
				absint( $member_id )
			)
		);
	}

	/**
	 * Whether a member already has a recent notification with the same title.
	 *
	 * @param int    $member_id Member ID.
	 * @param string $title     Notification title.
	 * @param int    $days      Lookback window in days.
	 * @return bool
	 */
	public static function member_has_recent_title( $member_id, $title, $days = 7 ) {
		global $wpdb;

		$table = doa_table( 'notifications' );
		$since = gmdate( 'Y-m-d H:i:s', time() - ( absint( $days ) * DAY_IN_SECONDS ) );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		$found = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM `{$table}` WHERE member_id = %d AND title = %s AND created_at >= %s LIMIT 1",
				absint( $member_id ),
				self::sanitize_title( $title ),
				$since
			)
		);

		return ! empty( $found );
	}

	/**
	 * Whether the same message was sent recently.
	 *
	 * @param string $message Message text.
	 * @param int    $days    Lookback window in days.
	 * @return bool
	 */
	public static function message_was_sent_recently( $message, $days = 1 ) {
		global $wpdb;

		$table = doa_table( 'notifications' );
		$since = gmdate( 'Y-m-d H:i:s', time() - ( absint( $days ) * DAY_IN_SECONDS ) );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		$found = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM `{$table}` WHERE message = %s AND created_at >= %s LIMIT 1",
				self::sanitize_message( $message ),
				$since
			)
		);

		return ! empty( $found );
	}

	/**
	 * Notify all active members about a new video.
	 *
	 * @param object $video Video row.
	 * @return int
	 */
	public static function notify_new_video( $video ) {
		if ( empty( $video->title ) || 'published' !== ( $video->status ?? '' ) ) {
			return 0;
		}

		$title   = __( 'New video available', 'dr-organics-academy' );
		$message = sprintf(
			/* translators: %s: video title */
			__( 'New video available: %s', 'dr-organics-academy' ),
			$video->title
		);

		if ( self::message_was_sent_recently( $message, 1 ) ) {
			return 0;
		}

		$count = self::send_to_members(
			DOA_Subscriptions::get_active_member_ids(),
			array(
				'title'   => $title,
				'message' => $message,
				'type'    => 'success',
			)
		);

		DOA_Email::queue_new_video_notifications( $video );

		return $count;
	}

	/**
	 * Notify a member that their comment was approved.
	 *
	 * @param int $member_id Member ID.
	 * @return int|false
	 */
	public static function notify_comment_approved( $member_id ) {
		if ( self::member_has_recent_title( $member_id, __( 'Your comment has been approved', 'dr-organics-academy' ), 1 ) ) {
			return false;
		}

		return self::create(
			array(
				'member_id' => $member_id,
				'title'     => __( 'Your comment has been approved', 'dr-organics-academy' ),
				'message'   => __( 'Your comment has been approved and is now visible on the video page.', 'dr-organics-academy' ),
				'type'      => 'success',
			)
		);
	}

	/**
	 * Notify a member that their comment was rejected.
	 *
	 * @param int    $member_id   Member ID.
	 * @param string $video_title Video title.
	 * @return int|false
	 */
	public static function notify_comment_rejected( $member_id, $video_title = '' ) {
		$title = __( 'Your comment was not approved', 'dr-organics-academy' );

		if ( self::member_has_recent_title( $member_id, $title, 1 ) ) {
			return false;
		}

		$message = $video_title
			? sprintf(
				/* translators: %s: video title */
				__( 'Your comment on "%s" was not approved. Please review our community guidelines and try again.', 'dr-organics-academy' ),
				$video_title
			)
			: __( 'Your comment was not approved. Please review our community guidelines and try again.', 'dr-organics-academy' );

		return self::create(
			array(
				'member_id' => $member_id,
				'title'     => $title,
				'message'   => $message,
				'type'      => 'warning',
			)
		);
	}

	/**
	 * Notify a member when they like a video.
	 *
	 * @param int    $member_id   Member ID.
	 * @param string $video_title Video title.
	 * @return int|false
	 */
	public static function notify_video_liked( $member_id, $video_title ) {
		$title = __( 'Thanks for the like!', 'dr-organics-academy' );

		if ( self::member_has_recent_title( $member_id, $title, 1 ) ) {
			return false;
		}

		return self::create(
			array(
				'member_id' => $member_id,
				'title'     => $title,
				'message'   => sprintf(
					/* translators: %s: video title */
					__( 'You liked "%s". Keep exploring the Academy library for more grow guides.', 'dr-organics-academy' ),
					$video_title
				),
				'type'      => 'success',
			)
		);
	}

	/**
	 * Notify a member that their subscription expires in 3 days.
	 *
	 * @param int $member_id Member ID.
	 * @return int|false
	 */
	public static function notify_subscription_expiring( $member_id ) {
		$title = __( 'Your subscription expires in 3 days', 'dr-organics-academy' );

		if ( self::member_has_recent_title( $member_id, $title, 4 ) ) {
			return false;
		}

		return self::create(
			array(
				'member_id' => $member_id,
				'title'     => $title,
				'message'   => __( 'Your subscription expires in 3 days. Renew now to keep access to the Academy.', 'dr-organics-academy' ),
				'type'      => 'warning',
			)
		);
	}

	/**
	 * Notify a member that their subscription has expired.
	 *
	 * @param int $member_id Member ID.
	 * @return int|false
	 */
	public static function notify_subscription_expired( $member_id ) {
		$title = __( 'Your subscription has expired. Renew now.', 'dr-organics-academy' );

		if ( self::member_has_recent_title( $member_id, $title, 7 ) ) {
			return false;
		}

		return self::create(
			array(
				'member_id' => $member_id,
				'title'     => $title,
				'message'   => __( 'Your subscription has expired. Renew now to regain access to videos and member features.', 'dr-organics-academy' ),
				'type'      => 'warning',
			)
		);
	}

	/**
	 * Validate admin notification payload.
	 *
	 * @param array<string, mixed> $payload Payload.
	 * @return true|WP_Error
	 */
	public static function validate_payload( $payload ) {
		$title   = trim( (string) ( $payload['title'] ?? '' ) );
		$message = trim( (string) ( $payload['message'] ?? '' ) );
		$type    = sanitize_key( $payload['type'] ?? 'info' );

		if ( '' === $title ) {
			return new WP_Error( 'doa_notify_title', __( 'Notification title is required.', 'dr-organics-academy' ) );
		}

		if ( mb_strlen( $title ) > self::MAX_TITLE_LENGTH ) {
			return new WP_Error(
				'doa_notify_title_length',
				sprintf(
					/* translators: %d: max characters */
					__( 'Title must be %d characters or fewer.', 'dr-organics-academy' ),
					self::MAX_TITLE_LENGTH
				)
			);
		}

		if ( '' === $message ) {
			return new WP_Error( 'doa_notify_message', __( 'Notification message is required.', 'dr-organics-academy' ) );
		}

		if ( mb_strlen( $message ) > self::MAX_MESSAGE_LENGTH ) {
			return new WP_Error(
				'doa_notify_message_length',
				sprintf(
					/* translators: %d: max characters */
					__( 'Message must be %d characters or fewer.', 'dr-organics-academy' ),
					self::MAX_MESSAGE_LENGTH
				)
			);
		}

		if ( ! in_array( $type, self::get_types(), true ) ) {
			return new WP_Error( 'doa_notify_type', __( 'Invalid notification type.', 'dr-organics-academy' ) );
		}

		return true;
	}

	/**
	 * Sanitize notification title.
	 *
	 * @param string $title Title.
	 * @return string
	 */
	public static function sanitize_title( $title ) {
		return mb_substr( sanitize_text_field( $title ), 0, self::MAX_TITLE_LENGTH );
	}

	/**
	 * Sanitize notification message.
	 *
	 * @param string $message Message.
	 * @return string
	 */
	public static function sanitize_message( $message ) {
		return mb_substr( sanitize_textarea_field( $message ), 0, self::MAX_MESSAGE_LENGTH );
	}

	/**
	 * Format a notification row for the API.
	 *
	 * @param object $notification Notification row.
	 * @return array<string, mixed>
	 */
	public static function format_for_api( $notification ) {
		$type  = sanitize_key( $notification->type ?? 'info' );
		$icons = self::get_type_presentation( $type );

		return array(
			'id'         => (int) $notification->id,
			'title'      => $notification->title,
			'message'    => $notification->message,
			'type'       => $type,
			'is_read'    => (int) ( $notification->is_read ?? 0 ) === 1,
			'created_at' => $notification->created_at,
			'time_ago'   => doa_human_time_diff( $notification->created_at ),
			'icon'       => $icons['icon'],
			'icon_class' => $icons['icon_class'],
		);
	}

	/**
	 * Map notification type to icon presentation.
	 *
	 * @param string $type Notification type.
	 * @return array{icon: string, icon_class: string}
	 */
	public static function get_type_presentation( $type ) {
		$map = array(
			'info'         => array(
				'icon'       => 'fas fa-info-circle',
				'icon_class' => 'dro-notif-grey',
			),
			'warning'      => array(
				'icon'       => 'fas fa-exclamation-circle',
				'icon_class' => 'dro-notif-orange',
			),
			'success'      => array(
				'icon'       => 'fas fa-check-circle',
				'icon_class' => 'dro-notif-green',
			),
			'announcement' => array(
				'icon'       => 'fas fa-bullhorn',
				'icon_class' => 'dro-notif-green',
			),
		);

		return $map[ $type ] ?? $map['info'];
	}
}
