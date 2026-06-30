<?php
/**
 * Autoloads plugin class files.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Loader
 */
class DOA_Loader {

	/**
	 * Load required plugin files.
	 */
	public static function init() {
		$includes = array(
			'class-doa-pages-registry.php',
			'functions.php',
			'class-doa-database.php',
			'class-doa-members.php',
			'class-doa-subscriptions.php',
			'class-doa-subscription-ajax.php',
			'class-doa-categories.php',
			'class-doa-video-likes.php',
			'class-doa-bunny.php',
			'class-doa-bunny-webhook.php',
			'class-doa-videos.php',
			'class-doa-video-ajax.php',
			'class-doa-admin-video-ajax.php',
			'class-doa-admin-category-ajax.php',
			'class-doa-video-templates.php',
			'class-doa-video.php',
			'class-doa-email.php',
			'class-doa-email-types.php',
			'class-doa-email-template.php',
			'class-doa-email-logger.php',
			'class-doa-email-queue.php',
			'class-doa-email-unsubscribe.php',
			'class-doa-email-cron.php',
			'class-doa-security.php',
			'class-doa-compatibility.php',
			'class-doa-style-isolation.php',
			'class-doa-error-logger.php',
			'class-doa-file-validator.php',
			'class-doa-cache.php',
			'class-doa-cache-hooks.php',
			'class-doa-failed-logins.php',
			'class-doa-square.php',
			'class-doa-square-webhook.php',
			'class-doa-comment-limiter.php',
			'class-doa-comments.php',
			'class-doa-comment-ajax.php',
			'class-doa-admin-comment-ajax.php',
			'class-doa-comment-templates.php',
			'class-doa-comment.php',
			'class-doa-notification-ajax.php',
			'class-doa-admin-notification-ajax.php',
			'class-doa-notification-templates.php',
			'class-doa-notification-cron.php',
			'class-doa-notification.php',
			'class-doa-notifications.php',
			'class-doa-admin-stats.php',
			'class-doa-admin-profile.php',
			'class-doa-admin-profile-ajax.php',
			'class-doa-admin-ajax.php',
			'class-doa-admin-member-ajax.php',
			'class-doa-admin-subscription-ajax.php',
			'class-doa-admin-templates.php',
			'class-doa-admin.php',
			'class-doa-dashboard.php',
			'class-doa-member-profile.php',
			'class-doa-member-ajax.php',
			'class-doa-member-templates.php',
			'class-doa-member.php',
			'class-doa-login-limiter.php',
			'class-doa-password-resets.php',
			'class-doa-access-control.php',
			'class-doa-auth.php',
			'class-doa-auth-ajax.php',
			'class-doa-activator.php',
			'class-doa-deactivator.php',
			'class-doa-template.php',
			'class-doa-branding-replacer.php',
			'class-doa-branding.php',
			'class-doa-branding-ajax.php',
			'class-doa-assets.php',
			'class-doa-shortcodes.php',
			'class-doa-settings-sanitize.php',
			'class-doa-admin-settings.php',
			'class-doa-admin-menu.php',
			'class-doa-public-menu.php',
			'class-doa-sidebar-nav.php',
			'class-doa-plugin.php',
		);

		foreach ( $includes as $file ) {
			$path = DOA_PLUGIN_DIR . 'includes/' . $file;

			if ( file_exists( $path ) ) {
				require_once $path;
			}
		}
	}
}

DOA_Loader::init();
