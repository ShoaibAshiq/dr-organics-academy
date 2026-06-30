<?php
/**
 * Inject backend fields into member templates.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Member_Templates
 */
class DOA_Member_Templates {

	/**
	 * Register template filters.
	 */
	public static function init() {
		add_filter( 'doa_rendered_template', array( __CLASS__, 'prepare_template' ), 15, 2 );
	}

	/**
	 * Inject profile fields and dashboard markers.
	 *
	 * @param string $html              Rendered HTML.
	 * @param string $template_filename Template filename.
	 * @return string
	 */
	public static function prepare_template( $html, $template_filename ) {
		if ( 'profile.html' === $template_filename ) {
			$html = self::inject_profile_fields( $html );
		}

		if ( in_array( $template_filename, array( 'login.html', 'register.html' ), true ) ) {
			$html = self::inject_password_visibility_toggle( $html );
		}

		if ( 'subscription.html' === $template_filename ) {
			$html = self::inject_subscription_checkout( $html );
		}

		if ( 'dashboard.html' === $template_filename ) {
			$html = str_replace(
				'<main class="dro-dashboard-main">',
				'<main class="dro-dashboard-main" data-doa-dashboard="1">',
				$html
			);
		}

		if ( 'profile.html' === $template_filename ) {
			$html = str_replace(
				'<main class="dro-dashboard-main">',
				'<main class="dro-dashboard-main" data-doa-profile="1">',
				$html
			);
		}

		if ( self::is_member_template( $template_filename ) ) {
			$html = self::strip_member_demo_content( $html );
			$html = self::inject_member_header( $html );
		}

		if ( 'profile.html' === $template_filename ) {
			$html = self::inject_profile_data( $html );
		}

		return $html;
	}

	/**
	 * Add show/hide toggle buttons to password fields on login and register pages.
	 *
	 * @param string $html Template HTML.
	 * @return string
	 */
	private static function inject_password_visibility_toggle( $html ) {
		if ( false !== strpos( $html, 'dro-password-toggle' ) ) {
			return $html;
		}

		$toggle_button = '<button type="button" class="dro-password-toggle" aria-label="' . esc_attr__( 'Show password', 'dr-organics-academy' ) . '" aria-pressed="false">' .
			'<i class="fas fa-eye" aria-hidden="true"></i></button>';

		return preg_replace_callback(
			'/<div class="form_group dro-field-wrap">\s*<span class="dro-field-icon">\s*<i class="fas fa-lock"><\/i>\s*<\/span>\s*(<input[^>]*type="password"[^>]*>)\s*<\/div>/',
			function ( $matches ) use ( $toggle_button ) {
				return '<div class="form_group dro-field-wrap dro-password-field">' .
					'<span class="dro-field-icon"><i class="fas fa-lock"></i></span>' .
					$matches[1] .
					$toggle_button .
					'</div>';
			},
			$html
		);
	}

	/**
	 * Animated success state shown after payment completes.
	 *
	 * @return string
	 */
	private static function get_payment_success_markup() {
		return '<div class="dro-payment-success" id="dro-payment-success" role="status" aria-live="polite" style="display:none;">' .
			'<div class="dro-payment-success-check" aria-hidden="true">' .
				'<svg class="dro-checkmark" viewBox="0 0 52 52">' .
					'<circle class="dro-checkmark-circle" cx="26" cy="26" r="25" fill="none"></circle>' .
					'<path class="dro-checkmark-check" fill="none" d="M14.1 27.2l7.1 7.2 16.7-16.8"></path>' .
				'</svg>' .
			'</div>' .
			'<h4>' . esc_html__( 'Payment Successful!', 'dr-organics-academy' ) . '</h4>' .
			'<p class="dro-payment-success-message"></p>' .
			'<p class="dro-payment-success-redirect">' . esc_html__( 'Redirecting to your dashboard…', 'dr-organics-academy' ) . '</p>' .
		'</div>';
	}

	/**
	 * Whether the template is a member-facing page.
	 *
	 * @param string $template_filename Template filename.
	 * @return bool
	 */
	private static function is_member_template( $template_filename ) {
		return 0 !== strpos( $template_filename, 'admin-' )
			&& ! in_array( $template_filename, array( 'login.html', 'register.html', 'forgot-password.html', 'reset-password.html', 'subscription.html', 'privacy.html', 'terms.html' ), true );
	}

