<?php
/**
 * Site navigation: the site's name and menu across the top of every page.
 *
 * CONTEXT: a server-rendered block, `ucf-theme/site-navigation`, placed by parts/header.html.
 * It reads the menu at a location on each request, so a menu change reaches every page.
 * SPEC: Main-Site-Theme's and UCF-WordPress-Theme's header nav (template-parts/nav.php):
 * a filled bar, or a shade over a page that opens with a full-image Hero (src/scss/_site-navigation.scss).
 *
 * WHY core's wp_nav_menu() and its walker write the list: the menu filters
 * (`nav_menu_css_class`, `nav_menu_link_attributes`, …) then run, as they do on every other
 * UCF theme, and core keeps the current page (`aria-current`), each item's target and XFN
 * `rel`, and address escaping. UPSTREAM: core no longer adds `noopener` to a new-tab link;
 * browsers apply it to `target="_blank"` themselves. The theme adds only its own classes,
 * through those same filters. FIX: this block first built the list from
 * wp_get_nav_menu_items(), and no plugin or site filter could reach it (theme issue #6).
 *
 * WHY not core's Navigation block: tried, and set aside. Choosing its menu saves a copy of the
 * header part, so theme releases stop reaching that site's header; its fallback picks the
 * newest menu, not `header-menu`; and its markup cannot move to the component library.
 *
 * @package ucf-wordpress-block-theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // No direct access.
}

/**
 * The menu locations a site navigation can read, slug => label.
 *
 * WHY `header-menu`: the old themes' slug, so a site switching themes keeps its menu.
 * A template that needs its own menu adds a row here and sets the block's `location`.
 *
 * @return array<string, string> Locations.
 */
function ucf_theme_site_navigation_locations() {
	return array(
		'header-menu' => __( 'Header Menu', 'ucf-wordpress-block-theme' ),
	);
}

/**
 * Register the menu locations.
 * UPSTREAM: registering one also turns on Appearance → Menus in a block theme.
 *
 * @return void
 */
function ucf_theme_register_site_navigation_locations() {
	register_nav_menus( ucf_theme_site_navigation_locations() );
}
add_action( 'after_setup_theme', 'ucf_theme_register_site_navigation_locations' );

/**
 * Whether wp_nav_menu() is writing this block's list.
 *
 * WHY a flag of our own: wp_nav_menu() passes any extra argument through to its filters, and
 * a theme location alone would also match a widget or a plugin showing the same menu.
 *
 * @param mixed $args wp_nav_menu()'s arguments, as its filters receive them.
 * @return bool Whether they are this block's.
 */
function ucf_theme_is_site_navigation_menu( $args ) {
	return is_object( $args ) && ! empty( $args->ucf_site_nav );
}

/**
 * Add the theme's class to each of the block's menu items: `__item` on the bar,
 * `__subitem` in a dropdown.
 *
 * WHY the call to action is not here: it is the menu's own CSS class, `is-cta`, which core
 * already writes on the item. An editor sets it on any top-level link under Appearance →
 * Menus (CSS Classes, in Screen Options), or removes it, and the stylesheet does the rest.
 *
 * @param string[] $classes   The item's classes.
 * @param object   $menu_item The menu item.
 * @param mixed    $args      wp_nav_menu()'s arguments.
 * @param int      $depth     0 on the bar, 1 in a dropdown.
 * @return string[] Its classes.
 */
function ucf_theme_site_navigation_item_classes( $classes, $menu_item, $args, $depth = 0 ) {
	if ( ucf_theme_is_site_navigation_menu( $args ) ) {
		$classes[] = 0 === (int) $depth ? 'ucf-site-nav__item' : 'ucf-site-nav__subitem';
	}

	return $classes;
}
add_filter( 'nav_menu_css_class', 'ucf_theme_site_navigation_item_classes', 10, 4 );

/**
 * Add the theme's class to each of the block's menu links, keeping any class a filter gave it:
 * `__link` on the bar, `__sublink` in a dropdown.
 *
 * @param array<string, string> $atts      The link's attributes.
 * @param object                $menu_item The menu item.
 * @param mixed                 $args      wp_nav_menu()'s arguments.
 * @param int                   $depth     0 on the bar, 1 in a dropdown.
 * @return array<string, string> Its attributes.
 */
function ucf_theme_site_navigation_link_attributes( $atts, $menu_item, $args, $depth = 0 ) {
	if ( ucf_theme_is_site_navigation_menu( $args ) ) {
		$class         = 0 === (int) $depth ? 'ucf-site-nav__link' : 'ucf-site-nav__sublink';
		$atts['class'] = trim( ( $atts['class'] ?? '' ) . ' ' . $class );
	}

	return $atts;
}
add_filter( 'nav_menu_link_attributes', 'ucf_theme_site_navigation_link_attributes', 10, 4 );

/**
 * Add the theme's class to the block's dropdown lists, beside core's `sub-menu`.
 *
 * @param string[] $classes The list's classes.
 * @param mixed    $args    wp_nav_menu()'s arguments.
 * @return string[] Its classes.
 */
function ucf_theme_site_navigation_submenu_classes( $classes, $args ) {
	if ( ucf_theme_is_site_navigation_menu( $args ) ) {
		$classes[] = 'ucf-site-nav__submenu';
	}

	return $classes;
}
add_filter( 'nav_menu_submenu_css_class', 'ucf_theme_site_navigation_submenu_classes', 10, 2 );

