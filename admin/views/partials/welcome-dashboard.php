<?php
/**
 * General tab — admin dashboard welcome card.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$current_user  = wp_get_current_user();
$admin_name    = $current_user->display_name ? $current_user->display_name : __( 'Admin', 'dr-organics-academy' );
$dashboard_url = doa_page_url( 'admin_dashboard' );
$site_name     = get_bloginfo( 'name' );
?>
<div class="doa-welcome-card">
	<div class="doa-welcome-badge">
		<span class="dashicons dashicons-video-alt3" aria-hidden="true"></span>
		<?php esc_html_e( 'Dr Organics Academy', 'dr-organics-academy' ); ?>
	</div>

	<h2 class="doa-welcome-title">
		<?php
		printf(
			/* translators: %s: administrator display name */
			esc_html__( 'Welcome back, %s', 'dr-organics-academy' ),
			esc_html( $admin_name )
		);
		?>
	</h2>

	<p class="doa-welcome-lead">
		<?php esc_html_e( 'Your academy admin dashboard is ready. Manage videos, members, subscriptions, and more from one place.', 'dr-organics-academy' ); ?>
	</p>

	<?php if ( $dashboard_url ) : ?>
		<a
			href="<?php echo esc_url( $dashboard_url ); ?>"
			class="doa-welcome-button"
			target="_blank"
			rel="noopener noreferrer"
		>
			<?php esc_html_e( 'Open Admin Dashboard', 'dr-organics-academy' ); ?>
			<span class="dashicons dashicons-external" aria-hidden="true"></span>
		</a>
		<p class="doa-welcome-note">
			<?php esc_html_e( 'Opens in a new tab so you can keep this panel handy.', 'dr-organics-academy' ); ?>
		</p>
	<?php else : ?>
		<div class="doa-welcome-alert" role="alert">
			<?php esc_html_e( 'Admin dashboard page is not available yet. Please re-activate the plugin to create academy pages.', 'dr-organics-academy' ); ?>
		</div>
	<?php endif; ?>

	<div class="doa-welcome-footer">
		<span><?php echo esc_html( $site_name ); ?></span>
		<span class="doa-welcome-dot" aria-hidden="true">·</span>
		<span><?php esc_html_e( 'Membership Platform', 'dr-organics-academy' ); ?></span>
	</div>
</div>