	/**
	 * Remove placeholder member content before AJAX loads real data.
	 *
	 * @param string $html Template HTML.
	 * @return string
	 */
	private static function strip_member_demo_content( $html ) {
		$html = preg_replace(
			'/(<span class="dro-topbar-name[^"]*">)[^<]*(<\/span>)/',
			'$1$2',
			$html
		);

		$html = preg_replace(
			'/(<span class="dro-topbar-avatar[^"]*">)[^<]*(<\/span>)/',
			'$1…$2',
			$html
		);

		$html = preg_replace(
			'/(<span class="dro-topbar-notify-badge">)[^<]*(<\/span>)/',
			'$1$2',
			$html
		);

		$html = preg_replace(
			'/(<span class="dro-notify-dropdown-count">)[^<]*(<\/span>)/',
			'$1$2',
			$html
		);

		$html = preg_replace(
			'/(<span class="dro-sidebar-count">)[^<]*(<\/span>)/',
			'$1$2',
			$html
		);

		$html = preg_replace(
			'/(<div class="dro-notify-dropdown-body"[^>]*>)(.*?)(<\/div>\s*<div class="dro-notify-dropdown-foot">)/is',
			'$1<p class="doa-admin-loading-note">Loading notifications...</p>$3',
			$html,
			1
		);

		$html = preg_replace(
			'/(<div class="dro-panel dro-notif-centre-panel" id="dro-notif-list">)(.*?)(<\/div>\s*(?:<nav|<div class="dro-library-filters|<\/main>))/is',
			'$1<p class="doa-admin-loading-note">Loading notifications...</p>$3',
			$html,
			1
		);

		$html = preg_replace(
			'/(<div class="dro-stat-num"[^>]*>)[^<]*(<\/div>)/',
			'$1—$2',
			$html
		);

		$html = preg_replace(
			'/(<div class="dro-recent-videos-panel[^"]*"[^>]*>)(.*?)(<\/div>\s*<!--\s*={2,}\s*End Recent Videos)/is',
			'$1<p class="doa-admin-loading-note doa-content-loading">Loading videos...</p>$3',
			$html,
			1
		);

		return $html;
	}

	/**
	 * Inject logged-in member name and avatar into the topbar.
	 *
	 * @param string $html Template HTML.
	 * @return string
	 */
	private static function inject_member_header( $html ) {
		if ( false === strpos( $html, 'class="dro-topbar-avatar"' ) ) {
			return $html;
		}

		$member = doa_get_current_member();

		if ( ! $member ) {
			return $html;
		}

		$member_data = DOA_Dashboard::format_member( $member );
		$full_name   = $member_data['full_name'] ? $member_data['full_name'] : $member_data['email'];
		$initials    = $member_data['initials'] ? $member_data['initials'] : doa_get_initials( $full_name );

		$html = preg_replace(
			'/(<span class="dro-topbar-name[^"]*">)[^<]*(<\/span>)/',
			'$1' . esc_html( $full_name ) . '$2',
			$html,
			1
		);

		if ( ! empty( $member_data['avatar'] ) ) {
			$html = preg_replace(
				'/(<span class="dro-topbar-avatar[^"]*">)[^<]*(<\/span>)/',
				'$1<img class="dro-avatar-img" src="' . esc_url( $member_data['avatar'] ) . '" alt="">' . '$2',
				$html,
				1
			);
			$html = preg_replace(
				'/class="dro-topbar-avatar"/',
				'class="dro-topbar-avatar has-photo"',
				$html,
				1
			);
		} else {
			$html = preg_replace(
				'/(<span class="dro-topbar-avatar[^"]*">)[^<]*(<\/span>)/',
				'$1' . esc_html( $initials ) . '$2',
				$html,
				1
			);
		}

		return $html;
	}

