/**
 * The site navigation's phone menu button, and its dropdowns.
 *
 * Shows the button includes/site-navigation.php writes hidden, and opens and closes the list
 * with it; src/scss/_site-navigation.scss collapses the list only once this has run. WHY: with
 * the script blocked, the links wrap instead, and every one still works.
 */

// SYNC: the phone menu's breakpoint, src/scss/_site-navigation.scss.
const PHONE = window.matchMedia( '(max-width: 991.98px)' );
const MOTION = window.matchMedia( '(prefers-reduced-motion: no-preference)' );

// The attributes a parent link loses when it becomes its dropdown's button: what a link
// means and a button can't. WHY `role`: a button's own role must stand.
// A11Y: `aria-current` stays. A parent whose own page is shown keeps its tab, so a screen
// reader must hear "current page" too, and `aria-current` is valid on any element (PR review).
const LINK_ONLY = new Set( [
	'href',
	'target',
	'rel',
	'download',
	'hreflang',
	'ping',
	'referrerpolicy',
	'type',
	'role',
] );

/**
 * Turn each top-level link that has a dropdown into the dropdown's button.
 *
 * SPEC: UCF-WordPress-Theme's walker (bs4Navwalker): a parent opens its dropdown rather than
 * going to its own page, on the bar and in the phone menu alike. WHY a real button, not
 * Bootstrap's `role="button"` link: it is one, so it needs no key handling of its own.
 * WHY here, not in the PHP: with the script blocked the parent stays a link to its page and
 * the dropdown stays closed, so the bar never shows a button that does nothing.
 *
 * @param {Element} nav  The navigation.
 * @param {Element} list Its top-level list.
 * @return {Array<{button: Element, isOpen: Function, close: Function}>} Its dropdowns.
 */
