<?php
/**
 * Complete email delivery system.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Email
 */
class DOA_Email {

	/**
	 * Plain-text alternative body for the current send.
	 *
	 * @var string
	 */
	private static $alt_body = '';

	/**
	 * Whether the current wp_mail call should be sent as HTML.
	 *
	 * @var bool
	 */
	private static $sending_html = false;

	/**
	 * Last wp_mail failure message for debugging.
	 *
	 * @var string
	 */
	private static $last_mail_error = '';

	/**
	 * Register mail hooks.
	 */
	public static function init() {
		DOA_Email_Cron::register_intervals();
		DOA_Email_Cron::init();
		DOA_Email_Unsubscribe::init();

		add_filter( 'wp_mail_from', array( __CLASS__, 'filter_from_email' ) );
		add_filter( 'wp_mail_from_name', array( __CLASS__, 'filter_from_name' ) );
		add_action( 'phpmailer_init', array( __CLASS__, 'configure_phpmailer' ), 10 );

		add_action( 'doa_payment_success', array( __CLASS__, 'handle_payment_success' ), 10, 2 );
		add_action( 'doa_payment_failed', array( __CLASS__, 'handle_payment_failed' ), 10, 3 );
	}

	/**
	 * Send using a named template immediately or via queue.
	 *
	 * @param string               $template_key Template key.
	 * @param string               $to           Recipient email.
	 * @param array<string, mixed> $replacements Merge tags.
	 * @param int                  $member_id    Member ID.
	 * @param bool                 $queue        Queue instead of immediate send.
	 * @return bool
	 */
	public static function send_template( $template_key, $to, $replacements = array(), $member_id = 0, $queue = false ) {
		if ( $queue ) {
			return (bool) DOA_Email_Queue::enqueue( $to, $template_key, $replacements, $member_id );
		}

		$result = self::deliver_template( $template_key, $to, $replacements, $member_id, true );

		return $result['success'];
	}

	/**
	 * Deliver a template email and optionally log it.
	 *
	 * @param string               $template_key Template key.
	 * @param string               $to           Recipient email.
	 * @param array<string, mixed> $replacements Merge tags.
	 * @param int                  $member_id    Member ID.
	 * @param bool                 $should_log   Whether to write a log row.
	 * @return array{success: bool, error: string}
	 */
	public static function deliver_template( $template_key, $to, $replacements = array(), $member_id = 0, $should_log = true ) {
		$to = sanitize_email( $to );

		if ( ! is_email( $to ) ) {
			return array(
				'success' => false,
				'error'   => __( 'Invalid recipient email.', 'dr-organics-academy' ),
			);
		}

		$registry = DOA_Email_Types::get_registry();
		$meta     = $registry[ $template_key ] ?? array();

		if ( $member_id > 0 && ! empty( $meta['is_marketing'] ) && DOA_Email_Unsubscribe::is_unsubscribed( $member_id ) ) {
			return array(
				'success' => false,
				'error'   => __( 'Member unsubscribed from marketing emails.', 'dr-organics-academy' ),
			);
		}

		if ( $member_id > 0 && empty( $replacements['{unsubscribe_link}'] ) && empty( $meta['admin_only'] ) ) {
			$replacements['{unsubscribe_link}'] = DOA_Email_Unsubscribe::get_link( $member_id );
			$replacements['unsubscribe_link']   = $replacements['{unsubscribe_link}'];
		}

		$rendered = DOA_Email_Template::render( $template_key, $replacements );

		if ( ! $rendered ) {
			return array(
				'success' => false,
				'error'   => __( 'Email template is disabled or missing.', 'dr-organics-academy' ),
			);
		}

		$sent = self::send_html( $to, $rendered['subject'], $rendered['html'], $rendered['plain'] );

		if ( $should_log ) {
			DOA_Email_Logger::log(
				array(
					'to_email'      => $to,
					'subject'       => $rendered['subject'],
					'template_key'  => $template_key,
					'status'        => $sent ? 'sent' : 'failed',
					'error_message' => $sent ? '' : ( self::get_last_mail_error() ? self::get_last_mail_error() : __( 'wp_mail returned false.', 'dr-organics-academy' ) ),
					'member_id'     => $member_id,
				)
			);
		}

		return array(
			'success' => $sent,
			'error'   => $sent ? '' : __( 'Email could not be sent.', 'dr-organics-academy' ),
		);
	}

