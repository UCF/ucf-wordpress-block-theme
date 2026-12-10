<?php
/**
 * The site navigation: its markup, the links it reads from a menu, and the ones it drops.
 *
 * WHY tested: the markup is what src/scss/_site-navigation.scss and
 * src/js/frontend/site-navigation.js find by class, and a dropped `javascript:` link fails
 * silently.
 *
 * @package ucf-wordpress-block-theme
 */

namespace UCF\Theme\Tests;

use Brain\Monkey\Functions;

/**
 * @covers ::ucf_theme_site_navigation_markup
 * @covers ::ucf_theme_site_navigation_is_linkable
 * @covers ::ucf_theme_site_navigation_links
 * @covers ::ucf_theme_site_navigation_is_current
 * @covers ::ucf_theme_render_site_navigation
 */
final class SiteNavigationTest extends TestCase {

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
		Functions\when( 'wp_strip_all_tags' )->alias( 'strip_tags' );
		$this->loadInclude( 'site-navigation' );
	}

	/**
	 * The name, then the hidden button, then the list; the button controls the list.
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
				. '<ul class="ucf-site-nav__list" id="nav-1" role="list">'
				. '<li class="ucf-site-nav__item"><a class="ucf-site-nav__link" href="/about/">About</a></li>'
				. '<li class="ucf-site-nav__item"><a class="ucf-site-nav__link" href="https://apply.ucf.edu/">Apply</a></li>'
				. '</ul></nav>',
			ucf_theme_site_navigation_markup(
				array(
					array(
						'label' => 'About',
						'href'  => '/about/',
					),
					array(
						'label' => 'Apply',
						'href'  => 'https://apply.ucf.edu/',
					),
				),
				array(
					'name' => 'College of Sciences',
					'url'  => 'https://example.test/',
				),
				'nav-1'
			)
		);
	}

	/**
	 * The page being shown is marked, and only it.
	 *
	 * @return void
	 */
	public function test_marks_the_current_page() {
		$html = ucf_theme_site_navigation_markup(
			array(
				array(
					'label'   => 'About',
					'href'    => '/about/',
					'current' => true,
				),
				array(
					'label' => 'Apply',
					'href'  => '/apply/',
				),
			),
			null,
			'nav-1'
		);

		$this->assertStringContainsString( 'href="/about/" aria-current="page">About', $html );
		$this->assertSame( 1, substr_count( $html, 'aria-current' ) );
	}

	/**
	 * A menu item set to open in a new tab still does, with its own relationship or core's
	 * `noopener`; an item with neither gets neither attribute.
	 *
	 * @return void
	 */
	public function test_keeps_the_menu_items_target_and_rel() {
		$html = ucf_theme_site_navigation_markup(
			array(
				array(
					'label'  => 'Apply',
					'href'   => 'https://apply.ucf.edu/',
					'target' => '_blank',
				),
				array(
					'label'  => 'Give',
					'href'   => 'https://give.ucf.edu/',
					'target' => '_blank',
					'rel'    => 'external nofollow',
				),
				array(
					'label'  => 'About',
					'href'   => '/about/',
					'target' => '',
					'rel'    => '',
				),
			),
			null,
			'nav-1'
		);

		$this->assertStringContainsString( 'href="https://apply.ucf.edu/" target="_blank" rel="noopener">Apply', $html );
		$this->assertStringContainsString( 'href="https://give.ucf.edu/" target="_blank" rel="external nofollow">Give', $html );
		$this->assertStringContainsString( 'href="/about/">About', $html );
	}

	/**
	 * A link with no text or an unsafe address is left out.
	 *
	 * @return void
	 */
	public function test_leaves_out_unlinkable_links() {
		$html = ucf_theme_site_navigation_markup(
			array(
				array(
					'label' => 'Bad',
					'href'  => ' java script:alert(1)',
				),
				array(
					'label' => ' ',
					'href'  => '/empty/',
				),
				array(
					'label' => 'Call',
					'href'  => 'tel:4078232000',
				),
			),
			null,
			'nav-1'
		);

		$this->assertStringNotContainsString( 'script', $html );
		$this->assertStringNotContainsString( '/empty/', $html );
		$this->assertStringContainsString( 'href="tel:4078232000"', $html );
	}

	/**
	 * With no menu, the name stands alone; with neither, nothing is written.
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
			ucf_theme_site_navigation_markup( array(), $site, 'nav-1' )
		);
		$this->assertSame( '', ucf_theme_site_navigation_markup( array(), null, 'nav-1' ) );
	}

	/**
	 * The menu at the location, top level only, in order, the shown page marked; nothing at
	 * an empty location.
	 *
	 * @return void
	 */
	public function test_reads_the_top_level_of_the_location_menu() {
		Functions\when( 'get_nav_menu_locations' )->justReturn( array( 'header-menu' => 7 ) );
		Functions\when( 'is_singular' )->justReturn( true );
		Functions\when( 'get_queried_object_id' )->justReturn( 40 );
		Functions\expect( 'wp_get_nav_menu_items' )
			->once()
			->with( 7 )
			->andReturn(
				array(
					(object) array(
						'title'            => '<b>About</b>',
						'url'              => '/about/',
						'menu_item_parent' => '0',
						'type'             => 'post_type',
						'object_id'        => '40',
						'target'           => '',
						'xfn'              => '',
					),
					(object) array(
						'title'            => 'History',
						'url'              => '/about/history/',
						'menu_item_parent' => '12',
					),
					(object) array(
						'title'            => 'Apply',
						'url'              => '/apply/',
						'menu_item_parent' => 0,
						'type'             => 'custom',
						'object_id'        => '40',
						'target'           => '_blank',
						'xfn'              => 'external',
					),
				)
			);

		$this->assertSame(
			array(
				array(
					'label'   => 'About',
					'href'    => '/about/',
					'current' => true,
					'target'  => '',
					'rel'     => '',
				),
				array(
					'label'   => 'Apply',
					'href'    => '/apply/',
					'current' => false,
					'target'  => '_blank',
					'rel'     => 'external',
				),
			),
			ucf_theme_site_navigation_links( 'header-menu' )
		);
		$this->assertSame( array(), ucf_theme_site_navigation_links( 'degree-menu' ) );
	}

	/**
	 * The site name is the site's own, and only when asked for.
	 *
	 * @return void
	 */
	public function test_renders_the_site_name_only_when_asked() {
		Functions\when( 'get_nav_menu_locations' )->justReturn( array() );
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