	/**
	 * Replace profile placeholder content with the logged-in member's data.
	 *
	 * @param string $html Profile template HTML.
	 * @return string
	 */
	private static function inject_profile_data( $html ) {
		$html = str_replace(
			'<div class="dro-admin-success" id="dro-profile-success" role="alert">',
			'<div class="dro-admin-success" id="dro-profile-success" role="alert" style="display:none;">',
			$html
		);

		$member = doa_get_current_member();

		if ( ! $member ) {
			return self::strip_profile_demo_content( $html );
		}

		$profile      = DOA_Member_Profile::get_data( $member );
		$member_data  = $profile['member'];
		$stats        = $profile['stats'];
		$subscription = $profile['subscription'];
		$full_name    = $member_data['full_name'] ? $member_data['full_name'] : $member_data['email'];
		$initials     = $member_data['initials'] ? $member_data['initials'] : doa_get_initials( $full_name );
		$currency     = $subscription['currency_symbol'] ?? doa_get_currency_symbol( 'GBP' );
		$price        = $subscription['price'] ?? doa_get_setting( 'subscriptions', 'monthly_price', '5' );
		$plan_name    = $subscription['plan_name'] ?? __( 'Academy Monthly', 'dr-organics-academy' );
		$status_label = $subscription['status_label'] ?? ucfirst( (string) $member->status );
		$end_date     = $subscription['end_date'] ?? '—';

		$html = preg_replace(
			'/(<span class="dro-topbar-name[^"]*">)[^<]*(<\/span>)/',
			'$1' . esc_html( $full_name ) . '$2',
			$html,
			1
		);

		$html = preg_replace(
			'/(<span class="dro-topbar-avatar[^"]*">)[^<]*(<\/span>)/',
			'$1' . esc_html( $initials ) . '$2',
			$html,
			1
		);

		if ( ! empty( $member_data['avatar'] ) ) {
			$html = preg_replace(
				'/(<a href="[^"]*" class="dro-topbar-user">\s*<span class="dro-topbar-avatar">)[^<]*(<\/span>)/',
				'$1<img class="dro-avatar-img" src="' . esc_url( $member_data['avatar'] ) . '" alt="">' . '$2',
				$html,
				1
			);
			$html = str_replace( 'class="dro-topbar-avatar"', 'class="dro-topbar-avatar has-photo"', $html );
		}

		$html = preg_replace(
			'/(<h3 class="dro-profile-name" id="dro-profile-display-name">)[^<]*(<\/h3>)/',
			'$1' . esc_html( $full_name ) . '$2',
			$html,
			1
		);

		$html = preg_replace(
			'/(<p class="dro-profile-email">)[^<]*(<\/p>)/',
			'$1' . esc_html( $member_data['email'] ) . '$2',
			$html,
			1
		);

		$html = preg_replace(
			'/(<input[^>]*id="dro-profile-fullname"[^>]*value=")[^"]*(")/',
			'$1' . esc_attr( $full_name ) . '$2',
			$html,
			1
		);

		$html = preg_replace(
			'/(<input[^>]*id="dro-profile-email"[^>]*value=")[^"]*(")/',
			'$1' . esc_attr( $member_data['email'] ) . '$2',
			$html,
			1
		);

		if ( ! empty( $member_data['phone'] ) ) {
			$html = preg_replace(
				'/(<input[^>]*id="dro-profile-phone"[^>]*value=")[^"]*(")/',
				'$1' . esc_attr( $member_data['phone'] ) . '$2',
				$html,
				1
			);
		}

		$html = preg_replace(
			'/(<span class="dro-active-badge">)[^<]*(<\/span>)/',
			'$1' . esc_html( $status_label ) . '$2',
			$html,
			1
		);

		$html = preg_replace(
			'/(<p class="dro-profile-since">).*?(<\/p>)/s',
			'$1<i class="far fa-calendar-alt"></i> ' . esc_html( $stats['member_since_label'] ?? '' ) . '$2',
			$html,
			1
		);

		$html = preg_replace(
			'/(<p class="dro-profile-plan">).*?(<\/p>)/s',
			'$1' . esc_html( $plan_name ) . ' — <strong>' . esc_html( $currency . $price ) . '/month</strong>$2',
			$html,
			1
		);

		$html = preg_replace(
			'/(<p class="dro-profile-next-bill">).*?(<\/p>)/s',
			'$1Next billing: <strong>' . esc_html( $end_date ) . '</strong>$2',
			$html,
			1
		);

		if ( ! empty( $member_data['avatar'] ) ) {
			$avatar_html = '<img class="dro-avatar-img" src="' . esc_url( $member_data['avatar'] ) . '" alt="">' .
				'<span class="dro-avatar-initials" id="dro-profile-avatar-initials" style="display:none;">' . esc_html( $initials ) . '</span>';

			$html = preg_replace(
				'/(<div class="dro-profile-avatar-lg has-photo" id="dro-profile-avatar-lg">)(.*?)(<\/div>)/s',
				'$1' . $avatar_html . '$3',
				$html,
				1
			);

			$html = preg_replace(
				'/(<div class="dro-profile-avatar-lg" id="dro-profile-avatar-lg">)(.*?)(<\/div>)/s',
				'$1' . $avatar_html . '$3',
				$html,
				1
			);

			$html = str_replace(
				'class="dro-profile-avatar-lg" id="dro-profile-avatar-lg"',
				'class="dro-profile-avatar-lg has-photo" id="dro-profile-avatar-lg"',
				$html
			);

			$html = str_replace(
				'id="dro-profile-photo-remove" hidden',
				'id="dro-profile-photo-remove"',
				$html
			);
		} else {
			$html = preg_replace(
				'/(<span class="dro-avatar-initials" id="dro-profile-avatar-initials">)[^<]*(<\/span>)/',
				'$1' . esc_html( $initials ) . '$2',
				$html,
				1
			);
		}

		$stats_rows = array(
			$stats['videos_watched'] ?? 0,
			$stats['comments_count'] ?? 0,
			$stats['member_status'] ?? ucfirst( (string) $member->status ),
			$stats['subscription_plan'] ?? $plan_name,
		);

		if ( preg_match( '/<ul class="dro-profile-stats-list">(.*?)<\/ul>/s', $html, $matches ) ) {
			$list_html = $matches[1];
			$i         = 0;
			$list_html = preg_replace_callback(
				'/<strong>[^<]*<\/strong>/',
				function ( $strong_matches ) use ( $stats_rows, &$i ) {
					$value = $stats_rows[ $i ] ?? '—';
					$i++;
					return '<strong>' . esc_html( (string) $value ) . '</strong>';
				},
				$list_html
			);

			$html = str_replace( $matches[0], '<ul class="dro-profile-stats-list">' . $list_html . '</ul>', $html );
		}

		return $html;
	}

