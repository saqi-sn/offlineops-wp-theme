/*
 * Open the mini-cart drawer whenever something is added to the cart.
 *
 * Two paths reach here:
 *  - Archive buttons, which Woo already handles over AJAX and which fire the
 *    jQuery event 'added_to_cart'.
 *  - The single product form, which Woo does NOT AJAX: it is a normal POST
 *    that reloads the page, and a reload cannot open a drawer. That form is
 *    intercepted here and posted to Woo's own wc-ajax endpoint instead.
 *
 * The endpoint's product_id must be the VARIATION id for a variable product,
 * not the parent: WC_AJAX::add_to_cart looks the id up, and when it resolves
 * to a variation it swaps in the parent and reads the attributes off it
 * itself. Posting the parent id makes it fall through to "please choose
 * product options" and hand back a redirect.
 *
 * The Mini Cart block is React and reads the Store API, so it does not notice
 * a legacy-AJAX add. It listens for the DOM event 'wc-blocks_added_to_cart',
 * which is dispatched below so the badge and contents refresh.
 */
( function ( $ ) {
	'use strict';

	function openDrawer() {
		var btn = document.querySelector( '.wc-block-mini-cart__button' );
		if ( ! btn || 'true' === btn.getAttribute( 'aria-expanded' ) ) {
			return;
		}
		btn.click();
	}

	function notifyBlocks() {
		// Tell the block-based mini cart to re-read the Store API cart.
		document.body.dispatchEvent(
			new CustomEvent( 'wc-blocks_added_to_cart', { bubbles: true } )
		);
	}

	// Path 1: Woo's own AJAX buttons on archives.
	$( document.body ).on( 'added_to_cart', function () {
		notifyBlocks();
		// Let the block pick up the new cart before the drawer paints.
		window.setTimeout( openDrawer, 120 );
	} );

	// Path 2: the single product form.
	$( function () {
		var $form = $( 'form.cart' ).not( '.grouped_form' );
		if ( ! $form.length || typeof hirbodCart === 'undefined' ) {
			return;
		}

		$form.on( 'submit.hirbod', function ( e ) {
			var $f   = $( this ),
				$btn = $f.find( '.single_add_to_cart_button' );

			// Woo disables the button until a variation is chosen; let it
			// handle that case so the shopper sees its own validation.
			if ( $btn.hasClass( 'disabled' ) || $btn.is( ':disabled' ) ) {
				return;
			}

			var payload = {},
				variationId = 0;

			$f.serializeArray().forEach( function ( field ) {
				if ( field.name === 'add-to-cart' || field.name === 'product_id' ) {
					return; // Resolved below.
				}
				if ( field.name === 'variation_id' ) {
					variationId = parseInt( field.value, 10 ) || 0;
					return;
				}
				payload[ field.name ] = field.value;
			} );

			var parentId = parseInt(
				$f.find( '[name="add-to-cart"]' ).val() ||
				$f.find( '[name="product_id"]' ).val() ||
				$btn.val(),
				10
			) || 0;

			// Variation id wins; see the note at the top of this file.
			payload.product_id = variationId || parentId;
			if ( ! payload.product_id ) {
				return; // Nothing we can post; let the browser submit.
			}
			if ( ! payload.quantity ) {
				payload.quantity = 1;
			}

			e.preventDefault();
			$btn.addClass( 'loading' ).prop( 'disabled', true );

			$.post( hirbodCart.ajaxUrl, payload )
				.done( function ( res ) {
					if ( res && res.error ) {
						// Fall back to a full submit so Woo can render its own
						// message, rather than failing silently. The namespaced
						// handler is removed first so this cannot loop.
						$f.off( 'submit.hirbod' );
						$f.trigger( 'submit' );
						return;
					}
					$( document.body ).trigger(
						'added_to_cart',
						[ res && res.fragments, res && res.cart_hash, $btn ]
					);
				} )
				.fail( function () {
					$f.off( 'submit.hirbod' );
					$f.trigger( 'submit' );
				} )
				.always( function () {
					$btn.removeClass( 'loading' ).prop( 'disabled', false );
				} );
		} );
	} );
}( jQuery ) );
