/* Paginate Woo's thumbnail strip without replacing its controls: variation
 * images, gallery swaps and the lightbox still use Woo's native gallery. */
( function ( $ ) {
	'use strict';

	var pageSize = 4;

	function init( gallery ) {
		var track = gallery.querySelector( '.flex-control-thumbs' );
		if ( ! track || track.dataset.ooReady ) {
			return;
		}
		track.dataset.ooReady = 'true';

		var thumbs = Array.from( track.children );
		var pages = Math.ceil( thumbs.length / pageSize );
		var page = 0;
		var active = -1;
		var rtl = getComputedStyle( track ).direction === 'rtl';
		var viewport = document.createElement( 'div' );
		viewport.className = 'oo-gallery-thumbs';
		track.before( viewport );
		viewport.append( track );

		var prev, next, status;
		if ( pages > 1 ) {
			var nav = document.createElement( 'div' );
			nav.className = 'oo-gallery-thumbs__nav';
			prev = arrow( offlineopsGallery.prev, rtl ? '→' : '←', -1 );
			next = arrow( offlineopsGallery.next, rtl ? '←' : '→', 1 );
			status = document.createElement( 'span' );
			status.setAttribute( 'aria-live', 'polite' );
			nav.append( prev, status, next );
			viewport.after( nav );
		}

		thumbs.forEach( function ( thumb, index ) {
			var img = thumb.querySelector( 'img' );
			var button = document.createElement( 'button' );
			button.type = 'button';
			button.setAttribute( 'aria-label', offlineopsGallery.photo.replace( '%d', index + 1 ) );
			img.before( button );
			button.append( img );
			button.addEventListener( 'click', function ( event ) {
				event.stopPropagation();
				$( img ).trigger( 'flexslider-click' );
			} );
		} );

		function arrow( label, icon, step ) {
			var button = document.createElement( 'button' );
			button.type = 'button';
			button.setAttribute( 'aria-label', label );
			button.textContent = icon;
			button.addEventListener( 'click', function () {
				var target = page + step;
				if ( target >= 0 && target < pages ) {
					showPage( target );
				}
			} );
			return button;
		}

		function showPage( target ) {
			page = target;
			track.style.setProperty( '--oo-gallery-offset', ( rtl ? 1 : -1 ) * page * 100 + '%' );
			thumbs.forEach( function ( thumb, index ) {
				thumb.inert = Math.floor( index / pageSize ) !== page;
			} );
			if ( status ) {
				prev.setAttribute( 'aria-disabled', String( page === 0 ) );
				next.setAttribute( 'aria-disabled', String( page === pages - 1 ) );
				status.textContent = offlineopsGallery.page.replace( '%1$d', page + 1 ).replace( '%2$d', pages );
			}
		}

		function syncActive() {
			var index = thumbs.findIndex( function ( thumb ) {
				return thumb.querySelector( 'img.flex-active' );
			} );
			if ( index === active ) {
				return;
			}
			active = index;
			thumbs.forEach( function ( thumb, i ) {
				thumb.querySelector( 'button' ).setAttribute( 'aria-pressed', String( i === active ) );
			} );
			if ( active !== -1 ) {
				showPage( Math.floor( active / pageSize ) );
			}
		}

		showPage( 0 );
		syncActive();
		new MutationObserver( syncActive ).observe( track, { subtree: true, attributes: true, attributeFilter: [ 'class' ] } );
	}

	$( document ).on( 'wc-product-gallery-after-init', '.oo-product-main .woocommerce-product-gallery', function () {
		init( this );
	} );
	$( function () {
		document.querySelectorAll( '.oo-product-main .woocommerce-product-gallery' ).forEach( init );
	} );
}( jQuery ) );
