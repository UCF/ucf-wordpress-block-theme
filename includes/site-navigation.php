<?php
/**
 * Site navigation: the site's name and menu across the top of every page.
 *
 * CONTEXT: a server-rendered block, `ucf-theme/site-navigation`, placed by parts/header.html.
 * It reads the menu at a location on each request, so a menu change reaches every page.
 * SPEC: Main-Site-Theme's and UCF-WordPress-Theme's header nav (template-parts/nav.php):
 * a filled bar, or a shade over a page that opens with a full-image Hero (src/scss/_site-navigation.scss).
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
 * Whether a menu item is the page being shown.
 *
 * WHY only a page or post item: an archive's queried ID is a term's, which can equal a page's.
 *
 * @param object $item A menu item, from wp_get_nav_menu_items().
 * @return bool Whether it is current.
 */
function ucf_theme_site_navigation_is_current( $item ) {
	return 'post_type' === ( $item->type ?? '' )
		&& is_singular()
		&& (int) ( $item->object_id ?? 0 ) === (int) get_queried_object_id();
}

/**
 * The top-level links of the menu at a location, in order.
 *
 * @param string $location A menu location's slug.
 * @return array<int, array{label: string, href: string, current: bool, target: string, rel: string}> Its links.
 */
function ucf_theme_site_navigation_links( $location ) {
	$locations = get_nav_menu_locations();

	if ( empty( $locations[ $location ] ) ) {
		return array();
	}

	$links = array();

	foreach ( (array) wp_get_nav_menu_items( $locations[ $location ] ) as $item ) {
		// SPEC: the old themes' menu shows one level (`depth` 1).
		if ( 0 === (int) $item->menu_item_parent ) {
			$links[] = array(
				'label'   => wp_strip_all_tags( $item->title ),
				'href'    => (string) $item->url,
				'current' => ucf_theme_site_navigation_is_current( $item ),
				// FIX: the menu's "Open link in a new tab" and "Link Relationship (XFN)" were
				// dropped here, so a new-tab item opened in the same tab.
				'target'  => (string) ( $item->target ?? '' ),
				'rel'     => (string) ( $item->xfn ?? '' ),
			);
		}
	}

	return $links;
}

/**
 * Whether an address can be linked: relative, or http(s), mailto or tel.
 *
 * FIX: a menu's custom link can hold any text; `javascript:` must not reach an href.
 *
 * @param string $href An address.
 * @return bool Whether it is linked.
 */
function ucf_theme_site_navigation_is_linkable( $href ) {
	$bare = preg_replace( '/[\x00-\x20]/', '', $href );

	if ( '' === $bare ) {
		return false;
	}

	return ! preg_match( '/^([a-z][a-z\d+.-]*):/i', $bare, $scheme )
		|| (bool) preg_match( '/^(?:https?|mailto|tel)$/i', $scheme[1] );
}

/**
 * The navigation's HTML.
 *
 * WHY the button is in the HTML, hidden: its text is translated here; the front-end script
 * (src/js/frontend/site-navigation.js) only shows it and wires it up.
 *
 * @param array<int, array{label: string, href: string, current?: bool, target?: string, rel?: string}> $links The links, in order; the last is the call to action.
 * @param array{name: string, url: string}|null                                                         $site  The site's name and home, or null to leave it out.
 * @param string                                                                                        $id    The list's id, for the button's `aria-controls`.
 * @return string The HTML, or '' with nothing to show.
 */
function ucf_theme_site_navigation_markup( $links, $site, $id ) {
	$items = '';

	foreach ( $links as $link ) {
		if ( '' === trim( $link['label'] ) || ! ucf_theme_site_navigation_is_linkable( $link['href'] ) ) {
			continue;
		}

		$target = trim( $link['target'] ?? '' );
		$rel    = trim( $link['rel'] ?? '' );

		// UPSTREAM: core's menu walker (Walker_Nav_Menu) adds `noopener` to a new-tab item with
		// no relationship of its own; matched so a menu reads the same under either.
		if ( '_blank' === $target && '' === $rel ) {
			$rel = 'noopener';
		}

		// A11Y: `aria-current` names the page being shown; the stylesheet gives it its tab.
		$items .= '<li class="ucf-site-nav__item"><a class="ucf-site-nav__link" href="'
			. esc_url( $link['href'] ) . '"'
			. ( '' === $target ? '' : ' target="' . esc_attr( $target ) . '"' )
			. ( '' === $rel ? '' : ' rel="' . esc_attr( $rel ) . '"' )
			. ( empty( $link['current'] ) ? '' : ' aria-current="page"' ) . '>'
			. esc_html( $link['label'] ) . '</a></li>';
	}

	if ( '' === $items && null === $site ) {
		return '';
	}

	$html = '<nav class="ucf-site-nav" aria-label="' . esc_attr__( 'Site', 'ucf-wordpress-block-theme' ) . '">';

	if ( null !== $site ) {
		$html .= '<a class="ucf-site-nav__name" href="' . esc_url( $site['url'] ) . '">'
			. esc_html( $site['name'] ) . '</a>';
	}

	if ( '' !== $items ) {
		// SPEC: Athena's `.navbar-toggler`: its text, then the bars.
		$html .= '<button class="ucf-site-nav__toggle" type="button" aria-controls="' . esc_attr( $id )
			. '" aria-expanded="false" hidden><span class="ucf-site-nav__toggle-text">'
			. esc_html__( 'Navigation', 'ucf-wordpress-block-theme' )
			. '</span><span class="ucf-site-nav__toggle-icon" aria-hidden="true"></span></button>'
			// FIX: Safari drops the list's semantics under `list-style: none`.
			. '<ul class="ucf-site-nav__list" id="' . esc_attr( $id ) . '" role="list">' . $items . '</ul>';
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

	return ucf_theme_site_navigation_markup(
		ucf_theme_site_navigation_links( $attributes['location'] ?? 'header-menu' ),
		$site,
		wp_unique_id( 'ucf-site-nav-' )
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
