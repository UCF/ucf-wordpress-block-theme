<?php
/**
 * The site navigation: its wrapper markup, what it asks wp_nav_menu() for, and the classes it
 * adds to core's list through the menu filters.
 *
 * WHY tested: the classes are what src/scss/_site-navigation.scss and
 * src/js/frontend/site-navigation.js find, and a filter that leaks into another menu, or
 * drops a class some other filter gave a link, fails silently.
 * WHY not core's list itself: Walker_Nav_Menu needs WordPress; a mock of it would test the mock.
 *
 * @package ucf-wordpress-block-theme
 */

namespace UCF\Theme\Tests;

use Brain\Monkey\Functions;

/**
 * @covers ::ucf_theme_site_navigation_markup
 * @covers ::ucf_theme_site_navigation_menu
 * @covers ::ucf_theme_is_site_navigation_menu
 * @covers ::ucf_theme_site_navigation_item_classes
 * @covers ::ucf_theme_site_navigation_link_attributes
 * @covers ::ucf_theme_site_navigation_submenu_classes
 * @covers ::ucf_theme_site_navigation_submenu_attributes
 * @covers ::ucf_theme_render_site_navigation
 */
final class SiteNavigationTest extends TestCase {

	private const LIST_HTML = '<ul id="nav-1" class="ucf-site-nav__list" role="list"><li class="ucf-site-nav__item"><a class="ucf-site-nav__link" href="/about/">About</a></li></ul>';

	/**
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();
		Functions\stubEscapeFunctions();
		// WHY: Brain Monkey's esc_url() adds `http://` to a relative address; WordPress's keeps it.
		Functions\when( 'esc_url' )->alias(
			function ( $url ) {
				return htmlspecialchars( $url, ENT_QUOTES );
			}
		);
		Functions\when( 'esc_attr__' )->returnArg();
		Functions\when( 'esc_html__' )->returnArg();
		$this->loadInclude( 'site-navigation' );
	}

	/**
	 * The block's own wp_nav_menu() arguments, as its filters receive them.
	 *
	 * @return object Its arguments.
	 */
	private function nav_args() {
		return (object) array(
			'theme_location' => 'header-menu',
			'ucf_site_nav'   => true,
		);
	}

	/**
	 * The name, then the hidden button, then core's list; the button controls the list.
	 *
	 * @return void
	 */
	public function test_writes_the_name_button_and_list() {
		$this->assertSame(
			'<nav class="ucf-site-nav" aria-label="Site">'
				. '<a class="ucf-site-nav__name" href="https://example.test/">College of Sciences</a>'
				. '<button class="ucf-site-nav__toggle" type="button" aria-controls="nav-1" aria-expanded="false" hidden>'
				. '<span class="ucf-site-nav__toggle-text">Navigation</span>'
				. '<span class="ucf-site-nav__toggle-icon" aria-hidden="true"></span></button>'
				. self::LIST_HTML
				. '</nav>',
			ucf_theme_site_navigation_markup(
				self::LIST_HTML,
				array(
					'name' => 'College of Sciences',
					'url'  => 'https://example.test/',
				),
				'nav-1'
			)
		);
	}

	/**
	 * With no menu, the name stands alone, with no button; with neither, nothing is written.
	 *
	 * @return void
	 */
	public function test_writes_only_what_it_has() {
		$site = array(
			'name' => 'Site',
			'url'  => '/',
		);

		$this->assertSame(
			'<nav class="ucf-site-nav" aria-label="Site"><a class="ucf-site-nav__name" href="/">Site</a></nav>',
			ucf_theme_site_navigation_markup( '', $site, 'nav-1' )
		);
		$this->assertSame( '', ucf_theme_site_navigation_markup( '', null, 'nav-1' ) );
	}

	/**
	 * Core writes the list: two levels, the theme's list class and id, the list role, no
	 * container, no fallback, and the flag its filters look for.
	 *
	 * @return void
	 */
	public function test_asks_core_for_the_locations_menu() {
		Functions\expect( 'wp_nav_menu' )
			->once()
			->with(
				\Mockery::on(
					function ( $args ) {
						return 'header-menu' === $args['theme_location']
							&& 2 === $args['depth']
							&& false === $args['container']
							&& false === $args['fallback_cb']
							&& false === $args['echo']
							&& 'nav-1' === $args['menu_id']
							&& 'ucf-site-nav__list' === $args['menu_class']
							&& str_contains( $args['items_wrap'], 'role="list"' )
							&& true === $args['ucf_site_nav'];
					}
				)
			)
			->andReturn( self::LIST_HTML );

		$this->assertSame( self::LIST_HTML, ucf_theme_site_navigation_menu( 'header-menu', 'nav-1' ) );
	}

