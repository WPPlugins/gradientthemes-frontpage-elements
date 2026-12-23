/**
 * FrontPage Elements - Vanilla JS for Post Slider & FAQ Accordion
 *
 * Zero dependencies. Accessible keyboard & pointer controls for:
 * - [gradientthemes_frontpage_elements_post_slider] carousel navigation (prev/next buttons, dots, arrow keys)
 * - [gradientthemes_frontpage_elements_faq] accordion interaction
 */
( function () {
	'use strict';

	/**
	 * Initialize an individual Post Slider instance.
	 *
	 * @param {HTMLElement} sliderEl Root slider element.
	 */
	function gradientthemesFrontpageElementsInitSlider( sliderEl ) {
		var slides = Array.prototype.slice.call(
			sliderEl.querySelectorAll( '[data-gtfe-slide]' )
		);

		if ( slides.length <= 1 ) {
			return;
		}

		var prevBtn = sliderEl.querySelector( '[data-gtfe-slider-prev]' );
		var nextBtn = sliderEl.querySelector( '[data-gtfe-slider-next]' );
		var dots = Array.prototype.slice.call(
			sliderEl.querySelectorAll( '[data-gtfe-slider-dot]' )
		);
		var currentIndex = 0;

		/**
		 * Activate slide by index.
		 *
		 * @param {number} targetIndex Slide index to show.
		 */
		function goToSlide( targetIndex ) {
			var total = slides.length;
			var nextIndex = ( ( targetIndex % total ) + total ) % total;

			slides.forEach( function ( slide, idx ) {
				var isActive = idx === nextIndex;
				slide.classList.toggle( 'is-active', isActive );
				slide.setAttribute( 'aria-hidden', isActive ? 'false' : 'true' );

				var focusables = slide.querySelectorAll( 'a, button' );
				Array.prototype.forEach.call( focusables, function ( el ) {
					el.setAttribute( 'tabindex', isActive ? '0' : '-1' );
				} );
			} );

			dots.forEach( function ( dot, idx ) {
				var isActive = idx === nextIndex;
				dot.classList.toggle( 'is-active', isActive );
				dot.setAttribute( 'aria-selected', isActive ? 'true' : 'false' );
			} );

			currentIndex = nextIndex;
		}

		if ( prevBtn ) {
			prevBtn.addEventListener( 'click', function () {
				goToSlide( currentIndex - 1 );
			} );
		}

		if ( nextBtn ) {
			nextBtn.addEventListener( 'click', function () {
				goToSlide( currentIndex + 1 );
			} );
		}

		dots.forEach( function ( dot ) {
			dot.addEventListener( 'click', function () {
				var indexAttr = parseInt(
					dot.getAttribute( 'data-gtfe-slider-dot' ),
					10
				);
				if ( ! isNaN( indexAttr ) ) {
					goToSlide( indexAttr );
				}
			} );
		} );

		sliderEl.addEventListener( 'keydown', function ( event ) {
			if ( 'ArrowLeft' === event.key ) {
				event.preventDefault();
				goToSlide( currentIndex - 1 );
			} else if ( 'ArrowRight' === event.key ) {
				event.preventDefault();
				goToSlide( currentIndex + 1 );
			}
		} );
	}

	/**
	 * Initialize FAQ accordion container so opening one question closes siblings.
	 *
	 * @param {HTMLElement} faqEl Root FAQ section element.
	 */
	function gradientthemesFrontpageElementsInitFaq( faqEl ) {
		var detailsList = Array.prototype.slice.call(
			faqEl.querySelectorAll( 'details.gtfe-faq-item' )
		);

		detailsList.forEach( function ( detailsItem ) {
			detailsItem.addEventListener( 'toggle', function () {
				if ( ! detailsItem.open ) {
					return;
				}
				detailsList.forEach( function ( sibling ) {
					if ( sibling !== detailsItem && sibling.open ) {
						sibling.removeAttribute( 'open' );
					}
				} );
			} );
		} );
	}

	/**
	 * Bootstrap all FrontPage Elements components on DOM ready.
	 */
	function gradientthemesFrontpageElementsBootstrap() {
		var sliders = document.querySelectorAll( '[data-gtfe-slider]' );
		Array.prototype.forEach.call( sliders, gradientthemesFrontpageElementsInitSlider );

		var faqs = document.querySelectorAll( '[data-gtfe-faq]' );
		Array.prototype.forEach.call( faqs, gradientthemesFrontpageElementsInitFaq );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', gradientthemesFrontpageElementsBootstrap );
	} else {
		gradientthemesFrontpageElementsBootstrap();
	}
} )();
