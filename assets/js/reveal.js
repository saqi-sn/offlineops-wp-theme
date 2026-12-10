/*
 * Scroll reveal is opt-in after startup: only elements below the viewport
 * are hidden, so first paint and no-JavaScript rendering stay visible.
 */
( function () {
	'use strict';

	var nodes = document.querySelectorAll( '.oo-reveal, [data-reveal]' );
	if ( ! nodes.length ) {
		return;
	}

	if ( window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches || ! ( 'IntersectionObserver' in window ) ) {
		return;
	}

	var io = new IntersectionObserver(
		function ( entries ) {
			entries.forEach( function ( entry ) {
				if ( ! entry.isIntersecting ) {
					return;
				}
				var el    = entry.target,
					delay = parseInt( el.getAttribute( 'data-reveal-delay' ) || '0', 10 );

				setTimeout( function () {
					el.classList.remove( 'is-reveal-pending' );
				}, delay );

				io.unobserve( el );
			} );
		},
		{ threshold: 0 }
	);

	var belowFold = Array.prototype.filter.call( nodes, function ( el ) {
		return el.getBoundingClientRect().top >= window.innerHeight;
	} );
	belowFold.forEach( function ( el ) {
		io.observe( el );
		el.classList.add( 'is-reveal-pending' );
	} );
}() );