	/**
	 * Send HTML email with plain-text fallback.
	 *
	 * @param string $to      Recipient.
	 * @param string $subject Subject.
	 * @param string $html    HTML body.
	 * @param string $plain   Plain body.
	 * @return bool
	 */
	public static function send_html( $to, $subject, $html, $plain = '' ) {
		self::$alt_body        = $plain;
		self::$sending_html    = true;
		self::$last_mail_error = '';

		add_filter( 'wp_mail_content_type', array( __CLASS__, 'filter_content_type_html' ) );
		add_action( 'phpmailer_init', array( __CLASS__, 'prepare_html_mail' ), 5 );
		add_action( 'wp_mail_failed', array( __CLASS__, 'capture_mail_error' ) );

		$headers = array( 'Content-Type: text/html; charset=UTF-8' );
		$result  = wp_mail( $to, $subject, $html, $headers );

		remove_filter( 'wp_mail_content_type', array( __CLASS__, 'filter_content_type_html' ) );
		remove_action( 'phpmailer_init', array( __CLASS__, 'prepare_html_mail' ), 5 );
		remove_action( 'wp_mail_failed', array( __CLASS__, 'capture_mail_error' ) );

		self::$alt_body     = '';
		self::$sending_html = false;

		return (bool) $result;
	}

	/**
	 * Force HTML content type for branded template emails.
	 *
	 * @return string
	 */
	public static function filter_content_type_html() {
		return 'text/html';
	}

	/**
	 * Ensure PHPMailer sends HTML correctly (not raw source code in inbox).
	 *
	 * @param PHPMailer $phpmailer PHPMailer instance.
	 */
	public static function prepare_html_mail( $phpmailer ) {
		if ( ! self::$sending_html ) {
			return;
		}

		$phpmailer->isHTML( true );
		$phpmailer->CharSet     = 'UTF-8';
		$phpmailer->ContentType = 'text/html';

		if ( '' !== self::$alt_body ) {
			$phpmailer->AltBody = self::$alt_body;
		}
	}

	/**
	 * Store the most recent wp_mail error.
	 *
	 * @param WP_Error $error Mail error.
	 */
	public static function capture_mail_error( $error ) {
		if ( $error instanceof WP_Error ) {
			self::$last_mail_error = $error->get_error_message();
		}
	}

	/**
	 * Get the last mail delivery error message.
	 *
	 * @return string
	 */
	public static function get_last_mail_error() {
		return self::$last_mail_error;
	}

	/**
	 * Legacy plain send wrapper.
	 *
	 * @param string $to      Recipient email.
	 * @param string $subject Email subject.
	 * @param string $message Email body.
	 * @return bool
	 */
	public static function send( $to, $subject, $message ) {
		$html = DOA_Email_Template::wrap_html( $message );

		return self::send_html( $to, $subject, $html, $message );
	}

	/**
	 * Build common member merge tags.
	 *
	 * @param object $member Member row.
	 * @return array<string, string>
	 */
	public static function build_member_tags( $member ) {
		$member_id = (int) $member->id;
		$name      = $member->full_name ? $member->full_name : $member->email;

		return array(
			'{member_name}'        => $name,
			'member_name'          => $name,
			'{member_email}'       => $member->email,
			'member_email'         => $member->email,
			'{login_link}'         => doa_page_url( 'login' ),
			'login_link'           => doa_page_url( 'login' ),
			'{access_link}'        => doa_page_url( 'dashboard' ),
			'access_link'          => doa_page_url( 'dashboard' ),
			'{joined_date}'        => doa_format_date( $member->created_at ),
			'joined_date'          => doa_format_date( $member->created_at ),
			'{unsubscribe_link}'   => DOA_Email_Unsubscribe::get_link( $member_id ),
			'unsubscribe_link'     => DOA_Email_Unsubscribe::get_link( $member_id ),
			'{admin_members_link}' => doa_page_url( 'admin_members' ),
			'admin_members_link'   => doa_page_url( 'admin_members' ),
			'{rejoin_link}'        => doa_page_url( 'dashboard' ),
			'rejoin_link'          => doa_page_url( 'dashboard' ),
			'{renew_link}'         => doa_page_url( 'dashboard' ),
			'renew_link'           => doa_page_url( 'dashboard' ),
			'{update_payment_link}' => doa_page_url( 'dashboard' ),
			'update_payment_link'  => doa_page_url( 'dashboard' ),
		);
	}