function enhanceDropdowns( nav, list ) {
	const dropdowns = [];

	list.querySelectorAll( ':scope > li' ).forEach( ( item, index ) => {
		const link = item.querySelector( ':scope > a' );
		const submenu = item.querySelector( ':scope > ul' );

		if ( ! link || ! submenu ) {
			return;
		}

		const button = document.createElement( 'button' );
		// FIX: only the class and text were kept, so whatever a `nav_menu_link_attributes`
		// filter added to a parent (aria-label, title, data-*, an id) was dropped, and markup a
		// title filter put in the label was flattened. Every attribute but a link's own comes
		// across, and the label's nodes move, not its text (PR review).
		[ ...link.attributes ]
			.filter( ( { name } ) => ! LINK_ONLY.has( name ) )
			.forEach( ( { name, value } ) =>
				button.setAttribute( name, value )
			);
		button.type = 'button';
		// WHY the link's classes: a filter's class stays, and the bar styles it as a link.
		button.classList.add( 'ucf-site-nav__parent' );
		button.append( ...link.childNodes );
		submenu.id ||= `${ list.id }-sub-${ index + 1 }`;
		button.setAttribute( 'aria-controls', submenu.id );
		button.setAttribute( 'aria-expanded', 'false' );
		link.replaceWith( button );

		// SPEC: the phone menu's own motion (below): a 0.28s ease slide, the links fading over
		// 0.18s, 60ms late when opening. WHY the height in the phone menu: the links below it
		// move down with it. WHY a clip on the bar, as the phone menu's own: the dropdown opens
		// over the page, and its padding would keep a height from closing to 0.
		let motions = [];
		const setOpen = ( open ) => {
			button.setAttribute( 'aria-expanded', String( open ) );
			const subitems = [ ...submenu.children ];
			const phone = PHONE.matches;
			// WHY read first: a second tap reverses from mid-slide.
			const wasOpen = item.hasAttribute( 'data-open' );
			const hiddenNow = phone
				? 0
				: parseFloat(
						window
							.getComputedStyle( submenu )
							.clipPath.match(
								/inset\(\s*\S+\s+\S+\s+([\d.]+)px/
							)?.[ 1 ] ?? 0
				  );
			const from = wasOpen
				? submenu.getBoundingClientRect().height - hiddenNow
				: 0;
			const fade = wasOpen
				? Number( window.getComputedStyle( subitems[ 0 ] ).opacity )
				: 0;
			motions.forEach( ( motion ) => motion.cancel() );
			motions = [];

			if ( 'function' !== typeof submenu.animate || ! MOTION.matches ) {
				item.toggleAttribute( 'data-open', open );
				return;
			}

			// WHY open while closing: the links stay visible until the slide ends.
			item.toggleAttribute( 'data-open', true );
			const height = submenu.getBoundingClientRect().height;
			// The keyframe for a dropdown showing this many pixels from its top.
			const shown = ( px ) =>
				phone
					? { height: `${ px }px` }
					: { clipPath: `inset(0 0 ${ height - px }px 0)` };
			const slide = submenu.animate(
				[ shown( from ), shown( open ? height : 0 ) ],
				// FIX (from the phone menu): hold the last frame, or the open dropdown flashes
				// before the close ends.
				{ duration: 280, easing: 'ease', fill: 'forwards' }
			);
			motions = [
				slide,
				...subitems.map( ( subitem ) =>
					subitem.animate(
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
				item.toggleAttribute( 'data-open', open );
			};
		};

		// WHY `aria-expanded`, not `data-open`: while closing, the dropdown is still shown.
		const dropdown = {
			button,
			isOpen: () => 'true' === button.getAttribute( 'aria-expanded' ),
			close: () => setOpen( false ),
		};

		button.addEventListener( 'click', () => {
			const opening = ! dropdown.isOpen();
			// WHY one at a time: on the bar, two would overlap.
			dropdowns.forEach( ( other ) => other.isOpen() && other.close() );
			setOpen( opening );
		} );

		// A11Y: WCAG 2.4.11 (Focus Not Obscured): when focus moves on past the dropdown, it
		// closes, or it would sit over whatever is focused next. WHY only with a new target:
		// a click on nothing focusable is the outside click below.
		item.addEventListener( 'focusout', ( event ) => {
			if (
				dropdown.isOpen() &&
				event.relatedTarget &&
				! item.contains( event.relatedTarget )
			) {
				dropdown.close();
			}
		} );

		dropdowns.push( dropdown );
	} );

	// WHY: a click anywhere else closes an open dropdown, as Bootstrap's did.
	if ( dropdowns.length ) {
		document.addEventListener( 'click', ( event ) => {
			dropdowns.forEach( ( dropdown ) => {
				if (
					dropdown.isOpen() &&
					! dropdown.button.parentElement.contains( event.target )
				) {
					dropdown.close();
				}
			} );
		} );
	}

	return dropdowns;
}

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

	const dropdowns = enhanceDropdowns( nav, list );

	// A11Y: Escape closes an open dropdown first, then the phone menu, and refocuses the
	// button that opened it (WAI-ARIA disclosure).
	nav.addEventListener( 'keydown', ( event ) => {
		if ( 'Escape' !== event.key ) {
			return;
		}

		const open = dropdowns.find( ( dropdown ) => dropdown.isOpen() );

		if ( open ) {
			open.close();
			open.button.focus();
		} else if ( nav.hasAttribute( 'data-open' ) ) {
			setOpen( false );
			toggle.focus();
		}
	} );

	// A11Y: WCAG 2.4.11 (Focus Not Obscured): tabbing past the phone menu's last link
	// closes it. It covers the page, and focus moved on behind it.
	nav.addEventListener( 'focusout', ( event ) => {
		if (
			nav.hasAttribute( 'data-open' ) &&
			'true' === toggle.getAttribute( 'aria-expanded' ) &&
			event.relatedTarget &&
			! nav.contains( event.relatedTarget )
		) {
			setOpen( false );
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
