<?php
/**
 * The fallback site icon.
 *
 * WHY tested: each failure is silent. A site with its own icon that gets the theme's instead,
 * a size with no file behind it (a broken image in a browser tab nobody checks), or the
 * WordPress logo back in the tab all look fine from the page.
 *
 * @package ucf-wordpress-block-theme
 */

namespace UCF\Theme\Tests;

use Brain\Monkey\Functions;

/**
 * @covers ::ucf_theme_site_icon_sizes
 * @covers ::ucf_theme_site_icon_file_url
 * @covers ::ucf_theme_site_icon_url
 */
final class SiteIconTest extends TestCase {

	/**
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();
		$this->loadInclude( 'site-icon' );

		Functions\when( 'get_theme_file_uri' )->alias(
			static function ( $file ) {
				return "https://example.test/theme/{$file}";
			}
		);
		Functions\when( 'is_admin' )->justReturn( false );
		Functions\when( 'get_current_blog_id' )->justReturn( 1 );
	}

	/**
	 * Every listed size has its file, and every file is listed.
	 *
	 * @return void
	 */
	public function test_the_sizes_and_the_files_agree() {
		$files = array_map( 'basename', glob( UCF_THEME_DIR . '/assets/site-icon/*.png' ) );
		sort( $files );

		$expected = array_map(
			static function ( $size ) {
				return "site-icon-{$size}.png";
			},
			ucf_theme_site_icon_sizes()
		);
		sort( $expected );

		$this->assertSame( $expected, $files );
	}

	/**
	 * Each file is the square size its name says.
	 *
	 * @return void
	 */
	public function test_each_file_is_its_size() {
		foreach ( ucf_theme_site_icon_sizes() as $size ) {
			$info = getimagesize( UCF_THEME_DIR . "/assets/site-icon/site-icon-{$size}.png" );

			$this->assertSame( array( $size, $size ), array( $info[0], $info[1] ), "site-icon-{$size}.png" );
		}
	}

	/**
	 * A size is served by the smallest file at least that big, or the largest.
	 *
	 * @return void
	 */
	public function test_picks_the_nearest_file_at_or_above_the_size() {
		$this->assertStringEndsWith( 'site-icon-32.png', ucf_theme_site_icon_file_url( 16 ) );
		$this->assertStringEndsWith( 'site-icon-32.png', ucf_theme_site_icon_file_url( 32 ) );
		$this->assertStringEndsWith( 'site-icon-180.png', ucf_theme_site_icon_file_url( 64 ) );
		$this->assertStringEndsWith( 'site-icon-270.png', ucf_theme_site_icon_file_url( 270 ) );
		$this->assertStringEndsWith( 'site-icon-512.png', ucf_theme_site_icon_file_url( 1024 ) );
	}

	/**
	 * With no icon set, the theme's fills in, replacing the caller's fallback too: this is
	 * the /favicon.ico case, where core's fallback is its own logo.
	 *
	 * @return void
	 */
	public function test_fills_in_when_the_site_has_no_icon() {
		Functions\when( 'get_option' )->justReturn( 0 );

		$this->assertSame(
			'https://example.test/theme/assets/site-icon/site-icon-32.png',
			ucf_theme_site_icon_url( '', 32, 0 )
		);
		$this->assertSame(
			'https://example.test/theme/assets/site-icon/site-icon-32.png',
			ucf_theme_site_icon_url( 'https://example.test/wp-includes/images/w-logo-gray-white-bg.png', 32, 0 )
		);
	}

	/**
	 * A site's own icon always wins.
	 *
	 * @return void
	 */
	public function test_leaves_a_sites_own_icon_alone() {
		Functions\when( 'get_option' )->justReturn( '57' );

		$this->assertSame(
			'https://example.test/uploads/cropped-icon-32x32.png',
			ucf_theme_site_icon_url( 'https://example.test/uploads/cropped-icon-32x32.png', 32, 0 )
		);
	}

	/**
	 * Not in the admin, where Settings → General would offer to remove an icon never set.
	 *
	 * @return void
	 */
	public function test_leaves_the_admin_alone() {
		Functions\when( 'is_admin' )->justReturn( true );
		Functions\when( 'get_option' )->justReturn( 0 );

		$this->assertSame( '', ucf_theme_site_icon_url( '', 512, 0 ) );
	}

	/**
	 * Another site on the network is asked about by id, and is not this site's to answer for.
	 *
	 * @return void
	 */
	public function test_leaves_another_site_alone() {
		Functions\when( 'get_option' )->justReturn( 0 );

		$this->assertSame( '', ucf_theme_site_icon_url( '', 32, 2 ) );
		$this->assertStringEndsWith( 'site-icon-32.png', ucf_theme_site_icon_url( '', 32, 1 ) );
	}
}
