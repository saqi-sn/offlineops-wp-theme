/*
 * Scroll reveal. Adds .is-visible to .oo-reveal elements as they enter view.
 * .oo-reveal is the hook patterns use, because the block editor exposes a
 * className field but not arbitrary data attributes.
 * No-ops entirely when the visitor prefers reduced motion, and reveals
 * everything up front if IntersectionObserver is unavailable, so content is
 * never hidden by a failure.
 */
( function () {
	'use strict';

	var nodes = document.querySelectorAll( '.oo-reveal, [data-reveal]' );
	if ( ! nodes.length ) {
		return;
	}

	var reduced = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	function showAll() {
		Array.prototype.forEach.call( nodes, function ( el ) {
			el.classList.add( 'is-visible' );
		} );
	}

	if ( reduced || ! ( 'IntersectionObserver' in window ) ) {
		showAll();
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
					el.classList.add( 'is-visible' );
				}, delay );

				io.unobserve( el );
			} );
		},
		{ rootMargin: '0px 0px -12% 0px', threshold: 0.1 }
	);

	Array.prototype.forEach.call( nodes, function ( el ) {
		io.observe( el );
	} );
}() );
