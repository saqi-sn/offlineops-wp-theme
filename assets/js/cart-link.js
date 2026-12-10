/**
 * Keeps the header cart link current, and runs the drawer.
 *
 * The server renders the count, the total AND the item list, so this file only
 * has to notice when the cart changes, ask for the new figures, and open and
 * close the panel. One REST call returning about a kilobyte, in place of the
 * block mini-cart's React bundle.
 *
 * Imports the Interactivity runtime WordPress already ships to the page for
 * the navigation block, so the marginal cost is this file.
 */
import { store, getContext, getElement } from '@wordpress/interactivity';

/*
 * Module scope rather than block context on purpose: several of these are
 * touched from listeners that fire outside the Interactivity scope, where
 * getContext() and getElement() throw, and there is only ever one cart link
 * on a page.
 */
let busy = false;    // A summary request is in flight.
let again = false;   // The cart changed again while it was.
let reveal = false;  // Open the drawer once the figures have settled.
let root = null;     // The cart link region, for finding the panel.
let opener = null;   // Whatever had focus before the drawer took it.

/*
 * Responses can arrive in a different order from the requests that asked for
 * them. Opening the drawer refreshes the figures, and a quantity change half a
 * second later answers sooner — so the refresh, which describes the cart as it
 * was before the change, would land last and undo it on screen.
 *
 * Every request takes a ticket before it goes out, and only a ticket newer
 * than the last one written is allowed to write. Out-of-order answers are
 * dropped rather than reordered: the newest request always describes the
 * newest cart.
 */
let issued = 0;
let written = 0;

/*
 * Changes are also serialised against each other. Each one loads the session,
 * edits it and writes the whole cart back, so two of them in flight at once —
 * two lines removed in quick succession — would race, and whichever replied
 * second would restore what the first had just taken out. This is a plain
 * mutex: take it before changing anything, release it afterwards.
 */
let tail = Promise.resolve();

function acquire() {
	const previous = tail;
	let release;
	// The tail is replaced before anything awaits, so two callers in the same
	// tick cannot both see the same predecessor.
	tail = new Promise( ( resolve ) => {
		release = resolve;
	} );
	return previous.then( () => release );
}

/* Events worth listening to:
 *  - wc-blocks_added_to_cart / _removed_from_cart — dispatched by WooCommerce's
 *    own Interactivity cart store once a change has settled on the server, and
 *    by the theme's add-to-cart handler in cart-drawer.js.
 *  - added_to_cart / removed_from_cart — jQuery events from Woo's classic
 *    archive buttons, bridged below.
 */
const NATIVE_EVENTS = [ 'wc-blocks_added_to_cart', 'wc-blocks_removed_from_cart' ];

const FOCUSABLE = [
	'a[href]',
	'button:not([disabled])',
	'input:not([disabled])',
	'[tabindex]:not([tabindex="-1"])',
].join( ',' );

/**
 * WooCommerce's own cart state, when the page happens to carry it.
 *
 * Its Interactivity store is locked, but a lock only guards registering
 * another part of the store — reading the state it published is allowed.
 *
 * Present on shop pages, where a cart-aware block put it there; absent on a
 * page like /about/, which is the whole point of this prototype. So every
 * caller treats it as a bonus and has a path without it.
 */
function wooCart() {
	try {
		return store( 'woocommerce' ).state?.cart ?? null;
	} catch ( e ) {
		return null;
	}
}

/** One request to the summary route, with or without the REST nonce. */
function ask( nonce ) {
	const headers = { Accept: 'application/json' };
	if ( nonce ) {
		headers[ 'X-WP-Nonce' ] = nonce;
	}
	return fetch( state.route, { credentials: 'same-origin', headers } );
}

/**
 * Write a server payload into the store.
 *
 * The figures are all formatted server-side — wc_price() knows the currency
 * position, the separators and the digit shaping — so nothing here reformats
 * anything. It only moves strings across.
 */
function apply( data, ticket ) {
	// An answer to a request older than one already written describes a cart
	// that has since moved on. Drop it.
	if ( ticket < written ) {
		return;
	}
	written = ticket;

	if ( typeof data.count === 'number' ) {
		state.count = data.count;
		state.empty = data.count === 0;
		state.filled = data.count > 0;
		state.label = `سبد خرید، ${ data.count } کالا`;
	}
	if ( typeof data.total === 'string' ) {
		state.total = data.total;
	}
	if ( Array.isArray( data.items ) ) {
		state.items = data.items;
	}
	syncWoo( data );
}

