/*
 * Open the mini-cart drawer whenever something is added to the cart.
 *
 * Two paths reach here:
 *  - Archive "add to cart" buttons, which Woo already handles over AJAX and
 *    which fire the jQuery event 'added_to_cart'.
 *  - The single product form, which Woo does NOT AJAX: it is a normal POST
 *    that reloads the page, and a reload cannot open a drawer. That form is
 *    intercepted here and posted to Woo's own wc-ajax endpoint instead, so
 *    variation, quantity and server-side validation behave identically.
 *
 * The drawer itself is opened by clicking the mini-cart block's own button
 * rather than by manipulating its internals, because the block is React and
 * its markup is not a stable API.
 */
( function ( $ ) {
	'use strict';

	function openDrawer() {
		var btn = document.querySelector( '.wc-block-mini-cart__button' );
		if ( ! btn ) {
			return;
		}
		// Already open: the block sets aria-expanded on its own button.
		if ( 'true' === btn.getAttribute( 'aria-expanded' ) ) {
			return;
		}
		btn.click();
	}

	// Path 1: Woo's own AJAX buttons.
	$( document.body ).on( 'added_to_cart', function () {
		openDrawer();
	} );

	// Path 2: the single product form.
	$( function () {
		var $form = $( 'form.cart' ).filter( function () {
			// Grouped products post multiple ids and are left to Woo.
			return ! $( this ).hasClass( 'grouped_form' );
		} );
		if ( ! $form.length || typeof hirbodCart === 'undefined' ) {
			return;
		}

		$form.on( 'submit', function ( e ) {
			var $f   = $( this ),
				$btn = $f.find( '.single_add_to_cart_button' );

			// Let Woo handle a disabled state (no variation chosen yet).
			if ( $btn.hasClass( 'disabled' ) ) {
				return;
			}

			e.preventDefault();
			$btn.addClass( 'loading' ).prop( 'disabled', true );

			// Woo's wc-ajax add_to_cart reads product_id / variation_id /
			// quantity. The form posts the product id as "add-to-cart", so
			// serializing it verbatim silently adds nothing.
			var data = $f.serializeArray(),
				payload = {};
			data.forEach( function ( f ) {
				if ( f.name === 'add-to-cart' ) {
					payload.product_id = f.value;
				} else {
					payload[ f.name ] = f.value;
				}
			} );
			if ( ! payload.product_id ) {
				payload.product_id = $btn.val() || $f.find( '[name="add-to-cart"]' ).val();
			}
			if ( ! payload.quantity ) {
				payload.quantity = 1;
			}

			$.post( hirbodCart.ajaxUrl, payload )
				.done( function ( res ) {
					if ( res && res.error && res.product_url ) {
						// Woo wants a redirect (e.g. missing required input).
						window.location = res.product_url;
						return;
					}
					$( document.body ).trigger( 'wc_fragment_refresh' );
					$( document.body ).trigger(
						'added_to_cart',
						[ res && res.fragments, res && res.cart_hash, $btn ]
					);
				} )
				.fail( function () {
					// Fall back to a normal submit rather than silently failing.
					$f.off( 'submit' ).trigger( 'submit' );
				} )
				.always( function () {
					$btn.removeClass( 'loading' ).prop( 'disabled', false );
				} );
		} );
	} );
}( jQuery ) );