	/**
	 * Clear profile demo placeholders when no member is available.
	 *
	 * @param string $html Profile template HTML.
	 * @return string
	 */
	private static function strip_profile_demo_content( $html ) {
		$html = preg_replace(
			'/(<h3 class="dro-profile-name" id="dro-profile-display-name">)[^<]*(<\/h3>)/',
			'$1$2',
			$html,
			1
		);

		$html = preg_replace(
			'/(<input[^>]*id="dro-profile-fullname"[^>]*value=")[^"]*(")/',
			'$1$2',
			$html,
			1
		);

		$html = preg_replace(
			'/(<input[^>]*id="dro-profile-email"[^>]*value=")[^"]*(")/',
			'$1$2',
			$html,
			1
		);

		$html = preg_replace(
			'/(<p class="dro-profile-email">)[^<]*(<\/p>)/',
			'$1$2',
			$html,
			1
		);

		$html = preg_replace(
			'/(<span class="dro-avatar-initials" id="dro-profile-avatar-initials">)[^<]*(<\/span>)/',
			'$1…$2',
			$html,
			1
		);

		return $html;
	}

	/**
	 * Inject phone and password confirmation fields into the profile form.
	 *
	 * @param string $html Profile template HTML.
	 * @return string
	 */
	private static function inject_profile_fields( $html ) {
		if ( false === strpos( $html, 'id="dro-profile-form"' ) ) {
			return $html;
		}

		$nonce = wp_create_nonce( 'doa_update_profile' );

		$html = preg_replace(
			'/(<form[^>]*id="dro-profile-form"[^>]*>)/i',
			'$1<input type="hidden" name="doa_profile_nonce" value="' . esc_attr( $nonce ) . '">',
			$html,
			1
		);

		$html = str_replace(
			'<input type="email" class="form_control dro-admin-input" id="dro-profile-email" name="email"',
			'<input type="email" class="form_control dro-admin-input" id="dro-profile-email" name="email" readonly',
			$html
		);

		if ( false === strpos( $html, 'id="dro-profile-phone"' ) ) {
			$phone_field = '<div class="form_group dro-admin-field">' .
				'<label for="dro-profile-phone">' . esc_html__( 'Phone Number', 'dr-organics-academy' ) . '</label>' .
				'<input type="tel" class="form_control dro-admin-input" id="dro-profile-phone" name="phone" value="" placeholder="' . esc_attr__( 'Enter your phone number', 'dr-organics-academy' ) . '">' .
				'</div>';

			$html = str_replace(
				'<div class="form_group dro-admin-field">' . "\n" . '                                    <label for="dro-profile-password">',
				$phone_field . '<div class="form_group dro-admin-field">' . "\n" . '                                    <label for="dro-profile-password">',
				$html
			);
		}

		if ( false === strpos( $html, 'id="dro-profile-current-password"' ) ) {
			$current_password_field = '<div class="form_group dro-admin-field">' .
				'<label for="dro-profile-current-password">' . esc_html__( 'Current Password', 'dr-organics-academy' ) . ' <small class="dro-field-optional">(' . esc_html__( 'required to change password', 'dr-organics-academy' ) . ')</small></label>' .
				'<input type="password" class="form_control dro-admin-input" id="dro-profile-current-password" name="current_password" autocomplete="current-password" placeholder="' . esc_attr__( 'Enter current password', 'dr-organics-academy' ) . '">' .
				'</div>';

			$html = str_replace(
				'<div class="form_group dro-admin-field">' . "\n" . '                                    <label for="dro-profile-password">',
				$current_password_field . '<div class="form_group dro-admin-field">' . "\n" . '                                    <label for="dro-profile-password">',
				$html
			);
		}

		if ( false === strpos( $html, 'id="dro-profile-confirm-password"' ) ) {
			$confirm_field = '<div class="form_group dro-admin-field">' .
				'<label for="dro-profile-confirm-password">' . esc_html__( 'Confirm New Password', 'dr-organics-academy' ) . '</label>' .
				'<input type="password" class="form_control dro-admin-input" id="dro-profile-confirm-password" name="confirm_password" autocomplete="new-password" placeholder="' . esc_attr__( 'Confirm new password', 'dr-organics-academy' ) . '">' .
				'</div>';

			$html = str_replace(
				'<button type="submit" class="main-btn primary-btn"><i class="fas fa-save mr-2"></i> Save Changes</button>',
				$confirm_field . '<button type="submit" class="main-btn primary-btn"><i class="fas fa-save mr-2"></i> Save Changes</button>',
				$html
			);
		}

		if ( false === strpos( $html, 'id="dro-profile-error"' ) ) {
			$error_alert = '<div class="dro-register-error" id="dro-profile-error" role="alert" style="display:none;">' .
				'<i class="fas fa-exclamation-circle"></i><span></span></div>';

			$html = str_replace(
				'<div class="dro-admin-success" id="dro-profile-success"',
				$error_alert . '<div class="dro-admin-success" id="dro-profile-success"',
				$html
			);
		}

		return $html;
	}

