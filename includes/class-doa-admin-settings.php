<?php
/**
 * Admin settings page for Dr Organics Academy.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Admin_Settings
 */
class DOA_Admin_Settings {

	/**
	 * Settings page slug.
	 */
	const PAGE_SLUG = 'doa-settings';

	/**
	 * Settings API option group.
	 */
	const SETTINGS_GROUP = 'doa_settings_group';

	/**
	 * @var DOA_Admin_Settings|null
	 */
	private static $instance = null;

	/**
	 * Tab definitions.
	 *
	 * @var array<string, string>
	 */
	private $tabs = array();

	/**
	 * Get singleton instance.
	 *
	 * @return DOA_Admin_Settings
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->tabs = array(
			'general'       => __( 'General', 'dr-organics-academy' ),
			'square'        => __( 'Square', 'dr-organics-academy' ),
			'bunny'         => __( 'Bunny.net', 'dr-organics-academy' ),
			'email'         => __( 'Email', 'dr-organics-academy' ),
			'subscriptions' => __( 'Subscriptions', 'dr-organics-academy' ),
			'pages'         => __( 'Pages', 'dr-organics-academy' ),
		);
	}

	/**
	 * Register admin hooks.
	 */
	public function init() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_menu_assets' ) );
		add_filter( 'parent_file', array( $this, 'filter_parent_file' ) );
		add_filter( 'submenu_file', array( $this, 'filter_submenu_file' ) );
		add_filter( 'wp_redirect', array( $this, 'preserve_settings_tab_redirect' ), 10, 2 );
		add_action( 'wp_ajax_doa_regenerate_square_webhook_token', array( $this, 'ajax_regenerate_square_webhook_token' ) );
		add_action( 'wp_ajax_doa_test_square_connection', array( $this, 'ajax_test_square_connection' ) );
		add_action( 'wp_ajax_doa_regenerate_bunny_webhook_token', array( $this, 'ajax_regenerate_bunny_webhook_token' ) );
		add_action( 'wp_ajax_doa_test_bunny_connection', array( $this, 'ajax_test_bunny_connection' ) );
		add_action( 'wp_ajax_doa_clear_cache', array( $this, 'ajax_clear_cache' ) );
		add_action( 'admin_notices', array( $this, 'render_settings_admin_notices' ) );
	}

	/**
	 * Keep the active settings tab after saving via options.php.
	 *
	 * @param string $location Redirect URL.
	 * @param int    $status   HTTP status code.
	 * @return string
	 */
	public function preserve_settings_tab_redirect( $location, $status ) {
		unset( $status );

		if ( false === strpos( $location, 'page=' . self::PAGE_SLUG ) ) {
			return $location;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$referer = isset( $_POST['_wp_http_referer'] ) ? wp_unslash( $_POST['_wp_http_referer'] ) : '';

		if ( $referer && preg_match( '/[?&]page=(doa-settings(?:-[a-z0-9_-]+)?)/', $referer, $matches ) ) {
			$location = add_query_arg( 'page', sanitize_key( $matches[1] ), remove_query_arg( 'tab', $location ) );
		} elseif ( $referer && preg_match( '/[?&]tab=([^&]+)/', $referer, $matches ) ) {
			$tab      = sanitize_key( $matches[1] );
			$location = add_query_arg( 'page', self::get_tab_menu_slug( $tab ), remove_query_arg( 'tab', $location ) );
		}

		return $location;
	}

	/**
	 * Default settings structure.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_defaults() {
		$page_defaults = array();

		foreach ( array_keys( DOA_Pages_Registry::doa_get_pages() ) as $key ) {
			$page_defaults[ $key ] = 0;
		}

		return array(
			'general'       => array(
				'site_name'           => get_bloginfo( 'name' ),
				'logo'                => 0,
				'logo_width_desktop'  => 180,
				'logo_height_desktop' => 0,
				'logo_width_laptop'   => 160,
				'logo_height_laptop'  => 0,
				'logo_width_mobile'   => 130,
				'logo_height_mobile'  => 0,
			),
			'branding'      => array(
				'academy_name'       => get_bloginfo( 'name' ),
				'logo'               => 0,
				'favicon'            => 0,
				'google_font'        => 'Roboto',
				'color_replacements' => array(),
			),
			'api_keys'      => array(
				'square_environment'          => 'production',
				'square_application_id'       => '',
				'square_api_key'              => '',
				'square_location_id'          => '',
				'square_webhook_signature_key' => '',
				'square_webhook_token'        => '',
				'square_connection_verified'  => 0,
				'square_connection_message'   => '',
				'square_connection_tested_at' => '',
				'bunny_api_key'               => '',
				'bunny_account_api_key'       => '',
				'bunny_library_id'            => '',
				'bunny_token_key'             => '',
				'bunny_cdn_hostname'          => '',
				'bunny_webhook_token'         => '',
				'bunny_readonly_api_key'      => '',
				'bunny_connection_verified'   => 0,
				'bunny_connection_message'    => '',
				'bunny_connection_tested_at'  => '',
			),
			'email'         => array(
				'admin_email'     => get_bloginfo( 'admin_email' ),
				'sender_name'     => get_bloginfo( 'name' ),
				'sender_email'    => get_bloginfo( 'admin_email' ),
				'smtp_enabled'    => 0,
				'smtp_host'       => '',
				'smtp_port'       => '587',
				'smtp_encryption' => 'tls',
				'smtp_username'   => '',
				'smtp_password'   => '',
				'templates'       => DOA_Email_Types::get_default_templates(),
			),
			'subscriptions' => array(
				'monthly_price'               => '5',
				'currency'                    => 'GBP',
				'trial_days'                  => 0,
				'square_subscription_plan_id' => '',
				'square_plan_variation_id'    => '',
				'square_catalog_hash'         => '',
			),
			'pages'         => $page_defaults,
			'member_sidebar' => DOA_Sidebar_Nav::get_default_visibility(),
		);
	}

	/**
	 * Seed default settings on first install.
	 */
	public static function maybe_seed_defaults() {
		if ( false !== get_option( DOA_OPTION_SETTINGS, false ) ) {
			return;
		}

		$defaults = self::get_defaults();
		$page_ids = get_option( DOA_OPTION_PAGE_IDS, array() );

		if ( is_array( $page_ids ) ) {
			foreach ( $page_ids as $key => $page_id ) {
				if ( isset( $defaults['pages'][ $key ] ) ) {
					$defaults['pages'][ $key ] = absint( $page_id );
				}
			}
		}

		update_option( DOA_OPTION_SETTINGS, $defaults );
	}

	/**
	 * Add DOA Settings menu to the admin sidebar.
	 */
	public function register_menu() {
		add_menu_page(
			__( 'Dr Organics Academy', 'dr-organics-academy' ),
			__( 'DOA Academy', 'dr-organics-academy' ),
			DOA_ADMIN_CAPABILITY,
			self::PAGE_SLUG,
			array( $this, 'render_settings_page' ),
			'dashicons-video-alt3',
			58
		);

		foreach ( $this->tabs as $tab_key => $tab_label ) {
			add_submenu_page(
				self::PAGE_SLUG,
				$tab_label,
				$tab_label,
				DOA_ADMIN_CAPABILITY,
				self::get_tab_menu_slug( $tab_key ),
				array( $this, 'render_settings_page' )
			);
		}

		remove_submenu_page( self::PAGE_SLUG, self::PAGE_SLUG );
	}

	/**
	 * Admin menu slug for a settings tab submenu item.
	 *
	 * @param string $tab Tab key.
	 * @return string
	 */
	public static function get_tab_menu_slug( $tab ) {
		if ( 'general' === $tab ) {
			return self::PAGE_SLUG . '-general';
		}

		return self::PAGE_SLUG . '-' . $tab;
	}

	/**
	 * Admin URL for a settings tab.
	 *
	 * @param string $tab Tab key.
	 * @return string
	 */
	public static function get_tab_url( $tab ) {
		return add_query_arg(
			'page',
			self::get_tab_menu_slug( $tab ),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * Resolve a tab key from the current admin page slug.
	 *
	 * @param string $page Sanitized page query arg.
	 * @return string|null
	 */
	private function get_tab_from_page_slug( $page ) {
		if ( self::PAGE_SLUG === $page ) {
			return 'general';
		}

		$prefix = self::PAGE_SLUG . '-';

		if ( 0 !== strpos( $page, $prefix ) ) {
			return null;
		}

		$tab = substr( $page, strlen( $prefix ) );

		return isset( $this->tabs[ $tab ] ) ? $tab : null;
	}

	/**
	 * Whether the current request is a DOA settings admin screen.
	 *
	 * @param string $page Sanitized page query arg.
	 * @return bool
	 */
	private function is_settings_admin_page( $page ) {
		return null !== $this->get_tab_from_page_slug( $page );
	}

	/**
	 * Keep DOA Academy highlighted for all settings tab pages.
	 *
	 * @param string $parent_file Parent menu file.
	 * @return string
	 */
	public function filter_parent_file( $parent_file ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

		if ( null !== $this->get_tab_from_page_slug( $page ) ) {
			return self::PAGE_SLUG;
		}

		return $parent_file;
	}

	/**
	 * Highlight the active settings tab in the sidebar submenu.
	 *
	 * @param string $submenu_file Active submenu file.
	 * @return string
	 */
	public function filter_submenu_file( $submenu_file ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

		$tab = $this->get_tab_from_page_slug( $page );

		if ( null !== $tab ) {
			return self::get_tab_menu_slug( $tab );
		}

		return $submenu_file;
	}

	/**
	 * Register settings, sections, and fields via Settings API.
	 */
	public function register_settings() {
		register_setting(
			self::SETTINGS_GROUP,
			DOA_OPTION_SETTINGS,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'DOA_Settings_Sanitize', 'sanitize' ),
				'default'           => self::get_defaults(),
			)
		);

		$this->register_square_fields();
		$this->register_bunny_fields();
		$this->register_email_fields();
		$this->register_email_template_fields();
		$this->register_subscription_fields();
		$this->register_page_fields();
	}

	/**
	 * Register General tab fields.
	 */
	private function register_general_fields() {
		add_settings_section(
			'doa_section_general',
			__( 'General Settings', 'dr-organics-academy' ),
			array( $this, 'render_section_general' ),
			self::PAGE_SLUG . '_general'
		);

		add_settings_field(
			'doa_general_site_name',
			__( 'Site Name', 'dr-organics-academy' ),
			array( $this, 'render_text_field' ),
			self::PAGE_SLUG . '_general',
			'doa_section_general',
			array(
				'label_for'   => 'doa_general_site_name',
				'name'        => 'site_name',
				'tab'         => 'general',
				'description' => __( 'Displayed across the academy member area.', 'dr-organics-academy' ),
			)
		);

		add_settings_field(
			'doa_general_logo',
			__( 'Academy Logo', 'dr-organics-academy' ),
			array( $this, 'render_media_field' ),
			self::PAGE_SLUG . '_general',
			'doa_section_general',
			array(
				'label_for'   => 'doa_general_logo',
				'name'        => 'logo',
				'tab'         => 'general',
				'description' => __( 'Shown on academy plugin pages only (login, dashboard, admin area).', 'dr-organics-academy' ),
			)
		);

		add_settings_section(
			'doa_section_logo_sizes',
			__( 'Logo Size', 'dr-organics-academy' ),
			array( $this, 'render_section_logo_sizes' ),
			self::PAGE_SLUG . '_general'
		);

		$logo_sizes = array(
			'logo_width_desktop'  => __( 'Desktop Width (px)', 'dr-organics-academy' ),
			'logo_height_desktop' => __( 'Desktop Max Height (px)', 'dr-organics-academy' ),
			'logo_width_laptop'   => __( 'Laptop Width (px)', 'dr-organics-academy' ),
			'logo_height_laptop'  => __( 'Laptop Max Height (px)', 'dr-organics-academy' ),
			'logo_width_mobile'   => __( 'Mobile Width (px)', 'dr-organics-academy' ),
			'logo_height_mobile'  => __( 'Mobile Max Height (px)', 'dr-organics-academy' ),
		);

		foreach ( $logo_sizes as $name => $label ) {
			add_settings_field(
				'doa_general_' . $name,
				$label,
				array( $this, 'render_text_field' ),
				self::PAGE_SLUG . '_general',
				'doa_section_logo_sizes',
				array(
					'label_for'   => 'doa_general_' . $name,
					'name'        => $name,
					'tab'         => 'general',
					'type'        => 'number',
					'min'         => '0',
					'step'        => '1',
					'description' => __( 'Use 0 height for automatic proportions.', 'dr-organics-academy' ),
				)
			);
		}
	}

	/**
	 * Register Branding tab fields.
	 */
	private function register_branding_fields() {
		add_settings_section(
			'doa_section_branding_identity',
			__( 'Academy Identity', 'dr-organics-academy' ),
			array( $this, 'render_section_branding_identity' ),
			self::PAGE_SLUG . '_branding'
		);

		add_settings_field(
			'doa_branding_academy_name',
			__( 'Academy Name', 'dr-organics-academy' ),
			array( $this, 'render_text_field' ),
			self::PAGE_SLUG . '_branding',
			'doa_section_branding_identity',
			array(
				'label_for'   => 'doa_branding_academy_name',
				'name'        => 'academy_name',
				'tab'         => 'branding',
				'description' => __( 'Shown in academy page headers and footers.', 'dr-organics-academy' ),
			)
		);

		add_settings_field(
			'doa_branding_logo',
			__( 'Academy Logo', 'dr-organics-academy' ),
			array( $this, 'render_media_field' ),
			self::PAGE_SLUG . '_branding',
			'doa_section_branding_identity',
			array(
				'label_for'   => 'doa_branding_logo',
				'name'        => 'logo',
				'tab'         => 'branding',
				'description' => __( 'Replaces the logo across all academy plugin pages.', 'dr-organics-academy' ),
			)
		);

		add_settings_field(
			'doa_branding_favicon',
			__( 'Favicon', 'dr-organics-academy' ),
			array( $this, 'render_media_field' ),
			self::PAGE_SLUG . '_branding',
			'doa_section_branding_identity',
			array(
				'label_for'   => 'doa_branding_favicon',
				'name'        => 'favicon',
				'tab'         => 'branding',
				'description' => __( 'Browser tab icon for academy pages. Use a square PNG or ICO image.', 'dr-organics-academy' ),
			)
		);

		add_settings_field(
			'doa_branding_google_font',
			__( 'Google Font', 'dr-organics-academy' ),
			array( $this, 'render_google_font_field' ),
			self::PAGE_SLUG . '_branding',
			'doa_section_branding_identity',
			array(
				'label_for' => 'doa_branding_google_font',
				'name'      => 'google_font',
				'tab'       => 'branding',
			)
		);

		add_settings_section(
			'doa_section_branding',
			__( 'Replace Color Code', 'dr-organics-academy' ),
			array( $this, 'render_section_branding' ),
			self::PAGE_SLUG . '_branding'
		);

		add_settings_field(
			'doa_branding_color_find',
			__( 'Find Color Code', 'dr-organics-academy' ),
			array( $this, 'render_branding_hex_field' ),
			self::PAGE_SLUG . '_branding',
			'doa_section_branding',
			array(
				'label_for'   => 'doa_branding_color_find',
				'name'        => 'color_find',
				'tab'         => 'branding',
				'placeholder' => '#0B3D2C',
				'storage'     => false,
				'description' => __( 'The color currently used in plugin templates and CSS files.', 'dr-organics-academy' ),
			)
		);

		add_settings_field(
			'doa_branding_color_replace',
			__( 'Replace With', 'dr-organics-academy' ),
			array( $this, 'render_branding_hex_field' ),
			self::PAGE_SLUG . '_branding',
			'doa_section_branding',
			array(
				'label_for'   => 'doa_branding_color_replace',
				'name'        => 'color_replace',
				'tab'         => 'branding',
				'placeholder' => '#2A7D2E',
				'storage'     => false,
				'description' => __( 'The new color code to apply across plugin files.', 'dr-organics-academy' ),
			)
		);

		add_settings_field(
			'doa_branding_color_actions',
			__( 'Replace Color', 'dr-organics-academy' ),
			array( $this, 'render_color_replace_actions_field' ),
			self::PAGE_SLUG . '_branding',
			'doa_section_branding',
			array(
				'label_for' => 'doa_branding_color_actions',
			)
		);

		add_settings_field(
			'doa_branding_color_history',
			__( 'Color Change History', 'dr-organics-academy' ),
			array( $this, 'render_color_replace_history_field' ),
			self::PAGE_SLUG . '_branding',
			'doa_section_branding',
			array(
				'label_for' => 'doa_branding_color_history',
			)
		);
	}

	/**
	 * Register Square integration fields.
	 */
	private function register_square_fields() {
		add_settings_section(
			'doa_section_api_square',
			'',
			array( $this, 'render_section_api_square' ),
			self::PAGE_SLUG . '_square'
		);

		add_settings_field(
			'doa_api_square_environment',
			__( 'Environment', 'dr-organics-academy' ),
			array( $this, 'render_select_field' ),
			self::PAGE_SLUG . '_square',
			'doa_section_api_square',
			array(
				'label_for' => 'doa_api_square_environment',
				'name'      => 'square_environment',
				'tab'       => 'api_keys',
				'options'   => array(
					'production' => __( 'Production', 'dr-organics-academy' ),
					'sandbox'    => __( 'Sandbox (testing)', 'dr-organics-academy' ),
				),
				'description' => __( 'Use Sandbox while testing, then switch to Production when you go live.', 'dr-organics-academy' ),
			)
		);

		add_settings_field(
			'doa_api_square_application_id',
			__( 'Application ID', 'dr-organics-academy' ),
			array( $this, 'render_text_field' ),
			self::PAGE_SLUG . '_square',
			'doa_section_api_square',
			array(
				'label_for'   => 'doa_api_square_application_id',
				'name'        => 'square_application_id',
				'tab'         => 'api_keys',
				'description' => __( 'Required for the checkout card form. Copy from Square Developer Dashboard → Applications → Credentials (Sandbox or Production must match Environment above).', 'dr-organics-academy' ),
			)
		);

		add_settings_field(
			'doa_api_square_access_token',
			__( 'Access Token', 'dr-organics-academy' ),
			array( $this, 'render_password_field' ),
			self::PAGE_SLUG . '_square',
			'doa_section_api_square',
			array(
				'label_for'   => 'doa_api_square_access_token',
				'name'        => 'square_api_key',
				'tab'         => 'api_keys',
				'description' => __( 'Server-side access token. Leave blank to keep the current token.', 'dr-organics-academy' ),
			)
		);

		add_settings_field(
			'doa_api_square_location_id',
			__( 'Location ID', 'dr-organics-academy' ),
			array( $this, 'render_text_field' ),
			self::PAGE_SLUG . '_square',
			'doa_section_api_square',
			array(
				'label_for'   => 'doa_api_square_location_id',
				'name'        => 'square_location_id',
				'tab'         => 'api_keys',
				'description' => __( 'Required for payments and subscriptions. Find it under Locations in the Square Dashboard.', 'dr-organics-academy' ),
			)
		);

		add_settings_field(
			'doa_api_square_webhook_url',
			__( 'Webhook URL', 'dr-organics-academy' ),
			array( $this, 'render_square_webhook_url_field' ),
			self::PAGE_SLUG . '_square',
			'doa_section_api_square',
			array(
				'label_for' => 'doa_api_square_webhook_url',
			)
		);

		add_settings_field(
			'doa_api_square_webhook_signature',
			__( 'Webhook Signature Key', 'dr-organics-academy' ),
			array( $this, 'render_password_field' ),
			self::PAGE_SLUG . '_square',
			'doa_section_api_square',
			array(
				'label_for'   => 'doa_api_square_webhook_signature',
				'name'        => 'square_webhook_signature_key',
				'tab'         => 'api_keys',
				'description' => __( 'Paste the signature key Square shows after you create the webhook. Leave blank to keep the current key.', 'dr-organics-academy' ),
			)
		);

		add_settings_field(
			'doa_api_square_connection',
			__( 'Connection', 'dr-organics-academy' ),
			array( $this, 'render_square_connection_field' ),
			self::PAGE_SLUG . '_square',
			'doa_section_api_square',
			array(
				'label_for' => 'doa_api_square_connection',
			)
		);
	}

	/**
	 * Register Bunny.net integration fields.
	 */
	private function register_bunny_fields() {
		add_settings_section(
			'doa_section_api_bunny',
			'',
			array( $this, 'render_section_api_bunny' ),
			self::PAGE_SLUG . '_bunny'
		);

		add_settings_field(
			'doa_api_bunny',
			__( 'API Key (Access Key)', 'dr-organics-academy' ),
			array( $this, 'render_password_field' ),
			self::PAGE_SLUG . '_bunny',
			'doa_section_api_bunny',
			array(
				'label_for'   => 'doa_api_bunny',
				'name'        => 'bunny_api_key',
				'tab'         => 'api_keys',
				'description' => __( 'From Bunny.net → Stream → your video library → API. Leave blank to keep the current key.', 'dr-organics-academy' ),
			)
		);

		add_settings_field(
			'doa_api_bunny_account',
			__( 'Account API Key (optional)', 'dr-organics-academy' ),
			array( $this, 'render_password_field' ),
			self::PAGE_SLUG . '_bunny',
			'doa_section_api_bunny',
			array(
				'label_for'   => 'doa_api_bunny_account',
				'name'        => 'bunny_account_api_key',
				'tab'         => 'api_keys',
				'description' => __( 'From Bunny.net → Account → API. Only needed to auto-register the webhook URL. If you paste the webhook URL in Bunny manually, you can leave this empty.', 'dr-organics-academy' ),
			)
		);

		add_settings_field(
			'doa_api_bunny_library',
			__( 'Video Library ID', 'dr-organics-academy' ),
			array( $this, 'render_text_field' ),
			self::PAGE_SLUG . '_bunny',
			'doa_section_api_bunny',
			array(
				'label_for'   => 'doa_api_bunny_library',
				'name'        => 'bunny_library_id',
				'tab'         => 'api_keys',
				'description' => __( 'Numeric library ID from Bunny Stream (required for uploads and embeds).', 'dr-organics-academy' ),
			)
		);

		add_settings_field(
			'doa_api_bunny_token',
			__( 'Token Security Key', 'dr-organics-academy' ),
			array( $this, 'render_password_field' ),
			self::PAGE_SLUG . '_bunny',
			'doa_section_api_bunny',
			array(
				'label_for'   => 'doa_api_bunny_token',
				'name'        => 'bunny_token_key',
				'tab'         => 'api_keys',
				'description' => __( 'Used to sign secure embed URLs. Leave blank to keep the current key.', 'dr-organics-academy' ),
			)
		);

		add_settings_field(
			'doa_api_bunny_cdn',
			__( 'CDN Hostname', 'dr-organics-academy' ),
			array( $this, 'render_text_field' ),
			self::PAGE_SLUG . '_bunny',
			'doa_section_api_bunny',
			array(
				'label_for'   => 'doa_api_bunny_cdn',
				'name'        => 'bunny_cdn_hostname',
				'tab'         => 'api_keys',
				'description' => __( 'Optional pull zone hostname for auto thumbnails (e.g. vz-xxxxx.b-cdn.net).', 'dr-organics-academy' ),
			)
		);

		add_settings_field(
			'doa_api_bunny_webhook_url',
			__( 'Webhook URL', 'dr-organics-academy' ),
			array( $this, 'render_bunny_webhook_url_field' ),
			self::PAGE_SLUG . '_bunny',
			'doa_section_api_bunny',
			array(
				'label_for' => 'doa_api_bunny_webhook_url',
			)
		);

		add_settings_field(
			'doa_api_bunny_readonly_key',
			__( 'Read-Only API Key', 'dr-organics-academy' ),
			array( $this, 'render_password_field' ),
			self::PAGE_SLUG . '_bunny',
			'doa_section_api_bunny',
			array(
				'label_for'   => 'doa_api_bunny_readonly_key',
				'name'        => 'bunny_readonly_api_key',
				'tab'         => 'api_keys',
				'description' => __( 'Used to verify webhook signatures. Paste from Bunny → Stream → your library → API, or it is filled automatically when Test Connection runs with an Account API Key.', 'dr-organics-academy' ),
			)
		);

		add_settings_field(
			'doa_api_bunny_connection',
			__( 'Connection Status', 'dr-organics-academy' ),
			array( $this, 'render_bunny_connection_field' ),
			self::PAGE_SLUG . '_bunny',
			'doa_section_api_bunny',
			array(
				'label_for' => 'doa_api_bunny_connection',
			)
		);
	}

	/**
	 * Register Email tab fields.
	 */
	private function register_email_fields() {
		add_settings_section(
			'doa_section_email_sender',
			__( 'Sender Details', 'dr-organics-academy' ),
			array( $this, 'render_section_email_sender' ),
			self::PAGE_SLUG . '_email'
		);

		add_settings_field(
			'doa_email_sender_name',
			__( 'Sender Name', 'dr-organics-academy' ),
			array( $this, 'render_text_field' ),
			self::PAGE_SLUG . '_email',
			'doa_section_email_sender',
			array(
				'label_for' => 'doa_email_sender_name',
				'name'      => 'sender_name',
				'tab'       => 'email',
			)
		);

		add_settings_field(
			'doa_email_sender_email',
			__( 'Sender Email', 'dr-organics-academy' ),
			array( $this, 'render_text_field' ),
			self::PAGE_SLUG . '_email',
			'doa_section_email_sender',
			array(
				'label_for'   => 'doa_email_sender_email',
				'name'        => 'sender_email',
				'tab'         => 'email',
				'type'        => 'email',
				'description' => __( 'The from address used for password reset, welcome, and notification emails.', 'dr-organics-academy' ),
			)
		);

		add_settings_section(
			'doa_section_email',
			__( 'Admin Notifications', 'dr-organics-academy' ),
			array( $this, 'render_section_email' ),
			self::PAGE_SLUG . '_email'
		);

		add_settings_field(
			'doa_email_admin_email',
			__( 'Admin Email', 'dr-organics-academy' ),
			array( $this, 'render_text_field' ),
			self::PAGE_SLUG . '_email',
			'doa_section_email',
			array(
				'label_for'   => 'doa_email_admin_email',
				'name'        => 'admin_email',
				'tab'         => 'email',
				'type'        => 'email',
				'description' => __( 'Receive alerts for new members, successful payments, failed payments, and other academy activity.', 'dr-organics-academy' ),
			)
		);
	}

	/**
	 * Register editable email template fields.
	 */
	private function register_email_template_fields() {
		add_settings_section(
			'doa_section_email_templates',
			__( 'Email Templates', 'dr-organics-academy' ),
			array( $this, 'render_section_email_templates' ),
			self::PAGE_SLUG . '_email'
		);

		foreach ( DOA_Email_Types::get_registry() as $key => $meta ) {
			add_settings_field(
				'doa_email_template_' . $key . '_enabled',
				$meta['label'],
				array( $this, 'render_template_enabled_field' ),
				self::PAGE_SLUG . '_email',
				'doa_section_email_templates',
				array(
					'template_key' => $key,
					'description'  => $meta['description'] ?? '',
				)
			);

			add_settings_field(
				'doa_email_template_' . $key . '_subject',
				__( 'Subject', 'dr-organics-academy' ),
				array( $this, 'render_template_subject_field' ),
				self::PAGE_SLUG . '_email',
				'doa_section_email_templates',
				array(
					'template_key' => $key,
				)
			);

			add_settings_field(
				'doa_email_template_' . $key . '_body',
				__( 'Body', 'dr-organics-academy' ),
				array( $this, 'render_template_body_field' ),
				self::PAGE_SLUG . '_email',
				'doa_section_email_templates',
				array(
					'template_key' => $key,
				)
			);
		}
	}

	/**
	 * Register Subscriptions tab fields.
	 */
	private function register_subscription_fields() {
		add_settings_section(
			'doa_section_subscriptions',
			__( 'Subscription Pricing', 'dr-organics-academy' ),
			array( $this, 'render_section_subscriptions' ),
			self::PAGE_SLUG . '_subscriptions'
		);

		add_settings_field(
			'doa_subscriptions_monthly_price',
			__( 'Monthly Price', 'dr-organics-academy' ),
			array( $this, 'render_text_field' ),
			self::PAGE_SLUG . '_subscriptions',
			'doa_section_subscriptions',
			array(
				'label_for'   => 'doa_subscriptions_monthly_price',
				'name'        => 'monthly_price',
				'tab'         => 'subscriptions',
				'type'        => 'number',
				'step'        => '0.01',
				'min'         => '0',
				'description' => __( 'Base monthly membership price.', 'dr-organics-academy' ),
			)
		);

		add_settings_field(
			'doa_subscriptions_currency',
			__( 'Currency', 'dr-organics-academy' ),
			array( $this, 'render_text_field' ),
			self::PAGE_SLUG . '_subscriptions',
			'doa_section_subscriptions',
			array(
				'label_for'   => 'doa_subscriptions_currency',
				'name'        => 'currency',
				'tab'         => 'subscriptions',
				'description' => __( 'ISO currency code, e.g. GBP or USD.', 'dr-organics-academy' ),
			)
		);

		add_settings_field(
			'doa_subscriptions_trial_days',
			__( 'Trial Days', 'dr-organics-academy' ),
			array( $this, 'render_text_field' ),
			self::PAGE_SLUG . '_subscriptions',
			'doa_section_subscriptions',
			array(
				'label_for'   => 'doa_subscriptions_trial_days',
				'name'        => 'trial_days',
				'tab'         => 'subscriptions',
				'type'        => 'number',
				'min'         => '0',
				'step'        => '1',
				'description' => __( 'Number of free trial days for new members.', 'dr-organics-academy' ),
			)
		);
	}

	/**
	 * Register Pages tab — member sidebar visibility toggles only.
	 */
	private function register_page_fields() {
		add_settings_section(
			'doa_section_member_sidebar',
			__( 'Member Dashboard Sidebar', 'dr-organics-academy' ),
			array( $this, 'render_section_member_sidebar' ),
			self::PAGE_SLUG . '_pages'
		);

		foreach ( DOA_Sidebar_Nav::get_member_items() as $key => $item ) {
			add_settings_field(
				'doa_member_sidebar_' . $key,
				$item['label'],
				array( $this, 'render_member_sidebar_toggle_field' ),
				self::PAGE_SLUG . '_pages',
				'doa_section_member_sidebar',
				array(
					'label_for'     => 'doa_member_sidebar_' . $key,
					'name'          => $key,
					'sidebar_label' => $item['label'],
					'description'   => $item['description'],
				)
			);
		}
	}

	/**
	 * Enqueue admin assets on the settings page only.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 */
	/**
	 * Enqueue sidebar submenu styles across wp-admin.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 */
	public function enqueue_admin_menu_assets( $hook_suffix ) {
		unset( $hook_suffix );

		$css_path = DOA_PLUGIN_DIR . 'admin/css/doa-admin-menu.css';
		$css_ver  = file_exists( $css_path ) ? (string) filemtime( $css_path ) : DOA_VERSION;

		wp_enqueue_style(
			'doa-admin-menu',
			DOA_PLUGIN_URL . 'admin/css/doa-admin-menu.css',
			array(),
			$css_ver
		);
	}

	public function enqueue_assets( $hook_suffix ) {
		if ( false === strpos( $hook_suffix, self::PAGE_SLUG ) ) {
			return;
		}

		$css_path = DOA_PLUGIN_DIR . 'admin/css/doa-admin-settings.css';
		$js_path  = DOA_PLUGIN_DIR . 'admin/js/doa-admin-settings.js';
		$css_ver  = file_exists( $css_path ) ? (string) filemtime( $css_path ) : DOA_VERSION;
		$js_ver   = file_exists( $js_path ) ? (string) filemtime( $js_path ) : DOA_VERSION;

		wp_enqueue_media();
		wp_enqueue_style(
			'doa-google-fonts-admin',
			'https://fonts.googleapis.com/css2?family=Inter:wght@400;600&family=Lato:wght@400;700&family=Open+Sans:wght@400;600&family=Poppins:wght@400;600&family=Roboto:wght@400;600&display=swap',
			array(),
			null
		);

		wp_enqueue_style(
			'doa-admin-settings',
			DOA_PLUGIN_URL . 'admin/css/doa-admin-settings.css',
			array( 'doa-google-fonts-admin' ),
			$css_ver
		);
		wp_enqueue_script(
			'doa-admin-settings',
			DOA_PLUGIN_URL . 'admin/js/doa-admin-settings.js',
			array( 'jquery' ),
			$js_ver,
			true
		);

		wp_localize_script(
			'doa-admin-settings',
			'doaAdminSettings',
			array(
				'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
				'brandingNonce' => wp_create_nonce( 'doa_branding_ajax' ),
				'webhookNonce'  => wp_create_nonce( 'doa_regenerate_square_webhook_token' ),
				'squareTestNonce'   => wp_create_nonce( 'doa_test_square_connection' ),
				'bunnyWebhookNonce' => wp_create_nonce( 'doa_regenerate_bunny_webhook_token' ),
				'bunnyTestNonce'    => wp_create_nonce( 'doa_test_bunny_connection' ),
				'clearCacheNonce'   => wp_create_nonce( 'doa_clear_cache' ),
				'strings'       => array(
					'copied'          => __( 'Copied!', 'dr-organics-academy' ),
					'copyFailed'      => __( 'Could not copy to clipboard.', 'dr-organics-academy' ),
					'webhookRegenerated' => __( 'Webhook URL regenerated. Update the URL in your Square dashboard.', 'dr-organics-academy' ),
					'webhookRegenerateFailed' => __( 'Could not regenerate webhook URL.', 'dr-organics-academy' ),
					'squareTesting'           => __( 'Testing Square connection...', 'dr-organics-academy' ),
					'squareTestFailed'        => __( 'Square connection failed.', 'dr-organics-academy' ),
					'bunnyWebhookRegenerated' => __( 'Bunny webhook URL regenerated. Run Test Connection again.', 'dr-organics-academy' ),
					'bunnyTesting'            => __( 'Testing Bunny.net connection...', 'dr-organics-academy' ),
					'bunnyTestFailed'         => __( 'Bunny.net connection failed.', 'dr-organics-academy' ),
					'cacheCleared'            => __( 'Cache cleared successfully.', 'dr-organics-academy' ),
					'cacheClearFailed'        => __( 'Could not clear cache. Please try again.', 'dr-organics-academy' ),
					'cacheClearing'           => __( 'Clearing cache...', 'dr-organics-academy' ),
					'scanning'        => __( 'Scanning files...', 'dr-organics-academy' ),
					'replacing'       => __( 'Replacing in %s...', 'dr-organics-academy' ),
					'done'            => __( 'Done! %d files updated.', 'dr-organics-academy' ),
					'invalidColor'    => __( 'Please enter valid hex color codes (example: #0B3D2C).', 'dr-organics-academy' ),
					'sameColor'       => __( 'Find Color Code and Replace With must be different.', 'dr-organics-academy' ),
					'replaceFailed'   => __( 'Color replacement failed. Please try again.', 'dr-organics-academy' ),
					'deleteConfirm'   => __( 'Delete this history record? File colors will not be reverted.', 'dr-organics-academy' ),
					'deleteSuccess'   => __( 'History entry deleted.', 'dr-organics-academy' ),
					'noHistory'       => __( 'No color changes yet. Use Replace Color to add your first entry.', 'dr-organics-academy' ),
					'fontPreviewText' => __( 'The quick brown fox jumps over the lazy dog.', 'dr-organics-academy' ),
				),
			)
		);
	}

	/**
	 * Render the settings page.
	 */
	public function render_settings_page() {
		if ( ! current_user_can( DOA_ADMIN_CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'dr-organics-academy' ) );
		}

		$active_tab = $this->get_active_tab();

		include DOA_PLUGIN_DIR . 'admin/views/settings-page.php';
	}

	/**
	 * Tab metadata for headers and navigation icons.
	 *
	 * @return array<string, array<string, string>>
	 */
	public function get_tab_meta() {
		return array(
			'general'       => array(
				'icon'        => 'dashboard',
				'title'       => __( 'Admin Dashboard', 'dr-organics-academy' ),
				'description' => __( 'Quick access to your academy admin area.', 'dr-organics-academy' ),
			),
			'square'        => array(
				'icon'        => 'money-alt',
				'title'       => __( 'Square Payments', 'dr-organics-academy' ),
				'description' => __( 'Connect Square for membership payments, subscriptions, and webhooks.', 'dr-organics-academy' ),
			),
			'bunny'         => array(
				'icon'        => 'video-alt3',
				'title'       => __( 'Bunny.net Video', 'dr-organics-academy' ),
				'description' => __( 'Connect Bunny.net Stream for video uploads and secure member playback.', 'dr-organics-academy' ),
			),
			'email'         => array(
				'icon'        => 'email-alt',
				'title'       => __( 'Email Settings', 'dr-organics-academy' ),
				'description' => __( 'Sender details, admin alerts, and email templates.', 'dr-organics-academy' ),
			),
			'subscriptions' => array(
				'icon'        => 'money-alt',
				'title'       => __( 'Subscriptions', 'dr-organics-academy' ),
				'description' => __( 'Monthly pricing, currency, and trial settings.', 'dr-organics-academy' ),
			),
			'pages'         => array(
				'icon'        => 'admin-page',
				'title'       => __( 'Member Sidebar Pages', 'dr-organics-academy' ),
				'description' => __( 'Show or hide links in the member dashboard sidebar. Admin dashboard is not affected.', 'dr-organics-academy' ),
			),
		);
	}

	/**
	 * Show feedback after saving branding color changes.
	 */
	public function render_branding_admin_notice() {
		if ( ! current_user_can( DOA_ADMIN_CAPABILITY ) ) {
			return;
		}

		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( ! $this->is_settings_admin_page( $page ) || ! isset( $_GET['settings-updated'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		echo '<div class="notice notice-success is-dismissible"><p>' .
			esc_html__( 'Branding settings saved.', 'dr-organics-academy' ) .
			'</p></div>';
	}

	/**
	 * Get the active settings tab from the query string.
	 *
	 * @return string
	 */
	public function get_active_tab() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$tab  = $this->get_tab_from_page_slug( $page );

		if ( null === $tab ) {
			$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}

		if ( 'api_keys' === $tab ) {
			$tab = 'square';
		}

		if ( ! isset( $this->tabs[ $tab ] ) ) {
			$tab = 'general';
		}

		return $tab;
	}

	/**
	 * Whether the tab is an integration settings tab.
	 *
	 * @param string $tab Tab key.
	 * @return bool
	 */
	public function is_integration_tab( $tab ) {
		return in_array( $tab, array( 'square', 'bunny' ), true );
	}

	/**
	 * Get tab definitions.
	 *
	 * @return array<string, string>
	 */
	public function get_tabs() {
		return $this->tabs;
	}

	/**
	 * Get a setting value for field rendering.
	 *
	 * @param string $tab  Settings tab key.
	 * @param string $name Field name.
	 * @return mixed
	 */
	private function get_field_value( $tab, $name ) {
		$settings = doa_get_settings();

		return $settings[ $tab ][ $name ] ?? '';
	}

	/**
	 * Build the input name for a nested settings field.
	 *
	 * @param string $tab  Settings tab key.
	 * @param string $name Field name.
	 * @return string
	 */
	private function field_name( $tab, $name ) {
		return DOA_OPTION_SETTINGS . '[' . $tab . '][' . $name . ']';
	}

	/**
	 * General section description.
	 */
	public function render_section_general() {
		echo '<p>' . esc_html__( 'Configure the academy site name and the logo shown on plugin pages only.', 'dr-organics-academy' ) . '</p>';
	}

	/**
	 * Logo size section description.
	 */
	public function render_section_logo_sizes() {
		echo '<p>' . esc_html__( 'Control logo dimensions for desktop, laptop, and mobile academy pages.', 'dr-organics-academy' ) . '</p>';
	}

	/**
	 * Branding section description.
	 */
	public function render_section_branding() {
		echo '<p>' . esc_html__( 'Replace a color code across all plugin PHP templates, HTML templates, CSS, and JS files. Click Replace Color to run the scan — no page reload required.', 'dr-organics-academy' ) . '</p>';
	}

	/**
	 * Academy identity section description.
	 */
	public function render_section_branding_identity() {
		echo '<p>' . esc_html__( 'Configure the academy name, logo, favicon, and typography shown on plugin pages.', 'dr-organics-academy' ) . '</p>';
	}

	/**
	 * Render Google Font selector with live preview.
	 *
	 * @param array<string, mixed> $args Field arguments.
	 */
	public function render_google_font_field( $args ) {
		$tab    = $args['tab'];
		$name   = $args['name'];
		$value  = (string) $this->get_field_value( $tab, $name );
		$fonts  = DOA_Branding_Replacer::get_google_fonts();
		$select = $this->field_name( $tab, $name );

		if ( ! isset( $fonts[ $value ] ) ) {
			$value = 'Roboto';
		}
		?>
		<select id="<?php echo esc_attr( $args['label_for'] ); ?>" name="<?php echo esc_attr( $select ); ?>" class="doa-google-font-select">
			<?php foreach ( $fonts as $font_key => $font_label ) : ?>
				<option value="<?php echo esc_attr( $font_key ); ?>" <?php selected( $value, $font_key ); ?>>
					<?php echo esc_html( $font_label ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<div class="doa-font-preview" data-font="<?php echo esc_attr( $value ); ?>" style="font-family:'<?php echo esc_attr( $value ); ?>', sans-serif;">
			<?php esc_html_e( 'The quick brown fox jumps over the lazy dog.', 'dr-organics-academy' ); ?>
		</div>
		<?php
	}

	/**
	 * Render replace button and progress UI.
	 *
	 * @param array<string, mixed> $args Field arguments.
	 */
	public function render_color_replace_actions_field( $args ) {
		?>
		<div class="doa-color-replace-actions">
			<button type="button" class="button button-primary" id="doa-replace-color-btn">
				<?php esc_html_e( 'Replace Color', 'dr-organics-academy' ); ?>
			</button>
			<p class="description"><?php esc_html_e( 'Scans plugin files and replaces the old color with the new one. Previous replacements stay in place.', 'dr-organics-academy' ); ?></p>
			<div id="doa-color-replace-progress" class="doa-color-replace-progress" hidden>
				<div class="doa-progress-bar" aria-hidden="true">
					<div class="doa-progress-fill"></div>
				</div>
				<p class="doa-progress-status"></p>
			</div>
			<p class="doa-color-replace-error notice notice-error" hidden></p>
		</div>
		<?php
	}

	/**
	 * Square API section description.
	 */
	public function render_section_api_square() {
		echo '<p class="doa-section-intro">' . esc_html__( 'Add your Square credentials, then run Test Connection to confirm payments will work. Paste the webhook URL in your Square dashboard so subscription events sync automatically.', 'dr-organics-academy' ) . '</p>';
	}

	/**
	 * Bunny.net API section description.
	 */
	public function render_section_api_bunny() {
		echo '<p class="doa-section-intro">' . esc_html__( 'Add your Bunny.net Stream credentials, then run Test Connection to register the webhook. Bunny will notify your site when videos finish encoding so uploads work reliably.', 'dr-organics-academy' ) . '</p>';
	}

	/**
	 * Render the auto-generated Square webhook URL with copy/regenerate actions.
	 *
	 * @param array<string, mixed> $args Field arguments.
	 */
	public function render_square_webhook_url_field( $args ) {
		unset( $args );
		$url = DOA_Square::get_webhook_url();

		?>
		<div class="doa-webhook-url-field">
			<input
				type="text"
				readonly
				class="regular-text code doa-copy-target"
				id="doa-square-webhook-url"
				value="<?php echo esc_attr( $url ); ?>"
			>
			<button type="button" class="button button-secondary doa-copy-button" data-copy-target="doa-square-webhook-url">
				<?php esc_html_e( 'Copy URL', 'dr-organics-academy' ); ?>
			</button>
			<button type="button" class="button button-secondary" id="doa-regenerate-webhook-token">
				<?php esc_html_e( 'Regenerate URL', 'dr-organics-academy' ); ?>
			</button>
		</div>
		<p class="description">
			<?php esc_html_e( 'Paste this URL in Square Developer Dashboard → Webhooks → Add subscription.', 'dr-organics-academy' ); ?>
		</p>
		<p class="description">
			<strong><?php esc_html_e( 'Recommended events:', 'dr-organics-academy' ); ?></strong>
			<?php esc_html_e( 'subscription.created, subscription.updated, invoice.payment_made, invoice.payment_failed, payment.completed', 'dr-organics-academy' ); ?>
		</p>
		<?php
	}

	/**
	 * Render Square connection status and test button.
	 *
	 * @param array<string, mixed> $args Field arguments.
	 */
	public function render_square_connection_field( $args ) {
		unset( $args );

		$verified = DOA_Square::is_connection_verified();
		$message  = DOA_Square::get_connection_message();
		$state    = $verified ? 'is-success' : ( '' !== $message ? 'is-error' : 'is-pending' );

		?>
		<div id="doa-square-connection-status" class="doa-connection-status <?php echo esc_attr( $state ); ?>">
			<p class="doa-connection-status-text">
				<?php
				if ( $verified ) {
					esc_html_e( 'Connected — Square API is working.', 'dr-organics-academy' );
				} elseif ( '' !== $message ) {
					echo esc_html( $message );
				} else {
					esc_html_e( 'Enter your access token and location ID above, then click Test Connection.', 'dr-organics-academy' );
				}
				?>
			</p>
			<ul id="doa-square-connection-checks" class="doa-connection-checks" hidden></ul>
		</div>
		<p class="description">
			<?php esc_html_e( 'Test Connection checks the values currently entered in this form (not only saved settings). On success, credentials are saved automatically.', 'dr-organics-academy' ); ?>
		</p>
		<p>
			<button type="button" class="button button-primary" id="doa-test-square-connection">
				<?php esc_html_e( 'Test Connection', 'dr-organics-academy' ); ?>
			</button>
			<span id="doa-square-connection-spinner" class="spinner" style="float:none;margin:0 0 0 8px;" hidden></span>
		</p>
		<?php
		self::print_square_connection_inline_script();
	}

	/**
	 * Inline Square test handlers so buttons work even if cached JS is stale.
	 */
	private static function print_square_connection_inline_script() {
		static $printed = false;

		if ( $printed ) {
			return;
		}

		$printed = true;

		if ( ! wp_script_is( 'doa-admin-settings', 'enqueued' ) ) {
			wp_enqueue_script(
				'doa-admin-settings',
				DOA_PLUGIN_URL . 'admin/js/doa-admin-settings.js',
				array( 'jquery' ),
				file_exists( DOA_PLUGIN_DIR . 'admin/js/doa-admin-settings.js' )
					? (string) filemtime( DOA_PLUGIN_DIR . 'admin/js/doa-admin-settings.js' )
					: DOA_VERSION,
				true
			);
		}

		wp_add_inline_script(
			'doa-admin-settings',
			'(function($){' .
				'function doaUpdateSquareStatus(success,message,checks){' .
					'if(typeof window.updateSquareConnectionStatus==="function"){window.updateSquareConnectionStatus(success,message,checks);return;}' .
					'var $status=$("#doa-square-connection-status");' .
					'var $text=$status.find(".doa-connection-status-text");' .
					'var $checks=$("#doa-square-connection-checks");' .
					'$status.removeClass("is-success is-error is-pending");' .
					'if(success){$status.addClass("is-success");}else if(message){$status.addClass("is-error");}else{$status.addClass("is-pending");}' .
					'if(message){$text.text(message);}' .
					'$checks.empty();' .
					'if(checks&&typeof checks==="object"){' .
						'Object.keys(checks).forEach(function(key){' .
							'var item=checks[key];' .
							'if(!item){return;}' .
							'$checks.append($("<li>").toggleClass("is-ok",!!item.ok).toggleClass("is-fail",!item.ok).text(item.message||""));' .
						'});' .
						'$checks.prop("hidden",false);' .
					'}else{' .
						'$checks.prop("hidden",true);' .
					'}' .
				'}' .
				'$(document).on("click","#doa-test-square-connection",function(e){' .
					'e.preventDefault();' .
					'var cfg=window.doaAdminSettings||{};' .
					'if(!cfg.ajaxUrl||!cfg.squareTestNonce){window.alert("Settings script did not load. Please hard refresh this page (Ctrl+Shift+R) and try again.");return;}' .
					'var $btn=$(this),$spin=$("#doa-square-connection-spinner");' .
					'$btn.prop("disabled",true);' .
					'$spin.addClass("is-active").prop("hidden",false);' .
					'doaUpdateSquareStatus(false,cfg.strings&&cfg.strings.squareTesting?cfg.strings.squareTesting:"Testing Square connection...");' .
					'$.post(cfg.ajaxUrl,{' .
						'action:"doa_test_square_connection",' .
						'nonce:cfg.squareTestNonce,' .
						'square_environment:$("#doa_api_square_environment").val()||"",' .
						'square_application_id:$("#doa_api_square_application_id").val()||"",' .
						'square_api_key:$("#doa_api_square_access_token").val()||"",' .
						'square_location_id:$("#doa_api_square_location_id").val()||"",' .
						'square_webhook_signature_key:$("#doa_api_square_webhook_signature").val()||""' .
					'})' .
						'.done(function(response){' .
							'var data=response&&response.data?response.data:{};' .
							'doaUpdateSquareStatus(true,data.message||"Connected.",data.checks||null);' .
						'})' .
						'.fail(function(xhr){' .
							'var data=xhr.responseJSON&&xhr.responseJSON.data?xhr.responseJSON.data:{};' .
							'doaUpdateSquareStatus(false,data.message||(cfg.strings&&cfg.strings.squareTestFailed?cfg.strings.squareTestFailed:"Square connection failed."),data.checks||null);' .
						'})' .
						'.always(function(){' .
							'$btn.prop("disabled",false);' .
							'$spin.removeClass("is-active").prop("hidden",true);' .
						'});' .
				'});' .
			'})(jQuery);',
			'after'
		);
	}

	/**
	 * Render the auto-generated Bunny webhook URL with copy/regenerate actions.
	 *
	 * @param array<string, mixed> $args Field arguments.
	 */
	public function render_bunny_webhook_url_field( $args ) {
		unset( $args );
		$url = DOA_Bunny::get_webhook_url();

		?>
		<div class="doa-webhook-url-field">
			<textarea
				readonly
				rows="2"
				class="large-text code doa-copy-target doa-webhook-url-input"
				id="doa-bunny-webhook-url"
			><?php echo esc_textarea( $url ); ?></textarea>
			<button type="button" class="button button-secondary doa-copy-button" data-copy-target="doa-bunny-webhook-url">
				<?php esc_html_e( 'Copy URL', 'dr-organics-academy' ); ?>
			</button>
			<button type="button" class="button button-secondary" id="doa-regenerate-bunny-webhook-token">
				<?php esc_html_e( 'Regenerate URL', 'dr-organics-academy' ); ?>
			</button>
		</div>
		<p class="description">
			<?php esc_html_e( 'Paste this URL in Bunny.net → Stream → your video library → API → Webhook URL, or click Test Connection to save it automatically.', 'dr-organics-academy' ); ?>
		</p>
		<?php
	}

	/**
	 * Render Bunny connection status and test button.
	 *
	 * @param array<string, mixed> $args Field arguments.
	 */
	public function render_bunny_connection_field( $args ) {
		unset( $args );

		$verified = DOA_Bunny::is_connection_verified();
		$message  = DOA_Bunny::get_connection_message();
		$state    = $verified ? 'is-success' : ( '' !== $message ? 'is-error' : 'is-pending' );

		?>
		<div id="doa-bunny-connection-status" class="doa-connection-status <?php echo esc_attr( $state ); ?>">
			<p class="doa-connection-status-text">
				<?php
				if ( $verified ) {
					esc_html_e( 'Connected — Bunny.net Stream API is working.', 'dr-organics-academy' );
				} elseif ( '' !== $message ) {
					echo esc_html( $message );
				} else {
					esc_html_e( 'Enter your API key and library ID above, then click Test Connection.', 'dr-organics-academy' );
				}
				?>
			</p>
			<ul id="doa-bunny-connection-checks" class="doa-connection-checks" hidden></ul>
		</div>
		<p class="description">
			<?php esc_html_e( 'Test Connection checks the values currently entered in this form (not only saved settings). On success, credentials are saved automatically.', 'dr-organics-academy' ); ?>
		</p>
		<p>
			<button type="button" class="button button-primary" id="doa-test-bunny-connection">
				<?php esc_html_e( 'Test Connection', 'dr-organics-academy' ); ?>
			</button>
			<span id="doa-bunny-connection-spinner" class="spinner" style="float:none;margin:0 0 0 8px;" hidden></span>
		</p>
		<?php
		self::print_bunny_connection_inline_script();
	}

	/**
	 * Inline Bunny test/regenerate handlers so buttons work even if cached JS is stale.
	 */
	private static function print_bunny_connection_inline_script() {
		static $printed = false;

		if ( $printed ) {
			return;
		}

		$printed = true;

		if ( ! wp_script_is( 'doa-admin-settings', 'enqueued' ) ) {
			wp_enqueue_script(
				'doa-admin-settings',
				DOA_PLUGIN_URL . 'admin/js/doa-admin-settings.js',
				array( 'jquery' ),
				file_exists( DOA_PLUGIN_DIR . 'admin/js/doa-admin-settings.js' )
					? (string) filemtime( DOA_PLUGIN_DIR . 'admin/js/doa-admin-settings.js' )
					: DOA_VERSION,
				true
			);
		}

		wp_add_inline_script(
			'doa-admin-settings',
			'(function($){' .
				'function doaUpdateBunnyStatus(success,message,checks){' .
					'if(typeof window.updateBunnyConnectionStatus==="function"){window.updateBunnyConnectionStatus(success,message,checks);return;}' .
					'var $status=$("#doa-bunny-connection-status");' .
					'var $text=$status.find(".doa-connection-status-text");' .
					'var $checks=$("#doa-bunny-connection-checks");' .
					'$status.removeClass("is-success is-error is-pending");' .
					'if(success){$status.addClass("is-success");}else if(message){$status.addClass("is-error");}else{$status.addClass("is-pending");}' .
					'if(message){$text.text(message);}' .
					'$checks.empty();' .
					'if(checks&&typeof checks==="object"){' .
						'Object.keys(checks).forEach(function(key){' .
							'var item=checks[key];' .
							'if(!item){return;}' .
							'$checks.append($("<li>").toggleClass("is-ok",!!item.ok).toggleClass("is-fail",!item.ok).text(item.message||""));' .
						'});' .
						'$checks.prop("hidden",false);' .
					'}else{' .
						'$checks.prop("hidden",true);' .
					'}' .
				'}' .
				'$(document).on("click","#doa-test-bunny-connection",function(e){' .
					'e.preventDefault();' .
					'var cfg=window.doaAdminSettings||{};' .
					'if(!cfg.ajaxUrl||!cfg.bunnyTestNonce){window.alert("Settings script did not load. Please hard refresh this page (Ctrl+Shift+R) and try again.");return;}' .
					'var $btn=$(this),$spin=$("#doa-bunny-connection-spinner");' .
					'$btn.prop("disabled",true);' .
					'$spin.addClass("is-active").prop("hidden",false);' .
					'doaUpdateBunnyStatus(false,cfg.strings&&cfg.strings.bunnyTesting?cfg.strings.bunnyTesting:"Testing Bunny.net connection...");' .
					'$.post(cfg.ajaxUrl,{' .
						'action:"doa_test_bunny_connection",' .
						'nonce:cfg.bunnyTestNonce,' .
						'bunny_api_key:$("#doa_api_bunny").val()||"",' .
						'bunny_account_api_key:$("#doa_api_bunny_account").val()||"",' .
						'bunny_library_id:$("#doa_api_bunny_library").val()||"",' .
						'bunny_token_key:$("#doa_api_bunny_token").val()||"",' .
						'bunny_cdn_hostname:$("#doa_api_bunny_cdn").val()||""' .
					'})' .
						'.done(function(response){' .
							'var data=response&&response.data?response.data:{};' .
							'doaUpdateBunnyStatus(true,data.message||"Connected.",data.checks||null);' .
						'})' .
						'.fail(function(xhr){' .
							'var data=xhr.responseJSON&&xhr.responseJSON.data?xhr.responseJSON.data:{};' .
							'doaUpdateBunnyStatus(false,data.message||(cfg.strings&&cfg.strings.bunnyTestFailed?cfg.strings.bunnyTestFailed:"Bunny.net connection failed."),data.checks||null);' .
						'})' .
						'.always(function(){' .
							'$btn.prop("disabled",false);' .
							'$spin.removeClass("is-active").prop("hidden",true);' .
						'});' .
				'});' .
			'})(jQuery);',
			'after'
		);
	}

	/**
	 * Regenerate the Bunny webhook URL token (admin AJAX).
	 */
	public function ajax_regenerate_bunny_webhook_token() {
		if ( ! current_user_can( DOA_ADMIN_CAPABILITY ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'You do not have permission to perform this action.', 'dr-organics-academy' ),
				),
				403
			);
		}

		check_ajax_referer( 'doa_regenerate_bunny_webhook_token', 'nonce' );

		$url = DOA_Bunny::regenerate_webhook_token();
		DOA_Bunny::save_connection_status( false, __( 'Webhook URL changed — run Test Connection again.', 'dr-organics-academy' ) );

		wp_send_json_success(
			array(
				'url'     => $url,
				'message' => __( 'Webhook URL regenerated. Run Test Connection or update Bunny dashboard.', 'dr-organics-academy' ),
			)
		);
	}

	/**
	 * Test Bunny.net API access and webhook registration.
	 */
	public function ajax_test_bunny_connection() {
		if ( ! current_user_can( DOA_ADMIN_CAPABILITY ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'You do not have permission to perform this action.', 'dr-organics-academy' ),
				),
				403
			);
		}

		check_ajax_referer( 'doa_test_bunny_connection', 'nonce' );

		$result = DOA_Bunny::test_connection( self::get_bunny_test_overrides_from_request() );

		if ( $result['success'] ) {
			wp_send_json_success( $result );
		}

		wp_send_json_error( $result, 400 );
	}

	/**
	 * Clear all DOA plugin transients and runtime caches.
	 */
	public function ajax_clear_cache() {
		if ( ! current_user_can( DOA_ADMIN_CAPABILITY ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'You do not have permission to perform this action.', 'dr-organics-academy' ),
				),
				403
			);
		}

		check_ajax_referer( 'doa_clear_cache', 'nonce' );

		doa_clear_all_cache();

		wp_send_json_success(
			array(
				'message' => __( 'Cache cleared successfully.', 'dr-organics-academy' ),
			)
		);
	}

	/**
	 * Show admin notices on the settings screen.
	 */
	public function render_settings_admin_notices() {
		if ( ! current_user_can( DOA_ADMIN_CAPABILITY ) ) {
			return;
		}

		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( ! $this->is_settings_admin_page( $page ) ) {
			return;
		}

		if ( isset( $_GET['doa_cache_cleared'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="notice notice-success is-dismissible"><p>' .
				esc_html__( 'Cache cleared successfully.', 'dr-organics-academy' ) .
				'</p></div>';
		}

		if ( isset( $_GET['settings-updated'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="notice notice-success is-dismissible"><p>' .
				esc_html__( 'Settings saved. Plugin cache has been refreshed.', 'dr-organics-academy' ) .
				'</p></div>';
		}
	}

	/**
	 * Read Bunny credentials submitted with the connection test request.
	 *
	 * @return array<string, string>
	 */
	private static function get_bunny_test_overrides_from_request() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in caller.
		return array(
			'bunny_api_key'         => isset( $_POST['bunny_api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['bunny_api_key'] ) ) : '',
			'bunny_account_api_key' => isset( $_POST['bunny_account_api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['bunny_account_api_key'] ) ) : '',
			'bunny_library_id'      => isset( $_POST['bunny_library_id'] ) ? sanitize_text_field( wp_unslash( $_POST['bunny_library_id'] ) ) : '',
			// Always present so a successful test can clear a bad saved account key when the field is left empty.
			'bunny_token_key'    => isset( $_POST['bunny_token_key'] ) ? sanitize_text_field( wp_unslash( $_POST['bunny_token_key'] ) ) : '',
			'bunny_cdn_hostname' => isset( $_POST['bunny_cdn_hostname'] ) ? sanitize_text_field( wp_unslash( $_POST['bunny_cdn_hostname'] ) ) : '',
		);
	}

	/**
	 * Regenerate the Square webhook URL token (admin AJAX).
	 */
	public function ajax_regenerate_square_webhook_token() {
		if ( ! current_user_can( DOA_ADMIN_CAPABILITY ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'You do not have permission to perform this action.', 'dr-organics-academy' ),
				),
				403
			);
		}

		check_ajax_referer( 'doa_regenerate_square_webhook_token', 'nonce' );

		$url = DOA_Square::regenerate_webhook_token();
		DOA_Square::save_connection_status( false, __( 'Webhook URL changed — run Test Connection again.', 'dr-organics-academy' ) );

		wp_send_json_success(
			array(
				'url'     => $url,
				'message' => __( 'Webhook URL regenerated. Update the URL in your Square dashboard.', 'dr-organics-academy' ),
			)
		);
	}

	/**
	 * Test Square API access with submitted credentials.
	 */
	public function ajax_test_square_connection() {
		if ( ! current_user_can( DOA_ADMIN_CAPABILITY ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'You do not have permission to perform this action.', 'dr-organics-academy' ),
				),
				403
			);
		}

		check_ajax_referer( 'doa_test_square_connection', 'nonce' );

		$result = DOA_Square::test_connection( self::get_square_test_overrides_from_request() );

		if ( $result['success'] ) {
			wp_send_json_success( $result );
		}

		wp_send_json_error( $result, 400 );
	}

	/**
	 * Read Square credentials submitted with the connection test request.
	 *
	 * @return array<string, string>
	 */
	private static function get_square_test_overrides_from_request() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in caller.
		return array(
			'square_environment'           => isset( $_POST['square_environment'] ) ? sanitize_key( wp_unslash( $_POST['square_environment'] ) ) : '',
			'square_application_id'        => isset( $_POST['square_application_id'] ) ? sanitize_text_field( wp_unslash( $_POST['square_application_id'] ) ) : '',
			'square_api_key'               => isset( $_POST['square_api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['square_api_key'] ) ) : '',
			'square_location_id'           => isset( $_POST['square_location_id'] ) ? sanitize_text_field( wp_unslash( $_POST['square_location_id'] ) ) : '',
			'square_webhook_signature_key' => isset( $_POST['square_webhook_signature_key'] ) ? sanitize_text_field( wp_unslash( $_POST['square_webhook_signature_key'] ) ) : '',
		);
	}

	/**
	 * Sender details section description.
	 */
	public function render_section_email_sender() {
		echo '<p>' . esc_html__( 'Set the name and email address used when the academy sends automated messages.', 'dr-organics-academy' ) . '</p>';
	}

	/**
	 * Email section description.
	 */
	public function render_section_email() {
		echo '<p>' . esc_html__( 'Set the email address that should receive admin alerts from the academy.', 'dr-organics-academy' ) . '</p>';
	}

	/**
	 * Email templates section description.
	 */
	public function render_section_email_templates() {
		echo '<p>' . esc_html__( 'Customize subject lines and message content for each automated email.', 'dr-organics-academy' ) . '</p>';
		echo '<p><code>' . esc_html( DOA_Email_Types::get_placeholder_help() ) . '</code></p>';
	}

	/**
	 * Render template enabled checkbox.
	 *
	 * @param array<string, mixed> $args Field args.
	 */
	public function render_template_enabled_field( $args ) {
		$key     = $args['template_key'];
		$enabled = (int) $this->get_template_value( $key, 'enabled', 1 );
		$name    = $this->field_name( 'email', 'templates' ) . '[' . esc_attr( $key ) . '][enabled]';

		printf(
			'<label class="doa-settings-checkbox"><input type="checkbox" class="doa-settings-checkbox-input" name="%1$s" value="1" %2$s /> %3$s</label>',
			esc_attr( $name ),
			checked( 1, $enabled, false ),
			esc_html__( 'Enabled', 'dr-organics-academy' )
		);

		if ( ! empty( $args['description'] ) ) {
			echo '<p class="description">' . esc_html( $args['description'] ) . '</p>';
		}
	}

	/**
	 * Render template subject field.
	 *
	 * @param array<string, mixed> $args Field args.
	 */
	public function render_template_subject_field( $args ) {
		$key   = $args['template_key'];
		$value = $this->get_template_value( $key, 'subject', '' );
		$name  = $this->field_name( 'email', 'templates' ) . '[' . esc_attr( $key ) . '][subject]';

		printf(
			'<input type="text" class="regular-text" name="%1$s" value="%2$s" />',
			esc_attr( $name ),
			esc_attr( $value )
		);
	}

	/**
	 * Render template body field.
	 *
	 * @param array<string, mixed> $args Field args.
	 */
	public function render_template_body_field( $args ) {
		$key   = $args['template_key'];
		$value = $this->get_template_value( $key, 'body', '' );
		$name  = $this->field_name( 'email', 'templates' ) . '[' . esc_attr( $key ) . '][body]';

		printf(
			'<textarea class="large-text" rows="8" name="%1$s">%2$s</textarea>',
			esc_attr( $name ),
			esc_textarea( $value )
		);
		echo '<p class="description">' . esc_html__( 'Use plain text only — do not paste HTML code here. Links and line breaks are formatted automatically in the sent email.', 'dr-organics-academy' ) . '</p>';
	}

	/**
	 * Get a saved email template field value.
	 *
	 * @param string $template_key Template key.
	 * @param string $field        Field name.
	 * @param mixed  $default      Default value.
	 * @return mixed
	 */
	private function get_template_value( $template_key, $field, $default = '' ) {
		$templates = $this->get_field_value( 'email', 'templates' );

		if ( ! is_array( $templates ) ) {
			$templates = array();
		}

		$defaults = DOA_Email_Types::get_default_templates();
		$template = wp_parse_args( $templates[ $template_key ] ?? array(), $defaults[ $template_key ] ?? array() );

		return $template[ $field ] ?? $default;
	}

	/**
	 * Subscriptions section description.
	 */
	public function render_section_subscriptions() {
		echo '<p>' . esc_html__( 'Set membership pricing and trial period defaults.', 'dr-organics-academy' ) . '</p>';
	}

	/**
	 * Render a text or number input field.
	 *
	 * @param array<string, mixed> $args Field arguments.
	 */
	public function render_text_field( $args ) {
		$tab   = $args['tab'];
		$name  = $args['name'];
		$value = $this->get_field_value( $tab, $name );
		$type  = $args['type'] ?? 'text';
		$step  = $args['step'] ?? '';
		$min   = $args['min'] ?? '';

		printf(
			'<input type="%1$s" id="%2$s" name="%3$s" value="%4$s" class="regular-text"%5$s%6$s />',
			esc_attr( $type ),
			esc_attr( $args['label_for'] ),
			esc_attr( $this->field_name( $tab, $name ) ),
			esc_attr( (string) $value ),
			$step ? ' step="' . esc_attr( $step ) . '"' : '',
			$min ? ' min="' . esc_attr( $min ) . '"' : ''
		);

		$this->render_field_description( $args );
	}

	/**
	 * Render a password input field.
	 *
	 * @param array<string, mixed> $args Field arguments.
	 */
	public function render_password_field( $args ) {
		$tab       = $args['tab'];
		$name      = $args['name'];
		$saved     = (string) $this->get_field_value( $tab, $name );
		$has_saved = '' !== $saved;

		echo '<div class="doa-secret-field">';

		printf(
			'<input type="password" id="%1$s" name="%2$s" value="" class="regular-text" autocomplete="new-password" placeholder="%3$s" />',
			esc_attr( $args['label_for'] ),
			esc_attr( $this->field_name( $tab, $name ) ),
			$has_saved
				? esc_attr__( 'Enter a new key only if you want to replace the saved one', 'dr-organics-academy' )
				: esc_attr__( 'Paste your API key here', 'dr-organics-academy' )
		);

		if ( $has_saved ) {
			echo '<p class="doa-secret-saved"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span> ';
			esc_html_e( 'Key saved securely. Leave this field empty when saving — your current key will be kept.', 'dr-organics-academy' );
			echo '</p>';
		}

		echo '</div>';

		$this->render_field_description( $args );
	}

	/**
	 * Render a select field.
	 *
	 * @param array<string, mixed> $args Field arguments.
	 */
	public function render_select_field( $args ) {
		$tab     = $args['tab'];
		$name    = $args['name'];
		$value   = (string) $this->get_field_value( $tab, $name );
		$options = $args['options'] ?? array();

		printf(
			'<select id="%1$s" name="%2$s" class="doa-settings-select">',
			esc_attr( $args['label_for'] ),
			esc_attr( $this->field_name( $tab, $name ) )
		);

		foreach ( $options as $option_value => $option_label ) {
			printf(
				'<option value="%1$s" %2$s>%3$s</option>',
				esc_attr( (string) $option_value ),
				selected( $value, (string) $option_value, false ),
				esc_html( $option_label )
			);
		}

		echo '</select>';

		$this->render_field_description( $args );
	}

	/**
	 * Render a branding hex color field with synced picker preview.
	 *
	 * @param array<string, mixed> $args Field arguments.
	 */
	public function render_branding_hex_field( $args ) {
		$tab         = $args['tab'];
		$name        = $args['name'];
		$value       = '';
		$placeholder = $args['placeholder'] ?? '#000000';
		$picker_val  = $this->normalize_hex_for_picker( $value, $placeholder );
		$swatch_val  = $placeholder;
		$save_field  = ! isset( $args['storage'] ) || false !== $args['storage'];
		?>
		<div class="doa-hex-color-field" data-placeholder="<?php echo esc_attr( $placeholder ); ?>">
			<input
				type="color"
				class="doa-color-picker doa-hex-color-picker"
				data-target="<?php echo esc_attr( $args['label_for'] ); ?>"
				value="<?php echo esc_attr( $picker_val ); ?>"
				title="<?php esc_attr_e( 'Pick a color', 'dr-organics-academy' ); ?>"
			/>
			<input
				type="text"
				id="<?php echo esc_attr( $args['label_for'] ); ?>"
				<?php if ( $save_field ) : ?>
					name="<?php echo esc_attr( $this->field_name( $tab, $name ) ); ?>"
				<?php endif; ?>
				value="<?php echo esc_attr( $value ); ?>"
				class="regular-text doa-hex-color-input"
				placeholder="<?php echo esc_attr( $placeholder ); ?>"
				maxlength="7"
				autocomplete="off"
			/>
			<span class="doa-hex-color-swatch" style="background-color: <?php echo esc_attr( $swatch_val ); ?>;"></span>
		</div>
		<?php
		$this->render_field_description( $args );
	}

	/**
	 * Normalize a hex value for HTML color inputs.
	 *
	 * @param string $value       Current field value.
	 * @param string $placeholder Fallback color.
	 * @return string
	 */
	private function normalize_hex_for_picker( $value, $placeholder ) {
		$value = trim( (string) $value );

		if ( '' === $value ) {
			return $this->expand_short_hex( $placeholder );
		}

		if ( '#' !== $value[0] ) {
			$value = '#' . $value;
		}

		$sanitized = sanitize_hex_color( $value );

		return $sanitized ? $this->expand_short_hex( $sanitized ) : $this->expand_short_hex( $placeholder );
	}

	/**
	 * Expand 3-digit hex colors to 6-digit values for color inputs.
	 *
	 * @param string $color Hex color.
	 * @return string
	 */
	private function expand_short_hex( $color ) {
		$color = strtolower( ltrim( trim( (string) $color ), '#' ) );

		if ( 3 === strlen( $color ) ) {
			$color = $color[0] . $color[0] . $color[1] . $color[1] . $color[2] . $color[2];
		}

		return '#' . $color;
	}

	/**
	 * Render a color picker field.
	 *
	 * @param array<string, mixed> $args Field arguments.
	 */
	public function render_color_field( $args ) {
		$tab   = $args['tab'];
		$name  = $args['name'];
		$value = $this->get_field_value( $tab, $name );

		printf(
			'<input type="color" id="%1$s" name="%2$s" value="%3$s" class="doa-color-picker" />',
			esc_attr( $args['label_for'] ),
			esc_attr( $this->field_name( $tab, $name ) ),
			esc_attr( (string) $value )
		);

		$this->render_field_description( $args );
	}

	/**
	 * Render the color replacement history table.
	 *
	 * @param array<string, mixed> $args Field arguments.
	 */
	public function render_color_replace_history_field( $args ) {
		$history = DOA_Branding_Replacer::get_history();
		?>
		<div id="doa-color-history-wrap">
			<?php $this->render_color_history_table( $history ); ?>
		</div>
		<?php
	}

	/**
	 * Render the color history table markup.
	 *
	 * @param array<int, array<string, mixed>> $history History rows.
	 */
	public function render_color_history_table( $history ) {
		if ( empty( $history ) ) {
			echo '<p class="description doa-color-history-empty">' . esc_html__( 'No color changes yet. Use Replace Color to add your first entry.', 'dr-organics-academy' ) . '</p>';
			return;
		}
		?>
		<table class="widefat striped doa-color-history-table">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Old Color', 'dr-organics-academy' ); ?></th>
					<th scope="col"><?php esc_html_e( 'New Color', 'dr-organics-academy' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Files Affected', 'dr-organics-academy' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Date & Time', 'dr-organics-academy' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Action', 'dr-organics-academy' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php for ( $index = count( $history ) - 1; $index >= 0; $index-- ) : ?>
					<?php
					$entry      = $history[ $index ];
					$date_label = ! empty( $entry['date'] )
						? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $entry['date'] ) )
						: '—';
					?>
					<tr data-entry-id="<?php echo esc_attr( $entry['id'] ); ?>">
						<td>
							<input type="color" class="doa-history-color-preview" value="<?php echo esc_attr( $this->expand_short_hex( $entry['find'] ) ); ?>" disabled />
							<code><?php echo esc_html( strtoupper( $entry['find'] ) ); ?></code>
						</td>
						<td>
							<input type="color" class="doa-history-color-preview" value="<?php echo esc_attr( $this->expand_short_hex( $entry['replace'] ) ); ?>" disabled />
							<code><?php echo esc_html( strtoupper( $entry['replace'] ) ); ?></code>
						</td>
						<td><?php echo esc_html( (string) absint( $entry['files_count'] ) ); ?></td>
						<td><?php echo esc_html( $date_label ); ?></td>
						<td>
							<button type="button" class="button button-link-delete doa-delete-history-entry" data-entry-id="<?php echo esc_attr( $entry['id'] ); ?>">
								<?php esc_html_e( 'Delete', 'dr-organics-academy' ); ?>
							</button>
						</td>
					</tr>
				<?php endfor; ?>
			</tbody>
		</table>
		<p class="description"><?php esc_html_e( 'Deleting a row removes the history record only. File colors are not reverted.', 'dr-organics-academy' ); ?></p>
		<?php
	}

	/**
	 * Render a media upload field.
	 *
	 * @param array<string, mixed> $args Field arguments.
	 */
	public function render_media_field( $args ) {
		$tab            = $args['tab'];
		$name           = $args['name'];
		$attachment_id  = absint( $this->get_field_value( $tab, $name ) );
		$preview_url    = $attachment_id ? wp_get_attachment_image_url( $attachment_id, 'medium' ) : '';
		$field_id       = $args['label_for'];
		$input_name     = $this->field_name( $tab, $name );
		$has_preview    = (bool) $preview_url;
		$preview_class  = $has_preview ? 'doa-media-preview is-visible' : 'doa-media-preview';
		$preview_style  = $has_preview ? '' : ' style="display:none;"';
		?>
		<div class="doa-media-field" data-field="<?php echo esc_attr( $field_id ); ?>">
			<input
				type="hidden"
				id="<?php echo esc_attr( $field_id ); ?>"
				name="<?php echo esc_attr( $input_name ); ?>"
				value="<?php echo esc_attr( (string) $attachment_id ); ?>"
				class="doa-media-input"
			/>
			<div class="<?php echo esc_attr( $preview_class ); ?>"<?php echo $preview_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
				<?php if ( $preview_url ) : ?>
					<img src="<?php echo esc_url( $preview_url ); ?>" alt="" />
				<?php endif; ?>
			</div>
			<p class="doa-media-actions">
				<button type="button" class="button doa-media-upload" data-target="<?php echo esc_attr( $field_id ); ?>">
					<?php esc_html_e( 'Upload', 'dr-organics-academy' ); ?>
				</button>
				<button type="button" class="button doa-media-remove" data-target="<?php echo esc_attr( $field_id ); ?>">
					<?php esc_html_e( 'Remove', 'dr-organics-academy' ); ?>
				</button>
			</p>
		</div>
		<?php
		$this->render_field_description( $args );
	}

	/**
	 * Member sidebar section description.
	 */
	public function render_section_member_sidebar() {
		echo '<p class="doa-member-sidebar-intro">' .
			esc_html__( 'Control which pages appear in the member dashboard sidebar. Log out always stays visible. Admin dashboard sidebar is not changed here.', 'dr-organics-academy' ) .
			'</p>';
	}

	/**
	 * Render a member sidebar visibility toggle.
	 *
	 * @param array<string, mixed> $args Field arguments.
	 */
	public function render_member_sidebar_toggle_field( $args ) {
		$tab   = 'member_sidebar';
		$name  = $args['name'];
		$value = (int) $this->get_field_value( $tab, $name, 1 );
		$label = $args['sidebar_label'] ?? $name;
		?>
		<div class="doa-sidebar-toggle-row">
			<div class="doa-sidebar-toggle-copy">
				<strong><?php echo esc_html( $label ); ?></strong>
				<?php if ( ! empty( $args['description'] ) ) : ?>
					<span><?php echo esc_html( $args['description'] ); ?></span>
				<?php endif; ?>
			</div>
			<input
				type="hidden"
				name="<?php echo esc_attr( $this->field_name( $tab, $name ) ); ?>"
				value="0"
			>
			<label class="doa-toggle-switch" for="<?php echo esc_attr( $args['label_for'] ); ?>">
				<input
					type="checkbox"
					id="<?php echo esc_attr( $args['label_for'] ); ?>"
					name="<?php echo esc_attr( $this->field_name( $tab, $name ) ); ?>"
					value="1"
					<?php checked( $value, 1 ); ?>
				>
				<span class="doa-toggle-slider" aria-hidden="true"></span>
				<span class="screen-reader-text"><?php echo esc_html( $label ); ?></span>
			</label>
		</div>
		<?php
	}

	/**
	 * Render a page dropdown field.
	 *
	 * @param array<string, mixed> $args Field arguments.
	 */
	public function render_page_field( $args ) {
		$tab   = $args['tab'];
		$name  = $args['name'];
		$value = absint( $this->get_field_value( $tab, $name ) );

		if ( ! $value ) {
			$page_ids = get_option( DOA_OPTION_PAGE_IDS, array() );
			if ( is_array( $page_ids ) && ! empty( $page_ids[ $name ] ) ) {
				$value = absint( $page_ids[ $name ] );
			}
		}

		wp_dropdown_pages(
			array(
				'name'              => $this->field_name( $tab, $name ),
				'id'                => $args['label_for'],
				'selected'          => $value,
				'show_option_none'  => __( '— Select —', 'dr-organics-academy' ),
				'option_none_value' => '0',
			)
		);

		$this->render_field_description( $args );
	}

	/**
	 * Output optional field description.
	 *
	 * @param array<string, mixed> $args Field arguments.
	 */
	private function render_field_description( $args ) {
		if ( empty( $args['description'] ) ) {
			return;
		}

		printf(
			'<p class="description">%s</p>',
			esc_html( $args['description'] )
		);
	}
}
