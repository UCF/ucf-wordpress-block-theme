/**
 * Editor previews for the theme's server-rendered blocks.
 *
 * Each block is registered in PHP, in the includes/ file that owns its data, with its
 * attributes; registering it here adds only its editor view. The preview is the server's own
 * render, so the editor shows what the page will.
 */
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { getBlockType, registerBlockType } from '@wordpress/blocks';
import {
	Disabled,
	PanelBody,
	SelectControl,
	ToggleControl,
} from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { createElement as el } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import ServerSideRender from '@wordpress/server-side-render';

const SITE_NAVIGATION = 'ucf-theme/site-navigation';

/**
 * The site navigation's editor view: its settings, and the server's render of it.
 *
 * @param {Object}   props               Block edit props.
 * @param {Object}   props.attributes    Its attributes.
 * @param {Function} props.setAttributes Sets them.
 * @return {Element} The view.
 */
function SiteNavigationEdit( { attributes, setAttributes } ) {
	// SYNC: the `enum` from ucf_theme_site_navigation_locations() in includes/site-navigation.php.
	const slugs =
		getBlockType( SITE_NAVIGATION )?.attributes?.location?.enum ?? [];
	// WHY the store: it has each location's label. UPSTREAM: readable only with Appearance access.
	const labels = useSelect(
		( select ) => select( 'core' ).getMenuLocations?.() ?? [],
		[]
	);

	return el(
		'div',
		useBlockProps(),
		el(
			InspectorControls,
			null,
			el(
				PanelBody,
				{ title: __( 'Settings', 'ucf-wordpress-block-theme' ) },
				el( SelectControl, {
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
					label: __( 'Menu location', 'ucf-wordpress-block-theme' ),
					help: __(
						'Its links are the menu assigned to this location, under Appearance → Menus.',
						'ucf-wordpress-block-theme'
					),
					value: attributes.location,
					options: slugs.map( ( slug ) => ( {
						value: slug,
						label:
							labels.find(
								( location ) => location.name === slug
							)?.description ?? slug,
					} ) ),
					onChange: ( location ) => setAttributes( { location } ),
				} ),
				el( ToggleControl, {
					__nextHasNoMarginBottom: true,
					label: __(
						'Show the site name',
						'ucf-wordpress-block-theme'
					),
					help: __(
						'The site’s title, linking home (Settings → General).',
						'ucf-wordpress-block-theme'
					),
					checked: attributes.showSiteName,
					onChange: ( showSiteName ) =>
						setAttributes( { showSiteName } ),
				} )
			)
		),
		// WHY Disabled: a link in the preview would leave the editor.
		el(
			Disabled,
			null,
			el( ServerSideRender, {
				block: SITE_NAVIGATION,
				attributes,
				// WHY a note: with no menu assigned the block renders nothing, and an empty block can't be found.
				EmptyResponsePlaceholder: () =>
					el(
						'p',
						null,
						__(
							'Site Navigation: assign a menu to this location under Appearance → Menus.',
							'ucf-wordpress-block-theme'
						)
					),
			} )
		)
	);
}

registerBlockType( SITE_NAVIGATION, {
	edit: SiteNavigationEdit,
	save: () => null,
} );