	/**
	 * Inject pricing checkout helpers and fake payment modal.
	 *
	 * @param string $html Subscription template HTML.
	 * @return string
	 */
	private static function inject_subscription_checkout( $html ) {
		$price           = doa_get_setting( 'subscriptions', 'monthly_price', '5' );
		$currency        = doa_get_setting( 'subscriptions', 'currency', 'GBP' );
		$currency_symbol = doa_get_currency_symbol( $currency );
		$plan_name       = __( 'Academy Monthly', 'dr-organics-academy' );
		$fake_enabled    = doa_fake_payments_enabled();
		$square_ready    = DOA_Square::is_payments_ready();
		$square_partial  = DOA_Square::is_configured() && ! $square_ready;
		$checkout_ready  = $fake_enabled || $square_ready || $square_partial;

		$html = str_replace(
			'<section class="dro-sub-layout-section gray-bg">',
			'<section class="dro-sub-layout-section gray-bg" data-doa-subscription-page="1" data-doa-checkout-mode="' . esc_attr( $square_ready ? 'square' : ( $fake_enabled ? 'test' : 'setup' ) ) . '">',
			$html
		);

		$html = str_replace(
			'<h4 class="dro-plan-name text-center">Academy Monthly</h4>',
			'<h4 class="dro-plan-name text-center">' . esc_html( $plan_name ) . '</h4>',
			$html
		);

		$html = preg_replace(
			'/<span class="dro-price-amount">&pound;5<\/span>/',
			'<span class="dro-price-amount">' . esc_html( $currency_symbol . $price ) . '</span>',
			$html,
			1
		);

		if ( $fake_enabled ) {
			$html = str_replace(
				'<i class="fas fa-lock mr-1"></i> Secure payment powered by Square',
				'<i class="fas fa-flask mr-1"></i> Test payment mode (Square not connected)',
				$html
			);
		}

		if ( $checkout_ready ) {
			$subscribe_button = '<button type="button" class="main-btn primary-btn dro-btn-full dro-sub-btn" id="dro-subscribe-btn" data-doa-subscribe="1"><i class="fas fa-leaf mr-2"></i> Subscribe Now</button>';

			$html = preg_replace(
				'/<a\s+href="[^"]*"\s+class="main-btn primary-btn dro-btn-full dro-sub-btn">\s*<i class="fas fa-leaf mr-2"><\/i>\s*Subscribe Now\s*<\/a>/i',
				$subscribe_button,
				$html,
				1
			);

			if ( false === strpos( $html, 'id="dro-subscribe-btn"' ) ) {
				$html = preg_replace(
					'/<a href="register\.html" class="main-btn primary-btn dro-btn-full dro-sub-btn">\s*<i class="fas fa-leaf mr-2"><\/i>\s*Subscribe Now\s*<\/a>/',
					$subscribe_button,
					$html,
					1
				);
			}

			$modal = $square_ready
				? self::get_square_payment_modal_markup( $plan_name, $price, $currency_symbol )
				: ( $square_partial
					? self::get_square_setup_required_modal_markup()
					: self::get_fake_payment_modal_markup( $plan_name, $price, $currency_symbol ) );
			$html .= $modal;

			self::queue_subscription_checkout_script();
		}

		$register_url = esc_url( doa_page_url( 'register' ) );

		$html = str_replace(
			'href="register.html"',
			'href="' . $register_url . '"',
			$html
		);

		return $html;
	}