	/**
	 * Welcome email on registration.
	 *
	 * @param object $member Member row.
	 * @return bool
	 */
	public static function send_welcome( $member ) {
		return self::send_template(
			'welcome',
			$member->email,
			self::build_member_tags( $member ),
			(int) $member->id
		);
	}

	/**
	 * Admin alert for new member.
	 *
	 * @param object $member Member row.
	 * @return bool
	 */
	public static function send_admin_new_member( $member ) {
		$admin_email = self::get_admin_recipient();

		return self::send_template(
			'admin_new_member',
			$admin_email,
			self::build_member_tags( $member ),
			0
		);
	}

	/**
	 * Admin alert for successful payment.
	 *
	 * @param object $member       Member row.
	 * @param object $subscription Subscription row.
	 * @return bool
	 */
	public static function send_admin_payment_success( $member, $subscription ) {
		$currency = $subscription->currency ?? doa_get_setting( 'subscriptions', 'currency', 'GBP' );
		$symbol   = doa_get_currency_symbol( $currency );
		$tags     = array_merge(
			self::build_member_tags( $member ),
			array(
				'{plan_name}' => $subscription->plan_name,
				'plan_name'   => $subscription->plan_name,
				'{amount}'    => $symbol . number_format_i18n( (float) $subscription->price, 2 ),
				'amount'      => $symbol . number_format_i18n( (float) $subscription->price, 2 ),
			)
		);

		return self::send_template(
			'admin_payment_success',
			self::get_admin_recipient(),
			$tags,
			0
		);
	}

	/**
	 * Admin alert for failed payment.
	 *
	 * @param object $member       Member row.
	 * @param object $subscription Subscription row.
	 * @param string $reason       Failure reason.
	 * @return bool
	 */
	public static function send_admin_payment_failed( $member, $subscription, $reason = '' ) {
		$currency = $subscription->currency ?? doa_get_setting( 'subscriptions', 'currency', 'GBP' );
		$symbol   = doa_get_currency_symbol( $currency );
		$tags     = array_merge(
			self::build_member_tags( $member ),
			array(
				'{plan_name}' => $subscription->plan_name,
				'plan_name'   => $subscription->plan_name,
				'{amount}'    => $symbol . number_format_i18n( (float) $subscription->price, 2 ),
				'amount'      => $symbol . number_format_i18n( (float) $subscription->price, 2 ),
				'{reason}'    => $reason ? $reason : __( 'Payment could not be processed.', 'dr-organics-academy' ),
				'reason'      => $reason ? $reason : __( 'Payment could not be processed.', 'dr-organics-academy' ),
			)
		);

		return self::send_template(
			'admin_payment_failed',
			self::get_admin_recipient(),
			$tags,
			0
		);
	}

	/**
	 * Payment confirmation email.
	 *
	 * @param object $member       Member row.
	 * @param object $subscription Subscription row.
	 * @return bool
	 */
	public static function send_payment_confirmation( $member, $subscription ) {
		$currency = $subscription->currency ?? doa_get_setting( 'subscriptions', 'currency', 'GBP' );
		$symbol   = doa_get_currency_symbol( $currency );
		$tags     = array_merge(
			self::build_member_tags( $member ),
			array(
				'{plan_name}'         => $subscription->plan_name,
				'plan_name'           => $subscription->plan_name,
				'{amount}'            => $symbol . number_format_i18n( (float) $subscription->price, 2 ),
				'amount'              => $symbol . number_format_i18n( (float) $subscription->price, 2 ),
				'{next_billing_date}' => doa_format_date( $subscription->end_date ),
				'next_billing_date'   => doa_format_date( $subscription->end_date ),
			)
		);

		return self::send_template( 'payment_confirmed', $member->email, $tags, (int) $member->id );
	}