/**
 * Keep WooCommerce's own cart state in step with a change made in the drawer.
 *
 * This is what stops mirrorWoo() below drifting. Remove a line here and Woo's
 * copy still holds it; the next add through a product button then applies its
 * optimistic update to a cart one line too long, and the badge shows a number
 * that was never true until our own request corrects it.
 *
 * It does not refresh Woo's rendered blocks — measured: the archive's
 * "۶ در سبد خرید" labels do not follow a change either way, with this or
 * without it. Best effort: it does nothing when Woo's store is not on the
 * page, and the server's answer is treated as the truth on both sides.
 */
function syncWoo( data ) {
	const cart = wooCart();
	if ( ! cart || ! Array.isArray( cart.items ) || ! Array.isArray( data.items ) ) {
		return;
	}

	try {
		const quantities = new Map( data.items.map( ( i ) => [ i.key, i.quantity ] ) );
		cart.items = cart.items
			.filter( ( item ) => quantities.has( item.key ) )
			.map( ( item ) =>
				item.quantity === quantities.get( item.key )
					? item
					: { ...item, quantity: quantities.get( item.key ) }
			);
	} catch ( e ) {
		// Woo's state is a convenience, never a dependency.
	}
}

/**
 * Fetch the summary, coalescing bursts, then reveal the drawer if asked.
 *
 * Overlapping requests can land out of order, so a second change during a
 * request sets a flag and is served by one more round trip afterwards rather
 * than racing the first.
 */
async function load() {
	if ( busy ) {
		again = true;
		return;
	}
	busy = true;
	const ticket = ++issued;

	try {
		let response = await ask( state.nonce );

		/*
		 * A stale nonce is rejected outright with a 403, not quietly
		 * downgraded. That happens whenever a host serves this page from a
		 * cache for longer than the nonce lives. Retry once without it: the
		 * answer is then the guest cart, which is right for a guest and merely
		 * unchanged for everyone else — better than a console full of 403s and
		 * a frozen count.
		 */
		if ( response.status === 403 ) {
			response = await ask( null );
		}

		if ( response.ok ) {
			apply( await response.json(), ticket );
		}
	} catch ( e ) {
		// A failed refresh leaves the server-rendered figures in place, which
		// are stale rather than wrong. The next page load corrects them.
	} finally {
		busy = false;
	}

	if ( again ) {
		again = false;
		return load();
	}

	// Opened only now, with the new line already in it. Opening on a timer, as
	// the block mini-cart's wrapper had to, showed the previous cart first and
	// popped the new line in afterwards.
	if ( reveal ) {
		reveal = false;
		actions.open();
	}
}

/** The drawer panel, or null before the region has initialised. */
function panel() {
	return root ? root.querySelector( '.oo-cart-drawer__panel' ) : null;
}

/**
 * Change one line's quantity, or remove it at zero.
 *
 * A generator rather than an async function: the Interactivity runtime
 * restores the element scope after each yield, so getContext() still works
 * in the caller once this has awaited the network.
 */
function* change( line, quantity ) {
	if ( line.busy ) {
		return;
	}

	const key = line.key;
	const previous = line.quantity;

	line.busy = true;
	// Optimistic: the stepper moves now and the server confirms in a moment.
	// It clamps to stock, so the confirmed figure may be lower than this.
	if ( quantity > 0 ) {
		line.quantity = quantity;
	}

	// Wait for any other line's change to finish, then hold the lock until
	// this one has. The ticket is taken afterwards, so it is newer than the
	// change this one queued behind.
	const release = yield acquire();
	const ticket = ++issued;

	try {
		const response = yield fetch( state.itemRoute, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				Accept: 'application/json',
				'X-WP-Nonce': state.nonce,
			},
			body: JSON.stringify( { key, quantity } ),
		} );

		if ( ! response.ok ) {
			throw new Error( String( response.status ) );
		}

		apply( yield response.json(), ticket );
	} catch ( e ) {
		/*
		 * Writing needs a valid nonce — see the route's permission callback —
		 * and there is no safe way to retry without one, so a rejected change
		 * is simply undone. The panel's "مشاهده سبد خرید" link still works,
		 * and loading that page issues a fresh nonce.
		 */
		line.quantity = previous;
	} finally {
		line.busy = false;
		release();
	}
}

