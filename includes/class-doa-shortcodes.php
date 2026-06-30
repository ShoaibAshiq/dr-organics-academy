<?php
/**
 * Shortcode registration.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Shortcodes
 */
class DOA_Shortcodes {

	/**
	 * Register all shortcodes.
	 */
	public function doa_init() {
		foreach ( DOA_Pages_Registry::doa_get_pages() as $page ) {
			add_shortcode(
				$page['shortcode'],
				function () use ( $page ) {
					return DOA_Template::doa_render( $page['template'] );
				}
			);
		}
	}
}