	/**
	 * Ensure subscription checkout click handlers are available on the page.
	 */
	private static function queue_subscription_checkout_script() {
		static $queued = false;

		if ( $queued ) {
			return;
		}

		$queued = true;
		add_action( 'wp_footer', array( __CLASS__, 'print_subscription_checkout_inline_script' ), 20 );
	}

	/**
	 * Inline Subscribe Now handler so checkout works even if cached JS is stale.
	 */
	public static function print_subscription_checkout_inline_script() {
		static $printed = false;

		if ( $printed ) {
			return;
		}

		$printed = true;
		?>
		<script>
		(function($){
			if (!$('#dro-subscribe-btn').length) {
				return;
			}

			function showPageError(msg) {
				var $box = $('#dro-page-checkout-error');
				if (!$box.length) {
					$box = $('<div id="dro-page-checkout-error" style="' +
						'background:#fff3f3;border:1px solid #e88;color:#c00;' +
						'padding:12px 16px;margin:16px 0;border-radius:6px;font-size:14px;' +
						'display:none;line-height:1.5;' +
					'"></div>');
					$('#dro-subscribe-btn').closest('div, section').first().prepend($box);
				}
				$box.html('<strong>Checkout error:</strong> ' + msg).fadeIn(200);
				console.error('[DOA Checkout] Page-level error:', msg);
			}

			$(document).on('click', '#dro-subscribe-btn', function(e){
				e.preventDefault();
				$('#dro-page-checkout-error').hide();

				var cfg = window.doaAcademy || {};

				if (!cfg.ajaxUrl) {
					showPageError('Site scripts did not load correctly. Please hard-refresh (Ctrl+Shift+R) and try again.');
					return;
				}

				if (cfg.isLoggedIn) {
					if (cfg.accessState === 'active') {
						window.location.href = (cfg.redirects && cfg.redirects.dashboard) ? cfg.redirects.dashboard : '/';
						return;
					}

					var $modal = $('#dro-payment-modal');
					if (!$modal.length) {
						showPageError('Payment modal not found in the page. Please reload and try again.');
						return;
					}

					if (typeof $modal.modal !== 'function') {
						showPageError('Bootstrap did not load. Please hard-refresh (Ctrl+Shift+R) and try again.');
						return;
					}

					$modal.modal('show');
					return;
				}

				var registerUrl = (cfg.pageUrls && cfg.pageUrls.register) ? cfg.pageUrls.register : '';
				if (registerUrl) {
					window.location.href = registerUrl;
				} else {
					showPageError('Not logged in. Please log in or register to subscribe.');
				}
			});

			/* Show page-level error if Square card never mounts after modal opens */
			$(document).on('shown.bs.modal', '#dro-payment-modal', function () {
				var squareContainer = document.getElementById('square-card-container');
				if (!squareContainer) { return; }
				window.setTimeout(function () {
					var hasIframe = squareContainer.querySelector('iframe');
					if (!hasIframe && squareContainer.children.length === 0) {
						showPageError(
							'Square payment form did not load. Check your browser console (F12 → Console) ' +
							'for errors beginning with [DOA Checkout]. ' +
							'Common causes: ad blocker, VPN, or Square not configured in plugin settings.'
						);
					}
				}, 6000);
			});
		})(jQuery);
		</script>
		<?php
	}

