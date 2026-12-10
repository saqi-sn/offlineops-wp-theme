( function () {
	'use strict';

	document.querySelectorAll( '.oo-search__toggle' ).forEach( function ( toggle ) {
		var dialog = document.getElementById( toggle.dataset.dialog );
		if ( ! dialog || ! dialog.showModal ) {
			return;
		}
		var input = dialog.querySelector( '.oo-search__input' );
		var results = dialog.querySelector( '.oo-search__results' );
		var status = dialog.querySelector( '.oo-search__hint' );
		var all = dialog.querySelector( '.oo-search__all' );
		var timer;
		var controller;

		function cancelSearch() {
			window.clearTimeout( timer );
			if ( controller ) {
				controller.abort();
			}
		}

		function queueSearch() {
			cancelSearch();
			var term = input.value.trim();
			results.replaceChildren();
			all.hidden = true;
			if ( Array.from( term ).length < 2 ) {
				status.textContent = status.dataset.idle;
				return;
			}
			status.textContent = status.dataset.loading;
			timer = window.setTimeout( function () {
				controller = new AbortController();
				var signal = controller.signal;
				var url = new URL( dialog.dataset.endpoint, window.location.href );
				url.searchParams.set( 'q', term );
				fetch( url, { signal: signal } )
					.then( function ( response ) {
						if ( ! response.ok ) {
							throw new Error( 'Product search failed' );
						}
						return response.json();
					} )
					.then( function ( data ) {
						if ( signal.aborted ) {
							return;
						}
						results.innerHTML = data.html;
						status.textContent = data.html ? data.summary : status.dataset.empty;
						all.hidden = ! data.html;
					} )
					.catch( function () {
						if ( ! signal.aborted ) {
							status.textContent = status.dataset.error;
						}
					} );
			}, 220 );
		}

		toggle.setAttribute( 'aria-haspopup', 'dialog' );
		toggle.setAttribute( 'aria-controls', dialog.id );
		toggle.addEventListener( 'click', function ( event ) {
			if ( event.ctrlKey || event.metaKey || event.altKey || event.shiftKey ) {
				return;
			}
			event.preventDefault();
			dialog.showModal();
			queueSearch();
		} );
		dialog.querySelector( '.oo-search__close' ).addEventListener( 'click', function () { dialog.close(); } );
		dialog.addEventListener( 'cancel', function ( event ) {
			event.preventDefault();
			dialog.close();
		} );
		dialog.addEventListener( 'keydown', function ( event ) {
			if ( event.key === 'Escape' ) {
				event.preventDefault();
				dialog.close();
			}
		} );
		dialog.addEventListener( 'close', function () {
			cancelSearch();
			toggle.focus();
		} );
		input.addEventListener( 'input', function ( event ) {
			if ( ! event.isComposing ) {
				queueSearch();
			}
		} );
		input.addEventListener( 'compositionend', queueSearch );
		dialog.addEventListener( 'click', function ( event ) {
			if ( event.target === dialog ) {
				dialog.close();
			}
		} );
	} );
}() );
