<?php
/**
 * The UCF site icon, for a site that has not set its own.
 *
 * CONTEXT: a site's icon is a WordPress setting (Settings → General → Site Icon), per site on
 * a multisite. This is only the fallback for a site that never set one. Without it, the
 * browser's request for /favicon.ico is answered with WordPress's "W" logo.
 * SPEC: Main-Site-Theme and UCF-WordPress-Theme shipped a theme favicon for the same case
 * (`ucfwp_add_favicon_default()`). The image is www.ucf.edu's current Site Icon, the gold
 * mark ("bold-gold-favicon", uploaded 2026-11), not those themes' 2017 favicon.ico.
 *
 * WHY the `get_site_icon_url` filter, not tags printed on `wp_head` as the old themes did:
 * core reads the icon through that one function everywhere, so filling it in reaches core's
 * own icon tags, the /favicon.ico redirect, the login page, feeds and embeds, and a site's
 * own icon still wins wherever it is set.
 *
 * @package ucf-wordpress-block-theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // No direct access.
}

/**
 * The sizes shipped in assets/site-icon/, smallest first.
 *
 * WHY these: the sizes core crops an uploaded Site Icon to, so every size core asks for
 * has a file as close as an uploaded icon's would be.
 * SYNC: one `site-icon-{size}.png` per size in assets/site-icon/. SiteIconTest checks
 * the two still agree.
 *
 * @return int[] Square sizes in pixels.
 */
function ucf_theme_site_icon_sizes() {
	return array( 32, 180, 192, 270, 512 );
}

/**
 * The theme's icon file for a requested size: the smallest at least that big, or the largest.
 *
 * @param int $size The size asked for, in pixels.
 * @return string The file's URL.
 */
function ucf_theme_site_icon_file_url( $size ) {
	$sizes  = ucf_theme_site_icon_sizes();
	$chosen = end( $sizes );

	foreach ( $sizes as $candidate ) {
		if ( $candidate >= (int) $size ) {
			$chosen = $candidate;
			break;
		}
	}

	return get_theme_file_uri( "assets/site-icon/site-icon-{$chosen}.png" );
}

/**
 * Fill in the site icon's URL when the site has none of its own.
 *
 * WHY the option, not an empty `$url`: callers pass their own fallback in `$url`.
 * do_favicon() passes the WordPress logo, which is exactly what this replaces.
 *
 * WHY not in the admin: Settings → General reads has_site_icon() to decide whether to show
 * the site's icon with a Remove button. Filled in there, it would offer to remove an icon
 * the site never set.
 *
 * WHY only the current site: `$blog_id` names another site on a multisite. Its option is
 * not this site's, and it may not run this theme.
 *
 * @param string $url     The site icon's URL, or the caller's fallback.
 * @param int    $size    The size asked for, in pixels.
 * @param int    $blog_id The site asked about; 0 for the current one.
 * @return string The URL.
 */
function ucf_theme_site_icon_url( $url, $size, $blog_id ) {
	if ( is_admin() ) {
		return $url;
	}

	if ( ! empty( $blog_id ) && get_current_blog_id() !== (int) $blog_id ) {
		return $url;
	}

	if ( (int) get_option( 'site_icon' ) ) {
		return $url;
	}

	return ucf_theme_site_icon_file_url( $size );
}
add_filter( 'get_site_icon_url', 'ucf_theme_site_icon_url', 10, 3 );