	/**
	 * Payment failed email.
	 *
	 * @param object $member       Member row.
	 * @param object $subscription Subscription row.
	 * @param string $reason       Failure reason.
	 * @return bool
	 */
	public static function send_payment_failed( $member, $subscription, $reason = '' ) {
		$currency = $subscription->currency ?? doa_get_setting( 'subscriptions', 'currency', 'GBP' );
		$symbol   = doa_get_currency_symbol( $currency );
		$tags     = array_merge(
			self::build_member_tags( $member ),
			array(
				'{amount}'       => $symbol . number_format_i18n( (float) $subscription->price, 2 ),
				'amount'         => $symbol . number_format_i18n( (float) $subscription->price, 2 ),
				'{reason}'       => $reason ? $reason : __( 'Payment could not be processed.', 'dr-organics-academy' ),
				'reason'         => $reason ? $reason : __( 'Payment could not be processed.', 'dr-organics-academy' ),
				'{grace_period}' => __( '3 days', 'dr-organics-academy' ),
				'grace_period'   => __( '3 days', 'dr-organics-academy' ),
			)
		);

		return self::send_template( 'payment_failed', $member->email, $tags, (int) $member->id );
	}

	/**
	 * Subscription cancelled email.
	 *
	 * @param object $member       Member row.
	 * @param object $subscription Subscription row.
	 * @return bool
	 */
	public static function send_subscription_cancelled( $member, $subscription ) {
		$tags = array_merge(
			self::build_member_tags( $member ),
			array(
				'{end_date}' => doa_format_date( $subscription->end_date ),
				'end_date'   => doa_format_date( $subscription->end_date ),
			)
		);

		return self::send_template( 'subscription_cancelled', $member->email, $tags, (int) $member->id );
	}

	/**
	 * Subscription expiring soon email.
	 *
	 * @param object $member       Member row.
	 * @param object $subscription Subscription row.
	 * @return bool
	 */
	public static function send_subscription_expiring( $member, $subscription ) {
		$tags = array_merge(
			self::build_member_tags( $member ),
			array(
				'{expiry_date}' => doa_format_date( $subscription->end_date ),
				'expiry_date'   => doa_format_date( $subscription->end_date ),
			)
		);

		return self::send_template( 'subscription_expiring', $member->email, $tags, (int) $member->id );
	}

	/**
	 * Subscription expired email.
	 *
	 * @param object $member Member row.
	 * @return bool
	 */
	public static function send_subscription_expired( $member ) {
		return self::send_template(
			'subscription_expired',
			$member->email,
			self::build_member_tags( $member ),
			(int) $member->id
		);
	}

	/**
	 * Password reset email.
	 *
	 * @param string $email     Recipient email.
	 * @param string $full_name Member name.
	 * @param string $reset_url Reset URL.
	 * @param int    $member_id Member ID.
	 * @return bool
	 */
	public static function send_password_reset( $email, $full_name, $reset_url, $member_id = 0 ) {
		$tags = array(
			'{member_name}' => $full_name ? $full_name : $email,
			'member_name'   => $full_name ? $full_name : $email,
			'{reset_link}'  => $reset_url,
			'reset_link'    => $reset_url,
		);

		if ( $member_id > 0 ) {
			$member_row = DOA_Members::get_by_id( $member_id );
			if ( $member_row ) {
				$tags = array_merge( $tags, self::build_member_tags( $member_row ) );
			}
		}

		return self::send_template( 'password_reset', $email, $tags, $member_id );
	}

	/**
	 * Notify admin that a new comment needs moderation.
	 *
	 * @param object $comment Comment row.
	 * @param object $member  Member row.
	 * @param object $video   Video row.
	 * @return bool
	 */
	public static function notify_admin_new_comment( $comment, $member, $video ) {
		$site_name = doa_get_setting( 'general', 'site_name', get_bloginfo( 'name' ) );
		$subject   = sprintf(
			/* translators: %s: site name */
			__( '[%s] New comment awaiting moderation', 'dr-organics-academy' ),
			$site_name
		);

		$message = sprintf(
			/* translators: 1: member name, 2: video title, 3: comment text, 4: moderation URL */
			__(
				"A new comment has been submitted and is pending review.\n\nMember: %1\$s\nVideo: %2\$s\n\nComment:\n%3\$s\n\nModerate comments:\n%4\$s",
				'dr-organics-academy'
			),
			$member->full_name ?? $member->email,
			$video->title ?? '',
			wp_strip_all_tags( $comment->comment ?? '' ),
			doa_page_url( 'admin_comments' )
		);

		return self::send( self::get_admin_recipient(), $subject, $message );
	}