const { state, actions } = store( 'offlineops/cart', {
	actions: {
		/** The header link: a drawer when one is possible, a link otherwise. */
		toggle( event ) {
			// On the cart and checkout pages the link just goes there.
			if ( state.standalone ) {
				return;
			}
			// Leave the browser's own modifier-click behaviour alone, so
			// opening the cart in a new tab still works.
			if ( event.metaKey || event.ctrlKey || event.shiftKey || event.altKey ) {
				return;
			}

			event.preventDefault();

			if ( state.open ) {
				actions.close();
				return;
			}

			actions.open();
			// Another tab may have moved the cart on since this page rendered.
			load();
		},

		open() {
			if ( state.open || state.standalone ) {
				return;
			}

			opener = document.activeElement;
			state.open = true;
			document.documentElement.classList.add( 'oo-drawer-open' );

			// The panel is inert until state.open lands, so focus has to wait
			// for the directive to be applied.
			requestAnimationFrame( () => {
				const close = panel()?.querySelector( '.oo-cart-drawer__close' );
				if ( close ) {
					close.focus();
				}
			} );
		},

		close() {
			if ( ! state.open ) {
				return;
			}

			state.open = false;
			document.documentElement.classList.remove( 'oo-drawer-open' );

			/*
			 * Give focus back where it came from, rather than dropping it to
			 * the top of the document. The drawer can be opened without
			 * anything being focused — by adding to the cart, or by a click
			 * in a browser that does not focus links — and then the cart link
			 * itself is the right place to land: it is the control that
			 * reopens the panel.
			 */
			const back =
				opener && opener !== document.body && document.contains( opener )
					? opener
					: root?.querySelector( '.oo-cartlink__link' );

			back?.focus();
			opener = null;
		},

		/** Escape closes; Tab stays inside, as a modal dialog must. */
		onKeydown( event ) {
			if ( event.key === 'Escape' ) {
				event.preventDefault();
				actions.close();
				return;
			}

			if ( event.key !== 'Tab' ) {
				return;
			}

			const stops = Array.from(
				getElement().ref.querySelectorAll( FOCUSABLE )
			).filter( ( el ) => el.offsetParent !== null );

			if ( ! stops.length ) {
				return;
			}

			const first = stops[ 0 ];
			const last = stops[ stops.length - 1 ];

			if ( event.shiftKey && document.activeElement === first ) {
				event.preventDefault();
				last.focus();
			} else if ( ! event.shiftKey && document.activeElement === last ) {
				event.preventDefault();
				first.focus();
			}
		},

		*increase() {
			const { line } = getContext();
			// The server clamps to what is sellable anyway; this only avoids a
			// request that is certain to come back unchanged.
			if ( line.max && line.quantity >= line.max ) {
				return;
			}
			yield* change( line, line.quantity + 1 );
		},

		*decrease() {
			const { line } = getContext();
			yield* change( line, line.quantity - 1 );
		},

		*remove() {
			const { line } = getContext();
			yield* change( line, 0 );
		},

		/** @param {boolean} show Open the drawer once the figures land. */
		refresh( show = false ) {
			reveal = reveal || show;
			load();
		},
	},

	callbacks: {
		listen() {
			root = getElement().ref;

			NATIVE_EVENTS.forEach( ( name ) => {
				document.body.addEventListener( name, () =>
					actions.refresh( name === 'wc-blocks_added_to_cart' )
				);
			} );

			// Woo's classic buttons fire jQuery events, which never reach
			// addEventListener. Bridge them when jQuery is present — it is
			// not loaded on pages with no products, and there is nothing to
			// add to the cart from there anyway.
			if ( window.jQuery ) {
				window
					.jQuery( document.body )
					.on( 'added_to_cart', () => actions.refresh( true ) )
					.on( 'removed_from_cart', () => actions.refresh( false ) );
			}

			// Returning via the back/forward cache shows whatever the page
			// held when it was frozen; the cart may have moved on since.
			window.addEventListener( 'pageshow', ( event ) => {
				if ( event.persisted ) {
					actions.refresh( false );
				}
			} );
		},

		/**
		 * Move the badge the instant WooCommerce's own store does.
		 *
		 * Woo updates its cart items optimistically, before its request goes
		 * out, so the number is known a few hundred milliseconds before our
		 * own round trip can confirm it. Reading those quantities here is what
		 * subscribes this callback to them.
		 *
		 * Purely a head start: load() overwrites this with the server's figure
		 * moments later, and on pages without Woo's store this does nothing at
		 * all.
		 */
		mirrorWoo() {
			const cart = wooCart();
			if ( ! cart || ! Array.isArray( cart.items ) ) {
				return;
			}

			const count = cart.items.reduce(
				( total, item ) => total + ( item.quantity || 0 ),
				0
			);

			if ( count !== state.count ) {
				state.count = count;
				state.empty = count === 0;
				state.filled = count > 0;
				state.label = `سبد خرید، ${ count } کالا`;
			}
		},
	},
} );
