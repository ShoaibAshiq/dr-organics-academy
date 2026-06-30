<?php
/**
 * Default transactional email template definitions.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Email_Types
 */
class DOA_Email_Types {

	/**
	 * Template registry metadata.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_registry() {
		return array(
			'welcome'                => array(
				'label'        => __( 'Welcome Email', 'dr-organics-academy' ),
				'description'  => __( 'Sent when a new member registers.', 'dr-organics-academy' ),
				'is_marketing' => false,
			),
			'payment_confirmed'      => array(
				'label'        => __( 'Payment Confirmation', 'dr-organics-academy' ),
				'description'  => __( 'Sent after a successful payment.', 'dr-organics-academy' ),
				'is_marketing' => false,
			),
			'payment_failed'         => array(
				'label'        => __( 'Payment Failed', 'dr-organics-academy' ),
				'description'  => __( 'Sent when a renewal payment fails.', 'dr-organics-academy' ),
				'is_marketing' => false,
			),
			'subscription_cancelled' => array(
				'label'        => __( 'Subscription Cancelled', 'dr-organics-academy' ),
				'description'  => __( 'Sent when a subscription is cancelled.', 'dr-organics-academy' ),
				'is_marketing' => false,
			),
			'subscription_expiring'  => array(
				'label'        => __( 'Subscription Expiring Soon', 'dr-organics-academy' ),
				'description'  => __( 'Sent 3 days before a subscription expires.', 'dr-organics-academy' ),
				'is_marketing' => false,
			),
			'subscription_expired'   => array(
				'label'        => __( 'Subscription Expired', 'dr-organics-academy' ),
				'description'  => __( 'Sent when a subscription has expired.', 'dr-organics-academy' ),
				'is_marketing' => false,
			),
			'password_reset'         => array(
				'label'        => __( 'Password Reset', 'dr-organics-academy' ),
				'description'  => __( 'Sent when a member requests a password reset.', 'dr-organics-academy' ),
				'is_marketing' => false,
			),
			'comment_approved'       => array(
				'label'        => __( 'Comment Approved', 'dr-organics-academy' ),
				'description'  => __( 'Sent when a member comment is approved.', 'dr-organics-academy' ),
				'is_marketing' => false,
			),
			'new_video'              => array(
				'label'        => __( 'New Video Notification', 'dr-organics-academy' ),
				'description'  => __( 'Sent to active members when a new video is published.', 'dr-organics-academy' ),
				'is_marketing' => true,
			),
			'member_announcement'    => array(
				'label'        => __( 'Member Announcement', 'dr-organics-academy' ),
				'description'  => __( 'Sent when an admin broadcasts a notification to members.', 'dr-organics-academy' ),
				'is_marketing' => false,
			),
			'admin_new_member'       => array(
				'label'        => __( 'Admin New Member Alert', 'dr-organics-academy' ),
				'description'  => __( 'Sent to the admin when a new member joins.', 'dr-organics-academy' ),
				'is_marketing' => false,
				'admin_only'   => true,
			),
			'admin_payment_success'  => array(
				'label'        => __( 'Admin Payment Success Alert', 'dr-organics-academy' ),
				'description'  => __( 'Sent to the admin when a member payment succeeds.', 'dr-organics-academy' ),
				'is_marketing' => false,
				'admin_only'   => true,
			),
			'admin_payment_failed'   => array(
				'label'        => __( 'Admin Payment Failed Alert', 'dr-organics-academy' ),
				'description'  => __( 'Sent to the admin when a member payment fails.', 'dr-organics-academy' ),
				'is_marketing' => false,
				'admin_only'   => true,
			),
		);
	}

	/**
	 * Default subject and body for each template.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_default_templates() {
		return array(
			'welcome'                => array(
				'enabled' => 1,
				'subject' => 'Welcome to Dr Organics Academy!',
				'body'    => "Hello {member_name},\n\nWelcome to {site_name}! Your membership is now active.\n\nLog in here:\n{login_link}\n\nWith your membership you get:\n- Full access to the video library\n- Member-only growing guides\n- Community comments and support\n\nWe are glad to have you with us.\n\n— {site_name}",
			),
			'payment_confirmed'      => array(
				'enabled' => 1,
				'subject' => 'Payment Confirmed - Dr Organics Academy',
				'body'    => "Hello {member_name},\n\nThank you — your payment has been confirmed.\n\nPlan: {plan_name}\nAmount paid: {amount}\nNext billing date: {next_billing_date}\n\nAccess your account:\n{access_link}\n\n— {site_name}",
			),
			'payment_failed'         => array(
				'enabled' => 1,
				'subject' => 'Payment Failed - Action Required',
				'body'    => "Hello {member_name},\n\nWe were unable to process your subscription payment of {amount}.\n\nReason: {reason}\n\nPlease update your payment method within {grace_period} to avoid losing access:\n{update_payment_link}\n\n— {site_name}",
			),
			'subscription_cancelled' => array(
				'enabled' => 1,
				'subject' => 'Subscription Cancelled',
				'body'    => "Hello {member_name},\n\nYour {site_name} subscription has been cancelled.\n\nYou will retain access until: {end_date}\n\nYou can rejoin at any time:\n{rejoin_link}\n\n— {site_name}",
			),
			'subscription_expiring'  => array(
				'enabled' => 1,
				'subject' => 'Your Subscription Expires in 3 Days',
				'body'    => "Hello {member_name},\n\nYour {site_name} subscription will expire on {expiry_date}.\n\nRenew now to keep uninterrupted access:\n{renew_link}\n\n— {site_name}",
			),
			'subscription_expired'   => array(
				'enabled' => 1,
				'subject' => 'Your Subscription Has Expired',
				'body'    => "Hello {member_name},\n\nYour {site_name} subscription has expired and your access has been paused.\n\nRejoin here:\n{rejoin_link}\n\n— {site_name}",
			),
			'password_reset'         => array(
				'enabled' => 1,
				'subject' => 'Reset Your Password',
				'body'    => "Hello {member_name},\n\nYou requested a password reset for your {site_name} account.\n\nReset your password using this link (expires in 1 hour):\n{reset_link}\n\nIf you did not request this, you can ignore this email.\n\n— {site_name}",
			),
			'comment_approved'       => array(
				'enabled' => 1,
				'subject' => 'Your Comment Has Been Approved',
				'body'    => "Hello {member_name},\n\nYour comment on \"{video_title}\" has been approved and is now visible.\n\nView the video:\n{view_comment_link}\n\n— {site_name}",
			),
			'new_video'              => array(
				'enabled' => 1,
				'subject' => 'New Video Available!',
				'body'    => "Hello {member_name},\n\nA new video is now available on {site_name}.\n\n{video_title}\n{video_description}\n\nWatch now:\n{watch_link}\n\n— {site_name}",
			),
			'member_announcement'    => array(
				'enabled' => 1,
				'subject' => '{announcement_title}',
				'body'    => "Hello {member_name},\n\n{announcement_message}\n\nView your notifications:\n{notifications_link}\n\n— {site_name}",
			),
			'admin_new_member'       => array(
				'enabled' => 1,
				'subject' => 'New Member Joined',
				'body'    => "A new member has joined {site_name}.\n\nName: {member_name}\nEmail: {member_email}\nJoined: {joined_date}\n\nView members:\n{admin_members_link}",
			),
			'admin_payment_success'  => array(
				'enabled' => 1,
				'subject' => 'Payment Received - {member_name}',
				'body'    => "A successful payment was received on {site_name}.\n\nMember: {member_name}\nEmail: {member_email}\nPlan: {plan_name}\nAmount: {amount}\n\nView subscriptions in the admin area.",
			),
			'admin_payment_failed'   => array(
				'enabled' => 1,
				'subject' => 'Payment Failed - {member_name}',
				'body'    => "A payment failed on {site_name}.\n\nMember: {member_name}\nEmail: {member_email}\nPlan: {plan_name}\nAmount: {amount}\nReason: {reason}\n\nReview the member in the admin area.",
			),
		);
	}

	/**
	 * Available merge tag help text.
	 *
	 * @return string
	 */
	public static function get_placeholder_help() {
		return implode(
			', ',
			array(
				'{member_name}',
				'{member_email}',
				'{site_name}',
				'{login_link}',
				'{access_link}',
				'{plan_name}',
				'{amount}',
				'{next_billing_date}',
				'{reason}',
				'{update_payment_link}',
				'{grace_period}',
				'{end_date}',
				'{expiry_date}',
				'{renew_link}',
				'{rejoin_link}',
				'{reset_link}',
				'{video_title}',
				'{video_description}',
				'{video_thumbnail}',
				'{watch_link}',
				'{view_comment_link}',
				'{joined_date}',
				'{admin_members_link}',
				'{unsubscribe_link}',
			)
		);
	}
}