	/**
	 * Notify member that their comment was approved.
	 *
	 * @param object $comment Comment row.
	 * @param object $member  Member row.
	 * @param object $video   Video row.
	 * @return bool
	 */
	public static function notify_member_comment_approved( $comment, $member, $video ) {
		$video_url = add_query_arg( 'video_id', (int) $video->id, doa_page_url( 'single_video' ) );
		$tags      = array_merge(
			self::build_member_tags( $member ),
			array(
				'{video_title}'       => $video->title ?? '',
				'video_title'         => $video->title ?? '',
				'{view_comment_link}' => $video_url,
				'view_comment_link'   => $video_url,
			)
		);

		return self::send_template( 'comment_approved', $member->email, $tags, (int) $member->id );
	}

	/**
	 * Queue announcement emails for admin broadcasts.
	 *
	 * @param int[]                $member_ids Member IDs.
	 * @param array<string, mixed> $payload    Notification payload.
	 * @return int
	 */
	public static function queue_member_announcements( $member_ids, $payload ) {
		$notifications_url = doa_page_url( 'notifications' );
		$base_payload      = array(
			'{announcement_title}'   => sanitize_text_field( $payload['title'] ?? '' ),
			'announcement_title'     => sanitize_text_field( $payload['title'] ?? '' ),
			'{announcement_message}' => sanitize_textarea_field( $payload['message'] ?? '' ),
			'announcement_message'   => sanitize_textarea_field( $payload['message'] ?? '' ),
			'{notifications_link}'   => $notifications_url,
			'notifications_link'     => $notifications_url,
		);

		return DOA_Email_Queue::enqueue_members( 'member_announcement', $member_ids, $base_payload );
	}

	/**
	 * Queue new video notifications for active members.
	 *
	 * @param object $video Video row.
	 * @return int
	 */
	public static function queue_new_video_notifications( $video ) {
		$watch_url = add_query_arg( 'video_id', (int) $video->id, doa_page_url( 'single_video' ) );
		$thumb     = '';

		if ( ! empty( $video->thumbnail ) ) {
			$thumb = $video->thumbnail;
		}

		$payload = array(
			'{video_title}'       => $video->title ?? '',
			'video_title'         => $video->title ?? '',
			'{video_description}' => wp_strip_all_tags( $video->description ?? '' ),
			'video_description'   => wp_strip_all_tags( $video->description ?? '' ),
			'{video_thumbnail}'   => $thumb,
			'video_thumbnail'     => $thumb,
			'{watch_link}'        => $watch_url,
			'watch_link'          => $watch_url,
		);

		return DOA_Email_Queue::enqueue_members(
			'new_video',
			DOA_Subscriptions::get_active_member_ids(),
			$payload
		);
	}

	/**
	 * Send a test email to the admin.
	 *
	 * @param string $to Optional recipient override.
	 * @return bool
	 */
	public static function send_test_email( $to = '' ) {
		$to = $to ? sanitize_email( $to ) : self::get_admin_recipient();

		$subject = __( 'DOA SMTP Test Email', 'dr-organics-academy' );
		$plain   = __( "This is a test email from Dr Organics Academy.\n\nIf you received this message, your SMTP settings are working correctly.", 'dr-organics-academy' );
		$html    = DOA_Email_Template::wrap_html( $plain );
		$sent    = self::send_html( $to, $subject, $html, $plain );

		DOA_Email_Logger::log(
			array(
				'to_email'     => $to,
				'subject'      => $subject,
				'template_key' => 'test',
				'status'       => $sent ? 'sent' : 'failed',
				'member_id'    => 0,
			)
		);

		return $sent;
	}

	/**
	 * Handle payment success action hook.
	 *
	 * @param int $member_id       Member ID.
	 * @param int $subscription_id Subscription ID.
	 */
	public static function handle_payment_success( $member_id, $subscription_id ) {
		$member       = DOA_Members::get_by_id( $member_id );
		$subscription = DOA_Subscriptions::get_by_id( $subscription_id );

		if ( $member && $subscription ) {
			self::send_payment_confirmation( $member, $subscription );
			self::send_admin_payment_success( $member, $subscription );
		}
	}

