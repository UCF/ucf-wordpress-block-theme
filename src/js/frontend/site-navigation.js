/**
 * The site navigation's phone menu button.
 *
 * Shows the button includes/site-navigation.php writes hidden, and opens and closes the list
 * with it; src/scss/_site-navigation.scss collapses the list only once this has run. WHY: with
 * the script blocked, the links wrap instead, and every one still works.
 */
document.querySelectorAll( '.ucf-site-nav' ).forEach( ( nav ) => {
	const toggle = nav.querySelector( '.ucf-site-nav__toggle' );

	if ( ! toggle ) {
		return;
	}

	const setOpen = ( open ) => {
		toggle.setAttribute( 'aria-expanded', String( open ) );
		nav.toggleAttribute( 'data-open', open );
	};

	toggle.addEventListener( 'click', () =>
		setOpen( 'true' !== toggle.getAttribute( 'aria-expanded' ) )
	);

	// A11Y: Escape closes and refocuses the button (WAI-ARIA disclosure).
	nav.addEventListener( 'keydown', ( event ) => {
		if ( 'Escape' === event.key && nav.hasAttribute( 'data-open' ) ) {
			setOpen( false );
			toggle.focus();
		}
	} );

	toggle.hidden = false;
	nav.toggleAttribute( 'data-enhanced', true );
} );

// The header's bar height, for a Hero laid under it (src/scss/_site-navigation.scss).
const bar = document.querySelector( '.ucf-site-header .ucf-site-nav' );

if ( bar ) {
	new window.ResizeObserver( () =>
		document.documentElement.style.setProperty(
			'--site-nav-height',
			`${ bar.offsetHeight }px`
		)
	).observe( bar );
}
