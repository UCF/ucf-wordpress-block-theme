/**
 * The site navigation's phone menu button.
 *
 * Shows the button includes/site-navigation.php writes hidden, and opens and closes the list
 * with it; src/scss/_site-navigation.scss collapses the list only once this has run. WHY: with
 * the script blocked, the links wrap instead, and every one still works.
 */
document.querySelectorAll( '.ucf-site-nav' ).forEach( ( nav ) => {
	const toggle = nav.querySelector( '.ucf-site-nav__toggle' );
	const list = nav.querySelector( '.ucf-site-nav__list' );

	if ( ! toggle || ! list ) {
		return;
	}

	// SPEC: the university header's sign-in menu on a phone: it slides over 0.28s, ease, and
	// the links fade over 0.18s, 60ms late when opening (universityheader.ucf.edu).
	// WHY a clip, not the height: the links stay put while the panel is revealed.
	let motions = [];
	const setOpen = ( open ) => {
		toggle.setAttribute( 'aria-expanded', String( open ) );
		const items = [ ...list.children ];
		// WHY read first: a second tap reverses from mid-slide.
		const isOpen = nav.hasAttribute( 'data-open' );
		const hidden = isOpen
			? parseFloat(
					window
						.getComputedStyle( list )
						.clipPath.match(
							/inset\(\s*\S+\s+\S+\s+([\d.]+)px/
						)?.[ 1 ] ?? 0
			  )
			: Infinity;
		const fade = isOpen
			? Number( window.getComputedStyle( items[ 0 ] ).opacity )
			: 0;
		motions.forEach( ( motion ) => motion.cancel() );
		motions = [];

		if (
			'function' !== typeof list.animate ||
			! window.matchMedia( '(prefers-reduced-motion: no-preference)' )
				.matches
		) {
			nav.toggleAttribute( 'data-open', open );
			return;
		}

		// WHY open while closing: the links stay visible until the slide ends.
		nav.toggleAttribute( 'data-open', true );
		const height = list.getBoundingClientRect().height;
		const clip = ( bottom ) => ( {
			clipPath: `inset(0 0 ${ Math.min( bottom, height ) }px 0)`,
		} );
		const slide = list.animate(
			[ clip( hidden ), clip( open ? 0 : height ) ],
			// FIX: hold the last frame; without it the open panel flashed before the close ended.
			{ duration: 280, easing: 'ease', fill: 'forwards' }
		);
		// WHY the links, not the list: the list is the bar's black too, which slides, not fades.
		motions = [
			slide,
			...items.map( ( item ) =>
				item.animate(
					[ { opacity: fade }, { opacity: open ? 1 : 0 } ],
					{
						delay: open ? 60 : 0,
						duration: 180,
						easing: 'ease',
						fill: 'both',
					}
				)
			),
		];
		slide.onfinish = () => {
			motions.forEach( ( motion ) => motion.cancel() );
			motions = [];
			nav.toggleAttribute( 'data-open', open );
		};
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
