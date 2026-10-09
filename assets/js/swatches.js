/*
 * Variation swatches.
 *
 * The swatches are a presentation layer over Woo's own <select>. Clicking one
 * writes to the select and fires 'change', so Woo's variation script does all
 * the real work — price, stock, gallery, validation. Woo also rewrites the
 * select's options as choices narrow, so after every one of its updates the
 * swatches are re-synced: options Woo removed are marked unavailable.
 */
( function ( $ ) {
	'use strict';

	function syncGroup( $group ) {
		var $select = $group.next( 'select' );
		if ( ! $select.length ) {
			return;
		}

		var available = [];
		$select.find( 'option' ).each( function () {
			if ( this.value ) {
				available.push( this.value );
			}
		} );
		var current = $select.val();

		$group.find( '.hb-swatch' ).each( function () {
			var $btn  = $( this ),
				value = $btn.data( 'value' ),
				ok    = available.indexOf( value ) !== -1,
				sel   = ok && value === current;

			$btn.toggleClass( 'is-unavailable', ! ok )
				.toggleClass( 'is-selected', sel )
				.attr( 'aria-pressed', sel ? 'true' : 'false' )
				.prop( 'disabled', false ); // Keep clickable: Woo resets others.
		} );
	}

	$( function () {
		var $form = $( '.variations_form' );
		if ( ! $form.length ) {
			return;
		}

		// Hide the selects only once the script is running, so the page still
		// works as plain dropdowns if this file fails to load.
		$form.addClass( 'hb-has-swatches' );

		$form.on( 'click', '.hb-swatch', function ( e ) {
			e.preventDefault();
			var $btn    = $( this ),
				$group  = $btn.closest( '.hb-swatches' ),
				$select = $group.next( 'select' ),
				value   = $btn.data( 'value' );

			if ( ! $select.length ) {
				return;
			}
			// Clicking the active swatch clears it, which is how a shopper
			// backs out of a choice without hunting for "Clear".
			$select.val( $select.val() === value ? '' : value ).trigger( 'change' );
		} );

		$form.on(
			'woocommerce_update_variation_values reset_data check_variations',
			function () {
				$form.find( '.hb-swatches' ).each( function () {
					syncGroup( $( this ) );
				} );
			}
		);

		$form.find( '.hb-swatches' ).each( function () {
			syncGroup( $( this ) );
		} );
	} );
}( jQuery ) );
