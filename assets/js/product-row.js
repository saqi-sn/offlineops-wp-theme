/*
 * Product and category row arrows.
 *
 * A progressive enhancement: the row is already a native horizontal scroller
 * in CSS, so swipe, trackpad, scrollbar and keyboard all work with this file
 * absent. All it adds is a pair of buttons for people on a mouse, who have no
 * obvious way to scroll sideways.
 *
 * Every movement is a measured delta, never an absolute offset. Under RTL the
 * first card sits at the right and scrollLeft starts at 0 and runs negative,
 * so scrolling "to" a computed position lands at 0 and nothing moves. Reading
 * rendered positions and scrolling by the difference is correct in both
 * directions, which is the same approach the hero slider takes.
 */
( function () {
	'use strict';

	var reduced = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;


	function initRow( row ) {
		var categories = row.classList.contains( 'oo-categories' );
		var track = row.querySelector( categories ? '.oo-cats' : '.wc-block-product-template' );

		if ( ! track || track.children.length < 2 ) {
			return;
		}

		var rtl = getComputedStyle( track ).direction === 'rtl';

		var nav = document.createElement( 'div' );
		nav.className = 'oo-row__nav';

		var prev = button( 'prev', categories ? 'دسته‌بندی‌های قبلی' : 'محصولات قبلی' );
		var next = button( 'next', categories ? 'دسته‌بندی‌های بعدی' : 'محصولات بعدی' );

		// Visual order is prev then next; under RTL the browser flips the
		// flex row, so "previous" still sits on the side it should.
		nav.appendChild( prev );
		nav.appendChild( next );
		track.parentNode.insertBefore( nav, track );

		function step() {
			// One card plus its gap, derived from the cards themselves rather
			// than from the CSS, so the two cannot drift apart.
			var first = track.children[ 0 ],
				second = track.children[ 1 ];

			if ( ! second ) {
				return first.getBoundingClientRect().width;
			}
			return Math.abs(
				second.getBoundingClientRect().left -
				first.getBoundingClientRect().left
			);
		}

		function move( dir ) {
			var amount = step() * ( dir === 'next' ? 1 : -1 );

			// In RTL "next" means moving towards decreasing scrollLeft. The
			// document direction decides the sign, not the arrow's label.
			if ( rtl ) {
				amount = -amount;
			}

			track.scrollBy( {
				left: amount,
				behavior: reduced ? 'auto' : 'smooth'
			} );
		}

		function paint() {
			// Compare against the scrollable range rather than a sign, which
			// differs between directions. A small tolerance absorbs the
			// sub-pixel values fractional card widths produce.
			var max = track.scrollWidth - track.clientWidth,
				pos = Math.abs( track.scrollLeft );

			nav.hidden = max <= 2;
			prev.disabled = pos <= 2;
			next.disabled = pos >= max - 2;
		}

		prev.addEventListener( 'click', function () { move( 'prev' ); } );
		next.addEventListener( 'click', function () { move( 'next' ); } );

		var t = null;
		track.addEventListener( 'scroll', function () {
			clearTimeout( t );
			t = setTimeout( paint, 80 );
		}, { passive: true } );

		if ( typeof ResizeObserver !== 'undefined' ) {
			new ResizeObserver( paint ).observe( track );
		} else {
			window.addEventListener( 'resize', paint );
		}

		paint();
	}

	function button( dir, label ) {
		var b = document.createElement( 'button' );
		b.type = 'button';
		b.className = 'oo-row__arrow';
		b.dataset.dir = dir;
		b.setAttribute( 'aria-label', label );
		b.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M9 5l7 7-7 7"/></svg>';
		return b;
	}

	function start() {
		document.querySelectorAll( '.oo-row, .oo-categories' ).forEach( initRow );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
}() );
