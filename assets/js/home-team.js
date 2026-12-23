/**
 * Horizon Store - Our Team slider (vanilla JS, no dependencies).
 */
( function () {
	'use strict';

	var params = window.tbTeamParams || {};

	function smoothScrollTo( track, targetLeft, duration, onDone ) {
		if ( track._tbScrollRaf ) {
			window.cancelAnimationFrame( track._tbScrollRaf );
			track._tbScrollRaf = null;
		}
		var maxScroll = Math.max( 0, track.scrollWidth - track.clientWidth );
		var dest = Math.max( 0, Math.min( maxScroll, targetLeft ) );
		var startLeft = track.scrollLeft;
		var delta = dest - startLeft;
		if ( Math.abs( delta ) < 1 ) {
			if ( onDone ) {
				onDone();
			}
			return;
		}
		var prevSnap = track.style.scrollSnapType;
		var prevBehavior = track.style.scrollBehavior;
		track.style.scrollSnapType = 'none';
		track.style.scrollBehavior = 'auto';
		var startTime = null;

		function tick( now ) {
			if ( startTime === null ) {
				startTime = now;
			}
			var elapsed = now - startTime;
			var progress = Math.min( 1, elapsed / duration );
			var eased = 1 - Math.pow( 1 - progress, 3 );
			track.scrollLeft = startLeft + delta * eased;
			if ( progress < 1 ) {
				track._tbScrollRaf = window.requestAnimationFrame( tick );
			} else {
				track._tbScrollRaf = null;
				track.scrollLeft = dest;
				track.style.scrollSnapType = prevSnap;
				track.style.scrollBehavior = prevBehavior;
				if ( onDone ) {
					onDone();
				}
			}
		}

		track._tbScrollRaf = window.requestAnimationFrame( tick );
	}

	function initSlider( root ) {
		if ( root.tbTeamInit ) {
			return;
		}
		root.tbTeamInit = true;

		var track = root.querySelector( '.tb-team__track' );
		var cards = track ? track.children : [];
		if ( ! track || ! cards.length ) {
			return;
		}

		var prev = root.querySelector( '.tb-team__prev' );
		var next = root.querySelector( '.tb-team__next' );
		var dotsWrap = root.querySelector( '.tb-team__dots' );
		var autoplay = root.getAttribute( 'data-autoplay' ) === 'true';
		var speed = parseInt( root.getAttribute( 'data-speed' ), 10 ) || 5000;
		var timer = null;
		var paused = false;
		var activeIdx = 0;

		function perView() {
			var w = cards[ 0 ].getBoundingClientRect().width;
			return w ? Math.max( 1, Math.round( track.clientWidth / w ) ) : 1;
		}

		function step() {
			return cards.length > 1 ? cards[ 1 ].offsetLeft - cards[ 0 ].offsetLeft : track.clientWidth;
		}

		function positions() {
			return Math.max( 1, cards.length - perView() + 1 );
		}

		function maxScroll() {
			return Math.max( 0, track.scrollWidth - track.clientWidth );
		}

		function syncFromScroll() {
			var total = positions();
			if ( total <= 1 ) {
				activeIdx = 0;
				return;
			}
			var maxS = maxScroll();
			if ( maxS > 0 && track.scrollLeft >= maxS - 2 ) {
				activeIdx = total - 1;
			} else {
				var s = step() || 1;
				activeIdx = Math.max( 0, Math.min( total - 1, Math.round( track.scrollLeft / s ) ) );
			}
		}

		function goTo( idx ) {
			var total = positions();
			if ( total <= 1 ) {
				return;
			}
			idx = ( ( idx % total ) + total ) % total;
			activeIdx = idx;
			updateDots();
			var targetLeft = idx === total - 1 ? maxScroll() : idx * step();
			smoothScrollTo( track, targetLeft, 550, updateDots );
		}

		function buildDots() {
			if ( ! dotsWrap ) {
				return;
			}
			dotsWrap.innerHTML = '';
			var total = positions();
			dotsWrap.hidden = total < 2;
			if ( activeIdx >= total ) {
				activeIdx = total - 1;
			}
			for ( var i = 0; i < total; i++ ) {
				var dot = document.createElement( 'button' );
				dot.type = 'button';
				dot.className = 'tb-team__dot';
				dot.setAttribute( 'aria-label', ( params.goTo || 'Go to slide %d' ).replace( '%d', i + 1 ) );
				dot.addEventListener( 'click', goTo.bind( null, i ) );
				dotsWrap.appendChild( dot );
			}
			updateDots();
		}

		function updateDots() {
			if ( ! dotsWrap ) {
				return;
			}
			Array.prototype.forEach.call( dotsWrap.children, function ( d, i ) {
				d.setAttribute( 'aria-current', i === activeIdx ? 'true' : 'false' );
			} );
		}

		function start() {
			stop();
			if ( autoplay && positions() > 1 ) {
				timer = setInterval( function () {
					if ( ! paused ) {
						goTo( activeIdx + 1 );
					}
				}, speed );
			}
		}

		function stop() {
			if ( timer ) {
				clearInterval( timer );
				timer = null;
			}
		}

		if ( prev ) {
			prev.addEventListener( 'click', function () {
				goTo( activeIdx - 1 );
				start();
			} );
		}
		if ( next ) {
			next.addEventListener( 'click', function () {
				goTo( activeIdx + 1 );
				start();
			} );
		}

		track.addEventListener( 'keydown', function ( e ) {
			if ( e.target !== track ) {
				return;
			}
			if ( e.key === 'ArrowRight' ) {
				e.preventDefault();
				goTo( activeIdx + 1 );
			} else if ( e.key === 'ArrowLeft' ) {
				e.preventDefault();
				goTo( activeIdx - 1 );
			}
		} );

		var scrollTimer;
		track.addEventListener( 'scroll', function () {
			if ( track._tbScrollRaf ) {
				return;
			}
			clearTimeout( scrollTimer );
			scrollTimer = setTimeout( function () {
				syncFromScroll();
				updateDots();
			}, 80 );
		}, { passive: true } );

		root.addEventListener( 'mouseenter', function () {
			paused = true;
		} );
		root.addEventListener( 'mouseleave', function () {
			paused = false;
		} );
		root.addEventListener( 'focusin', function () {
			paused = true;
		} );
		root.addEventListener( 'focusout', function () {
			paused = false;
		} );

		var resizeTimer;
		window.addEventListener( 'resize', function () {
			clearTimeout( resizeTimer );
			resizeTimer = setTimeout( function () {
				buildDots();
				start();
			}, 150 );
		} );

		buildDots();
		start();
	}

	function boot( scope ) {
		Array.prototype.forEach.call( ( scope || document ).querySelectorAll( '[data-tb-team-slider]' ), initSlider );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			boot();
		} );
	} else {
		boot();
	}

	// Re-init after Customizer selective refresh.
	if ( window.wp && wp.customize && wp.customize.selectiveRefresh ) {
		wp.customize.selectiveRefresh.bind( 'partial-content-rendered', function ( placement ) {
			if ( ( placement.partial.id === 'tb_home_team' || placement.partial.id === 'tb_home_team_render' ) && placement.container ) {
				boot( placement.container[ 0 ] );
			}
		} );
	}
} )();
