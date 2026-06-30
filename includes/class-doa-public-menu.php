<?php
/**
 * Control how academy pages appear in public site menus.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Public_Menu
 */
class DOA_Public_Menu {

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_filter( 'wp_get_nav_menu_items', array( __CLASS__, 'filter_menu_items' ), 20, 3 );
		add_filter( 'wp_nav_menu_objects', array( __CLASS__, 'filter_menu_objects' ), 20, 2 );
		add_filter( 'wp_nav_menu_items', array( __CLASS__, 'append_client_auth_links' ), 20, 2 );
		add_filter( 'wp_list_pages_excludes', array( __CLASS__, 'exclude_pages_from_list' ) );
		add_filter( 'get_pages', array( __CLASS__, 'filter_get_pages' ), 20, 2 );
		add_filter( 'wp_page_menu_args', array( __CLASS__, 'filter_page_menu_args' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'exclude_academy_pages_from_queries' ) );
		add_filter( 'render_block', array( __CLASS__, 'filter_navigation_block' ), 20, 2 );
	}

	/**
	 * Remove academy pages from theme menus (login/logout added separately).
	 *
	 * @param array    $items Menu items.
	 * @param WP_Term  $menu  Menu object.
	 * @param stdClass $args  Menu args.
	 * @return array
	 */
	public static function filter_menu_items( $items, $menu, $args ) {
		if ( is_admin() || empty( $items ) ) {
			return $items;
		}

		$filtered = array();

		foreach ( $items as $item ) {
			if ( self::is_academy_menu_item( $item ) ) {
				continue;
			}

			$filtered[] = $item;
		}

		return $filtered;
	}

	/**
	 * Append Login or Log Out links for clients on the public site menu.
	 *
	 * @param string   $items HTML list items.
	 * @param stdClass $args  Menu args.
	 * @return string
	 */
	public static function append_client_auth_links( $items, $args ) {
		if ( is_admin() ) {
			return $items;
		}

		if ( ! self::should_append_auth_links( $args ) ) {
			return $items;
		}

		if ( is_user_logged_in() ) {
			$items .= self::build_logout_menu_item();
		} else {
			$items .= self::build_login_menu_item();
		}

		return $items;
	}

	/**
	 * Exclude academy pages from automatic wp_list_pages() output.
	 *
	 * @param array<int> $exclude Page IDs to exclude.
	 * @return array<int>
	 */
	public static function exclude_pages_from_list( $exclude ) {
		return array_values(
			array_unique(
				array_merge(
					array_map( 'absint', (array) $exclude ),
					self::get_excluded_page_ids()
				)
			)
		);
	}

	/**
	 * Remove academy pages from get_pages() results on the public site.
	 *
	 * @param WP_Post[]            $pages Page objects.
	 * @param array<string, mixed> $args  Query args.
	 * @return WP_Post[]
	 */
	public static function filter_get_pages( $pages, $args ) {
		if ( is_admin() || empty( $pages ) ) {
			return $pages;
		}

		$exclude_ids = array_flip( self::get_excluded_page_ids() );

		return array_values(
			array_filter(
				$pages,
				static function ( $page ) use ( $exclude_ids ) {
					return ! isset( $exclude_ids[ (int) $page->ID ] );
				}
			)
		);
	}

	/**
	 * Exclude academy pages from wp_page_menu() output.
	 *
	 * @param array<string, mixed> $args Menu args.
	 * @return array<string, mixed>
	 */
	public static function filter_page_menu_args( $args ) {
		$current = array_filter(
			array_map(
				'absint',
				explode( ',', (string) ( $args['exclude'] ?? '' ) )
			)
		);

		$args['exclude'] = implode(
			',',
			array_unique(
				array_merge( $current, self::get_excluded_page_ids() )
			)
		);

		return $args;
	}

	/**
	 * Exclude academy pages from secondary page queries (navigation blocks, etc.).
	 *
	 * @param WP_Query $query Query object.
	 */
	public static function exclude_academy_pages_from_queries( $query ) {
		if ( is_admin() || ! $query instanceof WP_Query ) {
			return;
		}

		if ( $query->is_main_query() && $query->is_page() ) {
			return;
		}

		$post_type = $query->get( 'post_type' );

		if ( 'page' !== $post_type && ( ! is_array( $post_type ) || ! in_array( 'page', $post_type, true ) ) ) {
			return;
		}

		$exclude = array_unique(
			array_merge(
				array_map( 'absint', (array) $query->get( 'post__not_in' ) ),
				self::get_excluded_page_ids()
			)
		);

		$query->set( 'post__not_in', $exclude );
	}

	/**
	 * Strip academy page links from block-based navigation output.
	 *
	 * @param string $block_content Rendered block HTML.
	 * @param array  $block         Block data.
	 * @return string
	 */
	public static function filter_navigation_block( $block_content, $block ) {
		if ( is_admin() || empty( $block['blockName'] ) ) {
			return $block_content;
		}

		if ( ! in_array( $block['blockName'], array( 'core/navigation', 'core/page-list' ), true ) ) {
			return $block_content;
		}

		$exclude_ids = self::get_excluded_page_ids();

		foreach ( $exclude_ids as $page_id ) {
			$permalink = get_permalink( $page_id );

			if ( ! $permalink ) {
				continue;
			}

			$escaped_url = preg_quote( $permalink, '/' );
			$block_content = preg_replace(
				'/<li[^>]*>\s*<a[^>]*href=["\']' . $escaped_url . '["\'][^>]*>.*?<\/a>\s*<\/li>/is',
				'',
				$block_content
			);
		}

		return $block_content;
	}

	/**
	 * Remove academy pages from registered nav menus (object pass).
	 *
	 * @param WP_Post[] $items Menu items.
	 * @param stdClass  $args  Menu args.
	 * @return WP_Post[]
	 */
	public static function filter_menu_objects( $items, $args ) {
		if ( is_admin() || empty( $items ) ) {
			return $items;
		}

		$filtered = array();

		foreach ( $items as $item ) {
			if ( self::is_academy_menu_item( $item ) ) {
				continue;
			}

			$filtered[] = $item;
		}

		return $filtered;
	}

	/**
	 * Academy page IDs that must never appear in public menus.
	 *
	 * @return int[]
	 */
	private static function get_excluded_page_ids() {
		return array_values(
			array_filter(
				array_map( 'absint', doa_get_page_ids() )
			)
		);
	}

	/**
	 * Whether a menu item points to an academy plugin page.
	 *
	 * @param WP_Post $item Menu item.
	 * @return bool
	 */
	private static function is_academy_menu_item( $item ) {
		if ( 'post_type' !== $item->type || 'page' !== $item->object ) {
			return false;
		}

		$object_id = (int) $item->object_id;

		if ( in_array( $object_id, self::get_excluded_page_ids(), true ) ) {
			return true;
		}

		return (bool) get_post_meta( $object_id, DOA_META_ACADEMY_PAGE, true );
	}

	/**
	 * Decide which theme menu locations should receive auth links.
	 *
	 * @param stdClass $args Menu args.
	 * @return bool
	 */
	private static function should_append_auth_links( $args ) {
		if ( doa_is_academy_page() ) {
			return false;
		}

		$locations = array( 'primary', 'main', 'header', 'top', 'menu-1', 'menu-primary' );

		if ( ! empty( $args->theme_location ) ) {
			return in_array( $args->theme_location, $locations, true );
		}

		return true;
	}

	/**
	 * Build login menu item markup.
	 *
	 * @return string
	 */
	private static function build_login_menu_item() {
		return sprintf(
			'<li class="menu-item menu-item-type-custom doa-menu-login"><a href="%1$s">%2$s</a></li>',
			esc_url( doa_page_url( 'login' ) ),
			esc_html__( 'Login', 'dr-organics-academy' )
		);
	}

	/**
	 * Build logout menu item markup.
	 *
	 * @return string
	 */
	private static function build_logout_menu_item() {
		return sprintf(
			'<li class="menu-item menu-item-type-custom doa-menu-logout"><a href="%1$s">%2$s</a></li>',
			esc_url( wp_logout_url( doa_page_url( 'login' ) ) ),
			esc_html__( 'Log Out', 'dr-organics-academy' )
		);
	}
}
