( function () {
	'use strict';

	var collectionSelector = '.wp-block-woocommerce-product-collection';
	var trackSelector = '.wc-block-product-template';
	var linkSelector = '.oo-category-more__link';

	document.addEventListener( 'click', async function ( event ) {
		var link = event.target.closest( linkSelector );
		if ( ! link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey ) {
			return;
		}

		var collection = link.closest( collectionSelector );
		var track = collection && collection.querySelector( trackSelector );
		var status = link.parentElement.querySelector( '[role="status"]' );
		var url = new URL( link.href );
		if ( ! track || ! status || url.origin !== window.location.origin ) {
			return;
		}

		event.preventDefault();
		if ( link.getAttribute( 'aria-disabled' ) === 'true' ) {
			return;
		}
		link.setAttribute( 'aria-disabled', 'true' );
		track.setAttribute( 'aria-busy', 'true' );
		status.classList.add( 'screen-reader-text' );
		status.textContent = '';

		try {
			var response = await fetch( url, { credentials: 'same-origin', mode: 'same-origin' } );
			if ( ! response.ok ) {
				throw new Error( 'Could not load next page' );
			}
			var doc = new DOMParser().parseFromString( await response.text(), 'text/html' );
			// A filter or sort can replace the collection while the request is pending.
			if ( ! link.isConnected || ! track.isConnected ) {
				return;
			}
			var nextLink = doc.querySelector( collectionSelector + ' ' + linkSelector );
			var nextCollection = nextLink ? nextLink.closest( collectionSelector ) : doc.querySelector( collectionSelector + ' .oo-category-more' )?.closest( collectionSelector );
			var nextTrack = nextCollection && nextCollection.querySelector( trackSelector );
			var cards = nextTrack ? Array.from( nextTrack.children ).filter( function ( card ) {
				return card.matches( 'li.wc-block-product' );
			} ) : [];
			if ( ! cards.length ) {
				throw new Error( 'No products in next page' );
			}
			var href = nextLink ? new URL( nextLink.getAttribute( 'href' ), response.url || url ) : null;
			if ( href && ( href.origin !== url.origin || href.href === url.href ) ) {
				throw new Error( 'Invalid next page' );
			}
			var fragment = document.createDocumentFragment();
			cards.forEach( function ( card ) {
				fragment.append( card );
			} );
			track.append( fragment );
			if ( document.activeElement === link ) {
				cards[0].querySelector( 'a[href]' )?.focus( { preventScroll: true } );
			}
			if ( href ) {
				link.href = href.href;
			} else {
				link.remove();
			}
			status.textContent = href ? status.dataset.loaded : status.dataset.finished;
		} catch ( error ) {
			status.textContent = status.dataset.error;
			status.classList.remove( 'screen-reader-text' );
		} finally {
			link.removeAttribute( 'aria-disabled' );
			track.removeAttribute( 'aria-busy' );
		}
	} );
}() );
