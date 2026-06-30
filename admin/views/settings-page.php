<?php
/**
 * DOA Settings admin page view.
 *
 * @package Dr_Organics_Academy
 *
 * @var DOA_Admin_Settings $this
 * @var string             $active_tab
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$tabs     = $this->get_tabs();
$tab_meta = $this->get_tab_meta();
$meta     = $tab_meta[ $active_tab ] ?? array();
?>
<div class="wrap doa-settings-wrap<?php echo 'general' === $active_tab ? ' doa-welcome-wrap' : ''; ?>">
	<div class="doa-settings-hero">
		<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
		<p><?php esc_html_e( 'Configure your membership academy, integrations, and member experience.', 'dr-organics-academy' ); ?></p>
	</div>

	<?php settings_errors(); ?>

	<div class="doa-settings-cache-tools">
		<button type="button" class="button button-secondary" id="doa-clear-cache">
			<?php esc_html_e( 'Clear Cache', 'dr-organics-academy' ); ?>
		</button>
		<span id="doa-clear-cache-notice" class="doa-clear-cache-notice" hidden aria-live="polite"></span>
		<p class="description">
			<?php esc_html_e( 'Clears cached plugin settings and data transients. API keys always load fresh from the database.', 'dr-organics-academy' ); ?>
		</p>
	</div>

	<nav class="doa-settings-tabs" aria-label="<?php esc_attr_e( 'Settings tabs', 'dr-organics-academy' ); ?>">
		<?php foreach ( $tabs as $tab_key => $tab_label ) : ?>
			<?php
			$tab_url   = DOA_Admin_Settings::get_tab_url( $tab_key );
			$tab_class = 'doa-settings-tab';

			if ( $active_tab === $tab_key ) {
				$tab_class .= ' is-active';
			}

			$icon = $tab_meta[ $tab_key ]['icon'] ?? 'admin-generic';
			?>
			<a href="<?php echo esc_url( $tab_url ); ?>" class="<?php echo esc_attr( $tab_class ); ?>">
				<span class="dashicons dashicons-<?php echo esc_attr( $icon ); ?>" aria-hidden="true"></span>
				<span><?php echo esc_html( $tab_label ); ?></span>
			</a>
		<?php endforeach; ?>
	</nav>

	<?php if ( 'general' === $active_tab ) : ?>
		<?php include DOA_PLUGIN_DIR . 'admin/views/partials/welcome-dashboard.php'; ?>
	<?php else : ?>
		<form method="post" action="options.php" class="doa-settings-form">
			<?php settings_fields( DOA_Admin_Settings::SETTINGS_GROUP ); ?>
			<?php if ( 'pages' === $active_tab ) : ?>
				<input type="hidden" name="doa_settings[member_sidebar][_submitted]" value="1">
			<?php endif; ?>

			<div class="doa-settings-card">
				<div class="doa-settings-card-header">
					<span class="doa-settings-card-icon dashicons dashicons-<?php echo esc_attr( $meta['icon'] ?? 'admin-generic' ); ?>" aria-hidden="true"></span>
					<div>
						<h2><?php echo esc_html( $meta['title'] ?? $tabs[ $active_tab ] ); ?></h2>
						<?php if ( ! empty( $meta['description'] ) ) : ?>
							<p><?php echo esc_html( $meta['description'] ); ?></p>
						<?php endif; ?>
					</div>
				</div>

				<?php
				$panel_class = 'doa-settings-panel';
				if ( 'pages' === $active_tab ) {
					$panel_class .= ' doa-member-sidebar-settings';
				}
				if ( $this->is_integration_tab( $active_tab ) ) {
					$panel_class .= ' doa-integration-settings doa-' . sanitize_html_class( $active_tab ) . '-settings';
				}
				?>
				<div class="<?php echo esc_attr( $panel_class ); ?>">
					<?php if ( $this->is_integration_tab( $active_tab ) ) : ?>
						<?php include DOA_PLUGIN_DIR . 'admin/views/partials/integrations-guide.php'; ?>
					<?php endif; ?>
					<?php do_settings_sections( DOA_Admin_Settings::PAGE_SLUG . '_' . $active_tab ); ?>
				</div>
			</div>

			<?php submit_button( __( 'Save Settings', 'dr-organics-academy' ), 'primary doa-save-button', 'submit', false ); ?>
		</form>
	<?php endif; ?>
</div>
