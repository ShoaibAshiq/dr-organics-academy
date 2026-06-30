<?php
/**
 * Member dashboard data assembly.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Dashboard
 */
class DOA_Dashboard {

	/**
	 * Build dashboard payload for the logged-in member.
	 *
	 * @param object $member Member row.
	 * @return array<string, mixed>
	 */
	public static function get_data( $member ) {
		$subscription = DOA_Subscriptions::get_latest_for_member( (int) $member->id );
		$subscription_data = self::format_subscription( $subscription );
		$recent_videos     = array();

		foreach ( DOA_Videos::get_recent( 6 ) as $video ) {
			$recent_videos[] = DOA_Videos::format_for_api( $video );
		}

		$notifications = array();
		foreach ( DOA_Notifications::get_unread_for_member( (int) $member->id, 3 ) as $notification ) {
			$notifications[] = DOA_Notifications::format_for_api( $notification );
		}

		$first_name = self::get_first_name( $member->full_name );

		return array(
			'member'        => self::format_member( $member ),
			'subscription'  => $subscription_data,
			'stats'         => array(
				'videos_watched'       => (int) $member->videos_watched,
				'comments_count'       => DOA_Members::count_comments( (int) $member->id ),
				'member_since'         => doa_format_date( $member->created_at ),
				'member_since_label'   => sprintf(
					/* translators: %s: formatted date */
					__( 'Member since %s', 'dr-organics-academy' ),
					doa_format_date( $member->created_at )
				),
				'subscription_status'  => $subscription_data['status_label'],
				'subscription_badge'   => $subscription_data['badge_class'],
				'total_videos'         => DOA_Videos::count_published(),
			),
			'recent_videos' => $recent_videos,
			'notifications' => $notifications,
			'unread_count'  => DOA_Notifications::count_unread( (int) $member->id ),
			'welcome'       => sprintf(
				/* translators: %s: member first name */
				__( 'Welcome back, %s — here is your Academy at a glance.', 'dr-organics-academy' ),
				$first_name
			),
			'urls'          => array(
				'video_library'        => doa_page_url( 'video_library' ),
				'notifications'        => doa_page_url( 'notifications' ),
				'subscription'         => doa_page_url( 'subscription' ),
				'subscription_manage'  => doa_page_url( 'subscription_manage' ),
				'profile'              => doa_page_url( 'profile' ),
			),
		);
	}

	/**
	 * Format member profile basics.
	 *
	 * @param object $member Member row.
	 * @return array<string, mixed>
	 */
	public static function format_member( $member ) {
		return array(
			'id'         => (int) $member->id,
			'full_name'  => $member->full_name,
			'email'      => $member->email,
			'phone'      => $member->phone,
			'avatar'     => $member->avatar,
			'status'     => $member->status,
			'initials'   => doa_get_initials( $member->full_name ),
			'created_at' => $member->created_at,
		);
	}

	/**
	 * Format subscription details for the dashboard.
	 *
	 * @param object|null $subscription Subscription row.
	 * @return array<string, mixed>
	 */
	public static function format_subscription( $subscription ) {
		$currency_symbol = doa_get_currency_symbol( doa_get_setting( 'subscriptions', 'currency', 'GBP' ) );
		$is_active       = false;
		$days_remaining  = 0;

		if ( $subscription ) {
			$is_active      = (bool) DOA_Subscriptions::get_active_for_member( (int) $subscription->member_id );
			$days_remaining = max( 0, (int) floor( ( strtotime( $subscription->end_date ) - time() ) / DAY_IN_SECONDS ) );
		}

		$status_label = __( 'No Subscription', 'dr-organics-academy' );
		$badge_class  = 'dro-status-suspended';
		$billing_html = __( 'No active subscription', 'dr-organics-academy' );

		if ( $subscription ) {
			if ( $is_active ) {
				$status_label = __( 'Active', 'dr-organics-academy' );
				$badge_class  = 'dro-active-badge';
				$billing_html = sprintf(
					/* translators: 1: days remaining number, 2: formatted end date */
					__( '%1$d days remaining — renews on %2$s', 'dr-organics-academy' ),
					$days_remaining,
					doa_format_date( $subscription->end_date )
				);
			} else {
				$status_label = __( 'Expired', 'dr-organics-academy' );
				$badge_class  = 'dro-status-badge dro-status-suspended';
				$billing_html = sprintf(
					/* translators: %s: formatted end date */
					__( 'Expired on %s', 'dr-organics-academy' ),
					doa_format_date( $subscription->end_date )
				);
			}
		}

		return array(
			'plan_name'       => $subscription ? $subscription->plan_name : __( 'Academy Monthly', 'dr-organics-academy' ),
			'price'           => $subscription ? $subscription->price : doa_get_setting( 'subscriptions', 'monthly_price', '5' ),
			'currency'        => $subscription ? $subscription->currency : doa_get_setting( 'subscriptions', 'currency', 'GBP' ),
			'currency_symbol' => $currency_symbol,
			'status'          => $subscription ? $subscription->status : 'none',
			'status_label'    => $status_label,
			'badge_class'     => $badge_class,
			'is_active'       => $is_active,
			'is_expired'      => (bool) $subscription && ! $is_active,
			'start_date'      => $subscription ? doa_format_date( $subscription->start_date ) : '',
			'end_date'        => $subscription ? doa_format_date( $subscription->end_date ) : '',
			'days_remaining'  => $days_remaining,
			'billing_text'    => $billing_html,
			'show_renew'      => (bool) $subscription && ! $is_active,
		);
	}

	/**
	 * Extract a friendly first name.
	 *
	 * @param string $full_name Full name.
	 * @return string
	 */
	private static function get_first_name( $full_name ) {
		$parts = preg_split( '/\s+/', trim( $full_name ) );

		if ( empty( $parts[0] ) ) {
			return __( 'Member', 'dr-organics-academy' );
		}

		return $parts[0];
	}
}