	/**
	 * Handle payment failed action hook.
	 *
	 * @param int    $member_id       Member ID.
	 * @param int    $subscription_id Subscription ID.
	 * @param string $reason          Failure reason.
	 */
	public static function handle_payment_failed( $member_id, $subscription_id, $reason = '' ) {
		$member       = DOA_Members::get_by_id( $member_id );
		$subscription = DOA_Subscriptions::get_by_id( $subscription_id );

		if ( $member && $subscription ) {
			self::send_payment_failed( $member, $subscription, $reason );
			self::send_admin_payment_failed( $member, $subscription, $reason );
		}
	}

	/**
	 * Get admin notification recipient.
	 *
	 * @return string
	 */
	public static function get_admin_recipient() {
		$admin_email = doa_get_setting( 'email', 'admin_email', '' );

		if ( ! is_email( $admin_email ) ) {
			$admin_email = doa_get_setting( 'email', 'sender_email', get_bloginfo( 'admin_email' ) );
		}

		if ( ! is_email( $admin_email ) ) {
			$admin_email = get_bloginfo( 'admin_email' );
		}

		return $admin_email;
	}

	/**
	 * Configure PHPMailer when SMTP is enabled in plugin settings.
	 *
	 * @param PHPMailer $phpmailer PHPMailer instance.
	 */
	public static function configure_phpmailer( $phpmailer ) {
		if ( self::$sending_html ) {
			$phpmailer->isHTML( true );
			$phpmailer->CharSet = 'UTF-8';
		}

		if ( ! self::is_smtp_enabled() ) {
			return;
		}

		$host       = sanitize_text_field( doa_get_setting( 'email', 'smtp_host', '' ) );
		$port       = absint( doa_get_setting( 'email', 'smtp_port', 587 ) );
		$username   = sanitize_text_field( doa_get_setting( 'email', 'smtp_username', '' ) );
		$password   = self::get_smtp_password();
		$encryption = sanitize_key( doa_get_setting( 'email', 'smtp_encryption', 'tls' ) );

		if ( '' === $host ) {
			return;
		}

		$phpmailer->isSMTP();
		$phpmailer->Host       = $host;
		$phpmailer->Port       = $port > 0 ? $port : 587;
		$phpmailer->SMTPAuth   = ( '' !== $username );
		$phpmailer->Username   = $username;
		$phpmailer->Password   = $password;
		$phpmailer->SMTPSecure = in_array( $encryption, array( 'ssl', 'tls' ), true ) ? $encryption : '';
		$phpmailer->SMTPAutoTLS = ( 'tls' === $encryption );

		$from_email = self::filter_from_email( get_bloginfo( 'admin_email' ) );
		$from_name  = self::filter_from_name( get_bloginfo( 'name' ) );

		if ( is_email( $from_email ) ) {
			try {
				$phpmailer->setFrom( $from_email, $from_name, false );
			} catch ( Exception $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
				// Leave WordPress defaults if setFrom fails.
			}
		}
	}

	/**
	 * Whether SMTP delivery is enabled.
	 *
	 * @return bool
	 */
	public static function is_smtp_enabled() {
		return ! empty( doa_get_setting( 'email', 'smtp_enabled', 0 ) );
	}

	/**
	 * Get saved SMTP password.
	 *
	 * @return string
	 */
	public static function get_smtp_password() {
		return (string) doa_get_setting( 'email', 'smtp_password', '' );
	}

	/**
	 * Filter wp_mail from address.
	 *
	 * @param string $email Default from email.
	 * @return string
	 */
	public static function filter_from_email( $email ) {
		$from = doa_get_setting( 'email', 'sender_email', '' );

		if ( ! is_email( $from ) ) {
			$from = doa_get_setting( 'email', 'admin_email', '' );
		}

		return is_email( $from ) ? $from : $email;
	}

	/**
	 * Filter wp_mail from name.
	 *
	 * @param string $name Default from name.
	 * @return string
	 */
	public static function filter_from_name( $name ) {
		$from_name = doa_get_setting( 'email', 'sender_name', '' );

		if ( '' === $from_name ) {
			$from_name = doa_get_academy_name();
		}

		return $from_name ? $from_name : $name;
	}
}