	/**
	 * Build the fake payment modal markup.
	 *
	 * @param string $plan_name       Plan label.
	 * @param string $price           Monthly price.
	 * @param string $currency_symbol Currency symbol.
	 * @return string
	 */
	private static function get_fake_payment_modal_markup( $plan_name, $price, $currency_symbol ) {
		$price_label = esc_html( $currency_symbol . $price );

		return '<div class="modal fade dro-payment-modal" id="dro-payment-modal" tabindex="-1" role="dialog" aria-hidden="true">' .
			'<div class="modal-dialog modal-dialog-centered" role="document">' .
				'<div class="modal-content">' .
					'<div class="modal-body text-center">' .
						'<button type="button" class="close dro-payment-modal-close" data-dismiss="modal" aria-label="Close">' .
							'<span aria-hidden="true">&times;</span>' .
						'</button>' .
						'<div id="dro-payment-checkout">' .
						'<div class="dro-payment-modal-icon"><i class="fas fa-credit-card"></i></div>' .
						'<h4>' . esc_html__( 'Complete Your Subscription', 'dr-organics-academy' ) . '</h4>' .
						'<p class="dro-payment-modal-plan">' . esc_html( $plan_name ) . ' — <strong>' . $price_label . esc_html__( '/month', 'dr-organics-academy' ) . '</strong></p>' .
						'<p class="dro-payment-modal-note">' . esc_html__( 'This is a test checkout. No real card will be charged.', 'dr-organics-academy' ) . '</p>' .
						'<div class="dro-payment-fields text-left">' .
							'<div class="form_group">' .
								'<label for="dro-payment-card-name">' . esc_html__( 'Name on card', 'dr-organics-academy' ) . '</label>' .
								'<input type="text" class="form_control" id="dro-payment-card-name" value="Test User" autocomplete="cc-name">' .
							'</div>' .
							'<div class="form_group">' .
								'<label for="dro-payment-card-number">' . esc_html__( 'Card number', 'dr-organics-academy' ) . '</label>' .
								'<input type="text" class="form_control" id="dro-payment-card-number" value="4111 1111 1111 1111" autocomplete="cc-number">' .
							'</div>' .
							'<div class="row">' .
								'<div class="col-6">' .
									'<div class="form_group">' .
										'<label for="dro-payment-card-expiry">' . esc_html__( 'Expiry', 'dr-organics-academy' ) . '</label>' .
										'<input type="text" class="form_control" id="dro-payment-card-expiry" value="12/30" autocomplete="cc-exp">' .
									'</div>' .
								'</div>' .
								'<div class="col-6">' .
									'<div class="form_group">' .
										'<label for="dro-payment-card-cvc">' . esc_html__( 'CVC', 'dr-organics-academy' ) . '</label>' .
										'<input type="text" class="form_control" id="dro-payment-card-cvc" value="123" autocomplete="cc-csc">' .
									'</div>' .
								'</div>' .
							'</div>' .
						'</div>' .
						'<div class="dro-payment-error" id="dro-payment-error" role="alert" style="display:none;">' .
							'<i class="fas fa-exclamation-circle"></i><span></span>' .
						'</div>' .
						'<div class="dro-payment-modal-btns">' .
							'<button type="button" class="main-btn bordered-btn" data-dismiss="modal">' . esc_html__( 'Cancel', 'dr-organics-academy' ) . '</button>' .
							'<button type="button" class="main-btn primary-btn" id="dro-payment-submit">' .
								'<i class="fas fa-lock mr-2"></i>' . esc_html__( 'Pay Now', 'dr-organics-academy' ) .
							'</button>' .
						'</div>' .
						'</div>' .
						self::get_payment_success_markup() .
					'</div>' .
				'</div>' .
			'</div>' .
		'</div>';
	}

