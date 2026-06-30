<?php
/**
 * Integration setup guide for Square + Bunny.net tabs.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$square_ready = DOA_Square::is_connection_verified();
$bunny_ready  = DOA_Bunny::is_connection_verified();
$square_url = DOA_Admin_Settings::get_tab_url( 'square' );
$bunny_url  = DOA_Admin_Settings::get_tab_url( 'bunny' );
?>
<div class="doa-integrations-guide">
	<p class="doa-integrations-guide-lead">
		<?php esc_html_e( 'Your academy needs both integrations to work fully. Complete each step below — Square handles membership payments, and Bunny.net powers your video library.', 'dr-organics-academy' ); ?>
	</p>
	<ol class="doa-integrations-guide-steps">
		<li class="<?php echo $square_ready ? 'is-complete' : 'is-pending'; ?>">
			<strong><?php esc_html_e( 'Step 1 — Square', 'dr-organics-academy' ); ?></strong>
			<span><?php esc_html_e( 'Required for subscriptions and payments.', 'dr-organics-academy' ); ?></span>
			<?php if ( ! $square_ready ) : ?>
				<a href="<?php echo esc_url( $square_url ); ?>"><?php esc_html_e( 'Set up Square', 'dr-organics-academy' ); ?></a>
			<?php else : ?>
				<span class="doa-integration-status is-ok"><?php esc_html_e( 'Connected', 'dr-organics-academy' ); ?></span>
			<?php endif; ?>
		</li>
		<li class="<?php echo $bunny_ready ? 'is-complete' : 'is-pending'; ?>">
			<strong><?php esc_html_e( 'Step 2 — Bunny.net', 'dr-organics-academy' ); ?></strong>
			<span><?php esc_html_e( 'Required for video uploads and secure streaming.', 'dr-organics-academy' ); ?></span>
			<?php if ( ! $bunny_ready ) : ?>
				<a href="<?php echo esc_url( $bunny_url ); ?>"><?php esc_html_e( 'Set up Bunny.net', 'dr-organics-academy' ); ?></a>
			<?php else : ?>
				<span class="doa-integration-status is-ok"><?php esc_html_e( 'Connected', 'dr-organics-academy' ); ?></span>
			<?php endif; ?>
		</li>
	</ol>
</div>
