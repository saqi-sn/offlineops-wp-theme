/*
 * Hero slider.
 *
 * Built on CSS scroll-snap rather than transforms. Under RTL a transform
 * slider needs its own sign-flipped maths and breaks the moment the document
 * direction changes; native scrolling already knows which way "next" is, and
 * it keeps touch swiping, keyboard scrolling and scrollbars working for free.
 *
 * Autoplay stops permanently on any real interaction, pauses while the tab is
 * hidden or the pointer is over it, and never starts under reduced motion.
 */
( function () {
	'use strict';

	var reduced = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	function initSlider( root ) {
		var track = root.querySelector( '.hb-slider__track' ),
			slides = Array.prototype.slice.call( root.querySelectorAll( '.hb-slider__slide' ) ),
			dots   = Array.prototype.slice.call( root.querySelectorAll( '.hb-slider__dot' ) ),
			arrows = Array.prototype.slice.call( root.querySelectorAll( '.hb-slider__arrow' ) );

		if ( ! track || slides.length < 2 ) {
			return;
		}

		var index = 0,
			timer = null,
			stopped = false,
			DELAY = 6000;

		// Scroll by the measured gap between the target slide and the track,
		// rather than to an absolute offsetLeft. offsetLeft assumes a
		// left-to-right origin; under RTL the first slide sits at the right
		// and scrollLeft starts at 0 and goes negative, so the absolute form
		// computed 0 and the track never moved. A relative scroll is correct
		// in both directions.
		function goTo( i, smooth ) {
			index = ( i + slides.length ) % slides.length;
			var delta = slides[ index ].getBoundingClientRect().left -
			            track.getBoundingClientRect().left;
			track.scrollBy( {
				left: delta,
				behavior: ( smooth && ! reduced ) ? 'smooth' : 'auto'
			} );
			paint();
		}

		function paint() {
			dots.forEach( function ( d, i ) {
				var on = i === index;
				d.classList.toggle( 'is-active', on );
				d.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			} );
		}

		function start() {
			if ( stopped || reduced || timer ) {
				return;
			}
			timer = setInterval( function () {
				goTo( index + 1, true );
			}, DELAY );
		}

		function pause() {
			clearInterval( timer );
			timer = null;
		}

		// A deliberate interaction means the visitor is driving now.
		function stopForGood() {
			stopped = true;
			pause();
		}

		arrows.forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				stopForGood();
				goTo( index + ( btn.dataset.dir === 'next' ? 1 : -1 ), true );
			} );
		} );

		dots.forEach( function ( dot ) {
			dot.addEventListener( 'click', function () {
				stopForGood();
				goTo( parseInt( dot.dataset.index, 10 ), true );
			} );
		} );

		// Keep the dots honest when the visitor swipes or scrolls the track.
		var scrollTimer = null;
		track.addEventListener( 'scroll', function () {
			clearTimeout( scrollTimer );
			scrollTimer = setTimeout( function () {
				// Same reasoning as goTo: compare rendered positions, which
				// are direction-agnostic, not offsetLeft against scrollLeft.
				var trackLeft = track.getBoundingClientRect().left,
					nearest = 0,
					best = Infinity;
				slides.forEach( function ( s, i ) {
					var d = Math.abs( s.getBoundingClientRect().left - trackLeft );
					if ( d < best ) {
						best = d;
						nearest = i;
					}
				} );
				if ( nearest !== index ) {
					index = nearest;
					paint();
				}
			}, 90 );
		}, { passive: true } );

		root.addEventListener( 'mouseenter', pause );
		root.addEventListener( 'mouseleave', start );
		root.addEventListener( 'focusin', stopForGood );

		document.addEventListener( 'visibilitychange', function () {
			if ( document.hidden ) {
				pause();
			} else {
				start();
			}
		} );

		root.addEventListener( 'keydown', function ( e ) {
			if ( e.key !== 'ArrowLeft' && e.key !== 'ArrowRight' ) {
				return;
			}
			e.preventDefault();
			stopForGood();
			// In RTL, ArrowLeft advances; let the document direction decide.
			var rtl  = getComputedStyle( root ).direction === 'rtl',
				fwd  = rtl ? e.key === 'ArrowLeft' : e.key === 'ArrowRight';
			goTo( index + ( fwd ? 1 : -1 ), true );
		} );

		if ( root.dataset.autoplay === '1' ) {
			start();
		}
		paint();
	}

	document.querySelectorAll( '.hb-slider' ).forEach( initSlider );
}() );