	/**
	 * Build the Square payment modal markup.
	 *
	 * @param string $plan_name       Plan label.
	 * @param string $price           Monthly price.
	 * @param string $currency_symbol Currency symbol.
	 * @return string
	 */
	private static function get_square_payment_modal_markup( $plan_name, $price, $currency_symbol ) {
		$price_label = esc_html( $currency_symbol . $price );

		return '<div class="modal fade dro-payment-modal" id="dro-payment-modal" tabindex="-1" role="dialog" aria-hidden="true">' .
			'<div class="modal-dialog modal-dialog-centered" role="document">' .
				'<div class="modal-content">' .
					'<div class="modal-body text-center">' .
						'<button type="button" class="close dro-payment-modal-close" data-dismiss="modal" aria-label="Close">' .
							'<span aria-hidden="true">&times;</span>' .
						'</button>' .
						'<div id="dro-payment-checkout">' .
						'<div class="dro-payment-modal-icon"><i class="fas fa-credit-card"></i></div>' .
						'<h4>' . esc_html__( 'Complete Your Subscription', 'dr-organics-academy' ) . '</h4>' .
						'<p class="dro-payment-modal-plan">' . esc_html( $plan_name ) . ' — <strong>' . $price_label . esc_html__( '/month', 'dr-organics-academy' ) . '</strong></p>' .
						'<p class="dro-payment-modal-note">' . esc_html__( 'Enter your card details below. Payments are processed securely by Square.', 'dr-organics-academy' ) . '</p>' .
						'<div class="dro-payment-fields text-left">' .
							'<div id="square-card-container" class="dro-square-card-container"></div>' .
						'</div>' .
						'<div class="dro-payment-error" id="dro-payment-error" role="alert" style="display:none;">' .
							'<i class="fas fa-exclamation-circle"></i><span></span>' .
						'</div>' .
						'<div class="dro-payment-modal-btns">' .
							'<button type="button" class="main-btn bordered-btn" data-dismiss="modal">' . esc_html__( 'Cancel', 'dr-organics-academy' ) . '</button>' .
							'<button type="button" class="main-btn primary-btn" id="dro-payment-submit">' .
								'<i class="fas fa-lock mr-2"></i>' . esc_html__( 'Pay Now', 'dr-organics-academy' ) .
							'</button>' .
						'</div>' .
						'</div>' .
						self::get_payment_success_markup() .
					'</div>' .
				'</div>' .
			'</div>' .
		'</div>';
	}

	/**
	 * Modal shown when Square credentials exist but Application ID is missing.
	 *
	 * @return string
	 */
	private static function get_square_setup_required_modal_markup() {
		$settings_url = esc_url( DOA_Admin_Settings::get_tab_url( 'square' ) );

		return '<div class="modal fade dro-payment-modal" id="dro-payment-modal" tabindex="-1" role="dialog" aria-hidden="true">' .
			'<div class="modal-dialog modal-dialog-centered" role="document">' .
				'<div class="modal-content">' .
					'<div class="modal-body text-center">' .
						'<button type="button" class="close dro-payment-modal-close" data-dismiss="modal" aria-label="Close">' .
							'<span aria-hidden="true">&times;</span>' .
						'</button>' .
						'<div class="dro-payment-modal-icon"><i class="fas fa-exclamation-triangle"></i></div>' .
						'<h4>' . esc_html__( 'Square setup incomplete', 'dr-organics-academy' ) . '</h4>' .
						'<p class="dro-payment-modal-note">' . esc_html__( 'Add your Square Application ID in plugin settings to enable the payment form.', 'dr-organics-academy' ) . '</p>' .
						( current_user_can( DOA_ADMIN_CAPABILITY )
							? '<p class="dro-payment-modal-plan"><a href="' . $settings_url . '">' . esc_html__( 'Open Square settings', 'dr-organics-academy' ) . '</a></p>'
							: '<p class="dro-payment-modal-plan">' . esc_html__( 'Please contact the site administrator.', 'dr-organics-academy' ) . '</p>' ) .
						'<div class="dro-payment-modal-btns">' .
							'<button type="button" class="main-btn bordered-btn" data-dismiss="modal">' . esc_html__( 'Close', 'dr-organics-academy' ) . '</button>' .
						'</div>' .
					'</div>' .
				'</div>' .
			'</div>' .
		'</div>';
	}
}
