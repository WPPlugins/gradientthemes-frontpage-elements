/**
 * Horizon Store - FAQ accordion (vanilla JS, no dependencies).
 * Keyboard: Enter / Space toggle (native button), ArrowUp / ArrowDown move, Home / End jump.
 */
( function () {
	'use strict';

	var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	function setOpen( trigger, open ) {
		var panel = document.getElementById( trigger.getAttribute( 'aria-controls' ) );
		var item = trigger.closest( '.tb-faq__item' );
		if ( ! panel || ( trigger.getAttribute( 'aria-expanded' ) === 'true' ) === open ) {
			return;
		}

		trigger.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		if ( item ) {
			item.classList.toggle( 'is-open', open );
		}

		if ( reduceMotion ) {
			panel.hidden = ! open;
			panel.style.height = '';
			return;
		}

		if ( open ) {
			panel.hidden = false;
			var target = panel.scrollHeight;
			panel.style.height = '0px';
			panel.offsetHeight; // eslint-disable-line no-unused-expressions
			panel.style.height = target + 'px';
		} else {
			panel.style.height = panel.scrollHeight + 'px';
			panel.offsetHeight; // eslint-disable-line no-unused-expressions
			panel.style.height = '0px';
		}

		var done = function ( e ) {
			if ( e && e.target !== panel ) {
				return;
			}
			panel.removeEventListener( 'transitionend', done );
			clearTimeout( timer );
			if ( trigger.getAttribute( 'aria-expanded' ) !== 'true' ) {
				panel.hidden = true;
			}
			panel.style.height = '';
		};
		var timer = setTimeout( done, 450 );
		panel.addEventListener( 'transitionend', done );
	}

	function init( root ) {
		var multiple = root.getAttribute( 'data-multiple' ) === 'true';
		var triggers = Array.prototype.slice.call( root.querySelectorAll( '.tb-faq__trigger' ) );

		triggers.forEach( function ( trigger, index ) {
			trigger.addEventListener( 'click', function () {
				var open = trigger.getAttribute( 'aria-expanded' ) !== 'true';
				if ( open && ! multiple ) {
					triggers.forEach( function ( other ) {
						if ( other !== trigger ) {
							setOpen( other, false );
						}
					} );
				}
				setOpen( trigger, open );
			} );

			trigger.addEventListener( 'keydown', function ( e ) {
				var next = null;
				switch ( e.key ) {
					case 'ArrowDown':
					case 'ArrowRight':
						next = triggers[ ( index + 1 ) % triggers.length ];
						break;
					case 'ArrowUp':
					case 'ArrowLeft':
						next = triggers[ ( index - 1 + triggers.length ) % triggers.length ];
						break;
					case 'Home':
						next = triggers[ 0 ];
						break;
					case 'End':
						next = triggers[ triggers.length - 1 ];
						break;
					// Enter / Space: handled natively by <button> (fires "click").
					default:
						return;
				}
				e.preventDefault();
				next.focus();
			} );
		} );
	}

	function boot() {
		Array.prototype.forEach.call( document.querySelectorAll( '[data-tb-faq]' ), init );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
} )();