	/**
	 * Core returns false with no menu at the location; the block reads that as no list.
	 *
	 * @return void
	 */
	public function test_reads_no_menu_as_no_list() {
		Functions\when( 'wp_nav_menu' )->justReturn( false );

		$this->assertSame( '', ucf_theme_site_navigation_menu( 'header-menu', 'nav-1' ) );
	}

	/**
	 * The bar's items and the dropdown's get their own class, and the menu's own classes,
	 * `is-cta` among them, are kept.
	 *
	 * @return void
	 */
	public function test_classes_the_items_by_level() {
		$item = (object) array();

		$this->assertSame(
			array( 'menu-item', 'is-cta', 'ucf-site-nav__item' ),
			ucf_theme_site_navigation_item_classes( array( 'menu-item', 'is-cta' ), $item, $this->nav_args(), 0 )
		);
		$this->assertSame(
			array( 'menu-item', 'ucf-site-nav__subitem' ),
			ucf_theme_site_navigation_item_classes( array( 'menu-item' ), $item, $this->nav_args(), 1 )
		);
	}

	/**
	 * The bar's links and the dropdown's get their own class, after any a filter gave them.
	 *
	 * @return void
	 */
	public function test_classes_the_links_by_level() {
		$item = (object) array();

		$this->assertSame(
			array(
				'href'  => '/about/',
				'class' => 'ucf-site-nav__link',
			),
			ucf_theme_site_navigation_link_attributes( array( 'href' => '/about/' ), $item, $this->nav_args(), 0 )
		);
		$this->assertSame(
			array(
				'href'  => '/about/history/',
				'class' => 'plugin-class ucf-site-nav__sublink',
			),
			ucf_theme_site_navigation_link_attributes(
				array(
					'href'  => '/about/history/',
					'class' => 'plugin-class',
				),
				$item,
				$this->nav_args(),
				1
			)
		);
	}

	/**
	 * A dropdown list gets the theme's class beside core's, and the list role.
	 *
	 * @return void
	 */
	public function test_classes_the_dropdown_list() {
		$this->assertSame(
			array( 'sub-menu', 'ucf-site-nav__submenu' ),
			ucf_theme_site_navigation_submenu_classes( array( 'sub-menu' ), $this->nav_args() )
		);
		$this->assertSame(
			array( 'role' => 'list' ),
			ucf_theme_site_navigation_submenu_attributes( array(), $this->nav_args() )
		);
	}

	/**
	 * Every other menu on the page, the same menu shown by a widget included, is left alone.
	 *
	 * @return void
	 */
	public function test_leaves_other_menus_alone() {
		$item  = (object) array();
		$other = (object) array( 'theme_location' => 'header-menu' );

		$this->assertSame( array( 'menu-item' ), ucf_theme_site_navigation_item_classes( array( 'menu-item' ), $item, $other, 0 ) );
		$this->assertSame( array( 'href' => '/' ), ucf_theme_site_navigation_link_attributes( array( 'href' => '/' ), $item, $other, 0 ) );
		$this->assertSame( array( 'sub-menu' ), ucf_theme_site_navigation_submenu_classes( array( 'sub-menu' ), $other ) );
		$this->assertSame( array(), ucf_theme_site_navigation_submenu_attributes( array(), $other ) );
		$this->assertSame( array( 'menu-item' ), ucf_theme_site_navigation_item_classes( array( 'menu-item' ), $item, array( 'ucf_site_nav' => true ), 0 ) );
	}

	/**
	 * The site name is the site's own, and only when asked for; the list and the button share
	 * one id.
	 *
	 * @return void
	 */
	public function test_renders_the_site_name_only_when_asked() {
		Functions\when( 'wp_nav_menu' )->justReturn( false );
		Functions\when( 'get_bloginfo' )->justReturn( 'UCF Today & More' );
		Functions\when( 'home_url' )->justReturn( 'https://example.test/' );
		Functions\when( 'wp_unique_id' )->justReturn( 'ucf-site-nav-1' );

		$this->assertStringContainsString(
			'<a class="ucf-site-nav__name" href="https://example.test/">UCF Today &amp; More</a>',
			ucf_theme_render_site_navigation( array( 'showSiteName' => true ) )
		);
		$this->assertSame( '', ucf_theme_render_site_navigation( array( 'showSiteName' => false ) ) );
	}
}
