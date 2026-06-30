<?php
/**
 * Inject backend markers into notification templates.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Notification_Templates
 */
class DOA_Notification_Templates {

	/**
	 * Register template filters.
	 */
	public static function init() {
		add_filter( 'doa_rendered_template', array( __CLASS__, 'prepare_template' ), 18, 2 );
	}

	/**
	 * Inject notification UI helpers.
	 *
	 * @param string $html              Rendered HTML.
	 * @param string $template_filename Template filename.
	 * @return string
	 */
	public static function prepare_template( $html, $template_filename ) {
		if ( 'notifications.html' === $template_filename ) {
			$html = self::inject_member_notifications( $html );
		}

		if ( 'admin-notifications.html' === $template_filename ) {
			$html = self::inject_admin_notifications( $html );
		}

		return $html;
	}

	/**
	 * Inject member notification page markers.
	 *
	 * @param string $html Template HTML.
	 * @return string
	 */
	private static function inject_member_notifications( $html ) {
		$html = str_replace(
			'<main class="dro-dashboard-main">',
			'<main class="dro-dashboard-main" data-doa-notifications="1">',
			$html
		);

		$filters = '<div class="dro-library-filters dro-notif-filters" id="dro-notif-filters">' .
			'<button type="button" class="dro-filter-btn active" data-notif-filter="all">All</button>' .
			'<button type="button" class="dro-filter-btn" data-notif-filter="info">Info</button>' .
			'<button type="button" class="dro-filter-btn" data-notif-filter="warning">Warnings</button>' .
			'<button type="button" class="dro-filter-btn" data-notif-filter="success">Success</button>' .
			'<button type="button" class="dro-filter-btn" data-notif-filter="announcement">Announcements</button>' .
		'</div>';

		$html = preg_replace(
			'/<div class="dro-library-filters dro-notif-filters" id="dro-notif-filters">.*?<\/div>/s',
			$filters,
			$html,
			1
		);

		if ( false === strpos( $html, 'id="dro-notif-pagination"' ) ) {
			$html = str_replace(
				'</main>',
				'<nav class="dro-library-pagination" id="dro-notif-pagination" aria-label="Notification pages" hidden style="display:none;"></nav></main>',
				$html
			);
		}

		return $html;
	}

	/**
	 * Inject admin send form fields and history container.
	 *
	 * @param string $html Template HTML.
	 * @return string
	 */
	private static function inject_admin_notifications( $html ) {
		$html = str_replace(
			'<main class="dro-dashboard-main">',
			'<main class="dro-dashboard-main" data-doa-admin-notifications="1">',
			$html
		);

		$audience_fields = '<div class="form_group dro-admin-field">' .
			'<label for="dro-notify-audience">Send To</label>' .
			'<select class="form_control dro-admin-input dro-admin-select" id="dro-notify-audience" name="audience">' .
				'<option value="all">All members</option>' .
				'<option value="active_subscription">Active subscribers only</option>' .
				'<option value="expired_subscription">Expired subscribers only</option>' .
				'<option value="single">Single member</option>' .
			'</select>' .
		'</div>' .
		'<div class="form_group dro-admin-field" id="dro-notify-member-wrap" hidden style="display:none;">' .
			'<label for="dro-notify-member">Member</label>' .
			'<select class="form_control dro-admin-input dro-admin-select" id="dro-notify-member" name="member_id">' .
				'<option value="">Select member</option>' .
			'</select>' .
		'</div>';

		$html = str_replace(
			'<form class="dro-admin-form" id="dro-notify-form">',
			'<form class="dro-admin-form" id="dro-notify-form">' . $audience_fields,
			$html
		);

		$type_select = '<select class="form_control dro-admin-input dro-admin-select" id="dro-notify-type" name="type">' .
			'<option value="info">Info</option>' .
			'<option value="warning">Warning</option>' .
			'<option value="success">Success</option>' .
			'<option value="announcement">Announcement</option>' .
		'</select>';

		$html = preg_replace(
			'/<select class="form_control dro-admin-input dro-admin-select" id="dro-notify-type" name="type">.*?<\/select>/s',
			$type_select,
			$html,
			1
		);

		$html = str_replace(
			'<ul class="dro-admin-notif-history">',
			'<ul class="dro-admin-notif-history" id="dro-admin-notif-history">',
			$html
		);

		return $html;
	}
}