/**
 * Give the block's dropdown lists their list role.
 *
 * FIX: Safari drops a list's semantics under `list-style: none`, as on the bar's own list.
 * UPSTREAM: the filter is WordPress 6.3's; before it the dropdown is only a plain `ul`.
 *
 * @param array<string, string> $atts The list's attributes.
 * @param mixed                 $args wp_nav_menu()'s arguments.
 * @return array<string, string> Its attributes.
 */
function ucf_theme_site_navigation_submenu_attributes( $atts, $args ) {
	if ( ucf_theme_is_site_navigation_menu( $args ) ) {
		$atts['role'] = 'list';
	}

	return $atts;
}
add_filter( 'nav_menu_submenu_attributes', 'ucf_theme_site_navigation_submenu_attributes', 10, 2 );

/**
 * The list of the menu at a location, written by core.
 *
 * SPEC: UCF-WordPress-Theme's and its child themes' `depth` 2: a dropdown under a top-level
 * link. Main-Site-Theme shows one level, which a menu with no children still gives.
 * src/js/frontend/site-navigation.js turns each parent into the dropdown's button.
 *
 * @param string $location A menu location's slug.
 * @param string $id       The list's id, for the button's `aria-controls`.
 * @return string The list's HTML, or '' with no menu or no items.
 */
function ucf_theme_site_navigation_menu( $location, $id ) {
	$menu = wp_nav_menu(
		array(
			'theme_location' => $location,
			'container'      => false,
			'menu_id'        => $id,
			'menu_class'     => 'ucf-site-nav__list',
			// FIX: Safari drops the list's semantics under `list-style: none`.
			'items_wrap'     => '<ul id="%1$s" class="%2$s" role="list">%3$s</ul>',
			'depth'          => 2,
			// WHY: with no menu at the location, show none, not core's list of every page.
			'fallback_cb'    => false,
			'echo'           => false,
			'ucf_site_nav'   => true,
		)
	);

	return is_string( $menu ) ? $menu : '';
}

/**
 * The navigation's HTML.
 *
 * WHY the button is in the HTML, hidden: its text is translated here; the front-end script
 * (src/js/frontend/site-navigation.js) only shows it and wires it up.
 *
 * @param string                                $menu The list's HTML, from ucf_theme_site_navigation_menu(), or ''.
 * @param array{name: string, url: string}|null $site The site's name and home, or null to leave it out.
 * @param string                                $id   The list's id, for the button's `aria-controls`.
 * @return string The HTML, or '' with nothing to show.
 */
function ucf_theme_site_navigation_markup( $menu, $site, $id ) {
	if ( '' === $menu && null === $site ) {
		return '';
	}

	$html = '<nav class="ucf-site-nav" aria-label="' . esc_attr__( 'Site', 'ucf-wordpress-block-theme' ) . '">';

	if ( null !== $site ) {
		$html .= '<a class="ucf-site-nav__name" href="' . esc_url( $site['url'] ) . '">'
			. esc_html( $site['name'] ) . '</a>';
	}

	if ( '' !== $menu ) {
		// SPEC: Athena's `.navbar-toggler`: its text, then the bars.
		$html .= '<button class="ucf-site-nav__toggle" type="button" aria-controls="' . esc_attr( $id )
			. '" aria-expanded="false" hidden><span class="ucf-site-nav__toggle-text">'
			. esc_html__( 'Navigation', 'ucf-wordpress-block-theme' )
			. '</span><span class="ucf-site-nav__toggle-icon" aria-hidden="true"></span></button>'
			. $menu;
	}

	return $html . '</nav>';
}

/**
 * Render the block.
 *
 * @param array{location?: string, showSiteName?: bool} $attributes The block's attributes.
 * @return string The HTML.
 */
function ucf_theme_render_site_navigation( $attributes ) {
	$site = empty( $attributes['showSiteName'] )
		? null
		: array(
			'name' => get_bloginfo( 'name' ),
			'url'  => home_url( '/' ),
		);
	$id   = wp_unique_id( 'ucf-site-nav-' );

	return ucf_theme_site_navigation_markup(
		ucf_theme_site_navigation_menu( $attributes['location'] ?? 'header-menu', $id ),
		$site,
		$id
	);
}

/**
 * Register the block. Its editor preview is src/js/editor/data-blocks.js.
 *
 * @return void
 */
function ucf_theme_register_site_navigation_block() {
	register_block_type(
		'ucf-theme/site-navigation',
		array(
			'api_version'     => 3,
			'title'           => __( 'Site Navigation', 'ucf-wordpress-block-theme' ),
			'description'     => __( 'The site’s menu across the top of the page, from Appearance → Menus.', 'ucf-wordpress-block-theme' ),
			'category'        => 'theme',
			'icon'            => 'menu',
			'attributes'      => array(
				'location'     => array(
					'type'    => 'string',
					'enum'    => array_keys( ucf_theme_site_navigation_locations() ),
					'default' => 'header-menu',
				),
				// SPEC: UCF-WordPress-Theme's `navbar-brand`: the site's name, linking home.
				'showSiteName' => array(
					'type'    => 'boolean',
					'default' => false,
				),
			),
			'supports'        => array( 'html' => false ),
			'render_callback' => 'ucf_theme_render_site_navigation',
		)
	);
}
add_action( 'init', 'ucf_theme_register_site_navigation_block' );
