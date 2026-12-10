/*
 * Add to cart, then open the mini-cart drawer once it actually holds the item.
 *
 * Adding is two sequential round trips and cannot be made one: the POST adds
 * the item, then the Mini Cart block re-reads the Store API to learn about it.
 * Opening the drawer on a timer meant it appeared before that second trip
 * landed, so it showed the previous cart and the new line popped in later.
 *
 * So: spinner on the button for the whole wait, and the drawer opens only
 * once the mini cart's own total/count has actually changed. A MutationObserver
 * is used rather than a longer timer because it tracks the real event and
 * stays fast on a quick connection; the timeout is only a safety net for a
 * cart whose displayed total legitimately does not change.
 *
 * The POST's product_id must be the VARIATION id for a variable product:
 * WC_AJAX::add_to_cart resolves the id, and when it is a variation it swaps
 * in the parent and reads the attributes itself. Posting the parent makes it
 * return "please choose product options" plus a redirect.
 */
( function ( $ ) {
	'use strict';

	var SETTLE_TIMEOUT = 4000;

	function cartSignature() {
		var amount = document.querySelector( '.wc-block-mini-cart__amount' ),
			badge  = document.querySelector( '.wc-block-mini-cart__badge' );
		return ( amount ? amount.textContent.trim() : '' ) + '|' +
		       ( badge ? badge.textContent.trim() : '' );
	}

	function openDrawer() {
		var btn = document.querySelector( '.wc-block-mini-cart__button' );
		if ( btn && 'true' !== btn.getAttribute( 'aria-expanded' ) ) {
			btn.click();
		}
	}

	function notifyBlocks() {
		document.body.dispatchEvent(
			new CustomEvent( 'wc-blocks_added_to_cart', { bubbles: true } )
		);
	}

	/** Resolve once the mini cart reflects a change, or the safety net fires. */
	function whenCartSettles( previous ) {
		return new Promise( function ( resolve ) {
			var root = document.querySelector( '.wc-block-mini-cart' );
			if ( ! root || cartSignature() !== previous ) {
				resolve();
				return;
			}
			var done = function () {
				observer.disconnect();
				window.clearTimeout( timer );
				resolve();
			};
			var observer = new MutationObserver( function () {
				if ( cartSignature() !== previous ) {
					done();
				}
			} );
			observer.observe( root, {
				subtree: true, childList: true, characterData: true,
			} );
			var timer = window.setTimeout( done, SETTLE_TIMEOUT );
		} );
	}

	function setBusy( $btn, busy ) {
		$btn.toggleClass( 'oo-is-loading', busy )
			.attr( 'aria-busy', busy ? 'true' : 'false' )
			.prop( 'disabled', busy );
	}

	// Woo's own archive buttons: it already did the POST, so only the second
	// trip remains to wait for.
	$( document.body ).on( 'added_to_cart', function ( e, fragments, hash, $btn ) {
		var previous = cartSignature();
		notifyBlocks();
		whenCartSettles( previous ).then( function () {
			if ( $btn && $btn.length ) {
				setBusy( $( $btn ), false );
			}
			openDrawer();
		} );
	} );

	// The single product form, which Woo does not AJAX at all.
	$( function () {
		var $form = $( 'form.cart' ).not( '.grouped_form' );
		if ( ! $form.length || typeof offlineopsCart === 'undefined' ) {
			return;
		}

		$form.on( 'submit.offlineops', function ( e ) {
			var $f   = $( this ),
				$btn = $f.find( '.single_add_to_cart_button' );

			// Woo disables the button until a variation is chosen; let its own
			// validation speak rather than posting something it will reject.
			if ( $btn.hasClass( 'disabled' ) || $btn.is( ':disabled' ) ) {
				return;
			}

			var payload = {},
				variationId = 0;

			$f.serializeArray().forEach( function ( field ) {
				if ( 'add-to-cart' === field.name || 'product_id' === field.name ) {
					return;
				}
				if ( 'variation_id' === field.name ) {
					variationId = parseInt( field.value, 10 ) || 0;
					return;
				}
				payload[ field.name ] = field.value;
			} );

			var parentId = parseInt(
				$f.find( '[name="add-to-cart"]' ).val() ||
				$f.find( '[name="product_id"]' ).val() ||
				$btn.val(), 10
			) || 0;

			payload.product_id = variationId || parentId;
			if ( ! payload.product_id ) {
				return; // Nothing postable; let the browser submit normally.
			}
			payload.quantity = payload.quantity || 1;

			e.preventDefault();

			var previous = cartSignature();
			setBusy( $btn, true );

			$.post( offlineopsCart.ajaxUrl, payload )
				.done( function ( res ) {
					if ( res && res.error ) {
						// Let Woo render its own message rather than failing
						// quietly. Unbind first so this cannot loop.
						$f.off( 'submit.offlineops' );
						$f.trigger( 'submit' );
						return;
					}
					notifyBlocks();
					whenCartSettles( previous ).then( function () {
						setBusy( $btn, false );
						openDrawer();
						$( document.body ).trigger(
							'wc_fragment_refresh'
						);
					} );
				} )
				.fail( function () {
					$f.off( 'submit.offlineops' );
					$f.trigger( 'submit' );
				} );
		} );
	} );
}( jQuery ) );
