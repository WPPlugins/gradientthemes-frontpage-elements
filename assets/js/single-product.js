/**
 * Horizon Store - Single Product Page Interactions (Vanilla JS, No jQuery)
 * - Quantity +/- Stepper
 * - Direct "Buy Now" Button
 * - Sticky Add-to-Cart Bar (IntersectionObserver)
 */
( function () {
	'use strict';

	/* ----------------------------------------------------------------------
	 * 1. Quantity +/- Stepper (event-delegated for single product & cart)
	 * ---------------------------------------------------------------------- */
	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest( '.tb-qty-btn' );
		if ( ! btn ) {
			return;
		}
		var wrap = btn.closest( '.quantity' );
		if ( ! wrap ) {
			return;
		}
		var input = wrap.querySelector( 'input.qty' );
		if ( ! input || input.disabled || input.readOnly ) {
			return;
		}

		var step = parseFloat( input.getAttribute( 'step' ) );
		if ( isNaN( step ) || step <= 0 ) {
			step = 1;
		}
		var min = parseFloat( input.getAttribute( 'min' ) );
		var max = parseFloat( input.getAttribute( 'max' ) );
		var current = parseFloat( input.value );
		if ( isNaN( current ) ) {
			current = isNaN( min ) ? 1 : min;
		}

		var next = btn.classList.contains( 'tb-qty-btn--plus' ) ? current + step : current - step;
		if ( ! isNaN( min ) && next < min ) {
			next = min;
		}
		if ( ! isNaN( max ) && max > 0 && next > max ) {
			next = max;
		}

		// Fix floating point artifacts for fractional steps.
		var decimals = ( String( step ).split( '.' )[ 1 ] || '' ).length;
		input.value = decimals > 0 ? next.toFixed( decimals ) : String( Math.round( next ) );

		input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
	} );

	/* ----------------------------------------------------------------------
	 * 2. Direct "Buy Now" Button
	 * ---------------------------------------------------------------------- */
	function initBuyNow() {
		var buyNowBtn = document.querySelector( '[data-tb-buy-now]' );
		if ( ! buyNowBtn ) {
			return;
		}
		var form = buyNowBtn.closest( 'form.cart' );
		if ( ! form ) {
			return;
		}
		var atcBtn = form.querySelector( '.single_add_to_cart_button' );

		function syncDisabled() {
			if ( ! atcBtn ) {
				return;
			}
			var isDisabled = atcBtn.disabled || atcBtn.classList.contains( 'disabled' );
			buyNowBtn.disabled = isDisabled;
			buyNowBtn.classList.toggle( 'disabled', isDisabled );
		}

		if ( atcBtn ) {
			syncDisabled();
			if ( typeof window.MutationObserver !== 'undefined' ) {
				var mo = new MutationObserver( syncDisabled );
				mo.observe( atcBtn, { attributes: true, attributeFilter: [ 'class', 'disabled' ] } );
			}
		}

		buyNowBtn.addEventListener( 'click', function () {
			if ( buyNowBtn.disabled ) {
				return;
			}
			var flag = form.querySelector( 'input[name="tb_buy_now"]' );
			if ( ! flag ) {
				flag = document.createElement( 'input' );
				flag.type = 'hidden';
				flag.name = 'tb_buy_now';
				form.appendChild( flag );
			}
			flag.value = '1';

			if ( atcBtn ) {
				atcBtn.click();
			} else {
				form.submit();
			}
		} );

		// Reset buy-now flag if user clicks regular Add to Cart directly.
		if ( atcBtn ) {
			atcBtn.addEventListener( 'click', function ( ev ) {
				if ( ev.isTrusted ) {
					var flag = form.querySelector( 'input[name="tb_buy_now"]' );
					if ( flag ) {
						flag.value = '0';
					}
				}
			} );
		}
	}

	/* ----------------------------------------------------------------------
	 * 3. Sticky Add-to-Cart Bar
	 * ---------------------------------------------------------------------- */
	function initStickyAtc() {
		var bar = document.querySelector( '[data-tb-sticky-atc]' );
		if ( ! bar ) {
			return;
		}
		var form = document.querySelector( '.single-product div.product form.cart' );
		var target = ( form && form.querySelector( '.single_add_to_cart_button' ) ) || form;
		if ( ! target ) {
			return;
		}

		var dismissed = false;
		try {
			dismissed = '1' === window.sessionStorage.getItem( 'tb_sticky_atc_dismissed' );
		} catch ( e ) {
			dismissed = false;
		}
		if ( dismissed ) {
			return;
		}

		function setVisible( show ) {
			if ( dismissed ) {
				show = false;
			}
			bar.classList.toggle( 'is-visible', show );
			bar.setAttribute( 'aria-hidden', show ? 'false' : 'true' );
		}

		var dismissBtn = bar.querySelector( '[data-tb-sticky-dismiss]' );
		if ( dismissBtn ) {
			dismissBtn.addEventListener( 'click', function () {
				dismissed = true;
				setVisible( false );
				try {
					window.sessionStorage.setItem( 'tb_sticky_atc_dismissed', '1' );
				} catch ( e ) {
					/* ignore */
				}
			} );
		}

		if ( typeof window.IntersectionObserver !== 'undefined' ) {
			var io = new IntersectionObserver(
				function ( entries ) {
					var entry = entries[ 0 ];
					// Show only once the main buy button has scrolled above the viewport.
					var scrolledPast = ! entry.isIntersecting && entry.boundingClientRect.top < 0;
					setVisible( scrolledPast );
				},
				{ threshold: 0 }
			);
			io.observe( target );
		} else {
			window.addEventListener(
				'scroll',
				function () {
					var rect = target.getBoundingClientRect();
					setVisible( rect.bottom < 0 );
				},
				{ passive: true }
			);
		}

		var trigger = bar.querySelector( '[data-tb-sticky-trigger]' );
		if ( trigger ) {
			trigger.addEventListener( 'click', function () {
				var mode = trigger.getAttribute( 'data-tb-sticky-trigger' );
				var atcBtn = form ? form.querySelector( '.single_add_to_cart_button' ) : null;

				if ( 'submit' === mode && atcBtn && ! atcBtn.disabled && ! atcBtn.classList.contains( 'disabled' ) ) {
					var flag = form.querySelector( 'input[name="tb_buy_now"]' );
					if ( flag ) {
						flag.value = '0';
					}
					atcBtn.click();
				} else if ( form ) {
					form.scrollIntoView( { behavior: 'smooth', block: 'center' } );
				}
			} );
		}
	}

	/* ----------------------------------------------------------------------
	 * 4. Size Guide / Shipping Info Modal
	 * ---------------------------------------------------------------------- */
	function initInfoModal() {
		var lastTrigger = null;

		function closeModal( modal ) {
			if ( ! modal ) {
				return;
			}
			modal.hidden = true;
			document.body.style.overflow = '';
			if ( lastTrigger ) {
				lastTrigger.focus();
				lastTrigger = null;
			}
		}

		document.addEventListener( 'click', function ( e ) {
			var openBtn = e.target.closest( '[data-tb-modal-open]' );
			if ( openBtn ) {
				var id = openBtn.getAttribute( 'data-tb-modal-open' );
				var modal = id ? document.getElementById( id ) : null;
				if ( modal ) {
					lastTrigger = openBtn;
					modal.hidden = false;
					document.body.style.overflow = 'hidden';
					var closeBtn = modal.querySelector( '.tb-sp-modal__close' );
					if ( closeBtn ) {
						closeBtn.focus();
					}
				}
				return;
			}

			var closeEl = e.target.closest( '[data-tb-modal-close]' );
			if ( closeEl ) {
				closeModal( closeEl.closest( '.tb-sp-modal' ) );
			}
		} );

		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key ) {
				var openModal = document.querySelector( '.tb-sp-modal:not([hidden])' );
				if ( openModal ) {
					closeModal( openModal );
				}
			}
		} );
	}

	/* ----------------------------------------------------------------------
	 * 5. Social Share Copy Link & Reviews Accordion Deep-Link
	 * ---------------------------------------------------------------------- */
	function initShareAndAccordion() {
		document.addEventListener( 'click', function ( e ) {
			var copyBtn = e.target.closest( '[data-tb-copy-url]' );
			if ( ! copyBtn ) {
				return;
			}
			var url = copyBtn.getAttribute( 'data-tb-copy-url' ) || window.location.href;
			var copiedLabel = copyBtn.getAttribute( 'data-copied-label' ) || 'Copied!';
			var origHtml = copyBtn.getAttribute( 'data-orig-html' ) || copyBtn.innerHTML;
			copyBtn.setAttribute( 'data-orig-html', origHtml );

			function showCopied() {
				copyBtn.classList.add( 'is-copied' );
				copyBtn.textContent = copiedLabel;
				setTimeout( function () {
					copyBtn.classList.remove( 'is-copied' );
					copyBtn.innerHTML = origHtml;
				}, 1800 );
			}

			if ( navigator.clipboard && navigator.clipboard.writeText ) {
				navigator.clipboard.writeText( url ).then( showCopied ).catch( showCopied );
			} else {
				var ta = document.createElement( 'textarea' );
				ta.value = url;
				ta.style.position = 'fixed';
				ta.style.opacity = '0';
				document.body.appendChild( ta );
				ta.select();
				try {
					document.execCommand( 'copy' );
				} catch ( err ) {
					/* ignore */
				}
				document.body.removeChild( ta );
				showCopied();
			}
		} );

		// Open Reviews accordion item automatically if hash points to #reviews or #comment-.
		function openHashAccordion() {
			var hash = window.location.hash || '';
			if ( ! hash ) {
				return;
			}
			if ( '#reviews' === hash || 0 === hash.indexOf( '#comment' ) || '#tab-reviews' === hash ) {
				var revDetails = document.querySelector( 'details.tb-sp-accordion__item--reviews' );
				if ( revDetails ) {
					revDetails.open = true;
				}
			}
		}
		openHashAccordion();
		window.addEventListener( 'hashchange', openHashAccordion );
	}

	/* ----------------------------------------------------------------------
	 * 6. Recently Viewed Products Slider (localStorage + AJAX + Swiper)
	 * ---------------------------------------------------------------------- */
	function initRecentProducts() {
		var cfg = window.horizonStoreSingleProductParams || {};
		var currentId = parseInt( cfg.productId, 10 ) || 0;
		var STORAGE_KEY = 'theme_recent_products';
		var MAX_ITEMS = 12;

		function readList() {
			try {
				var raw = window.localStorage.getItem( STORAGE_KEY );
				var parsed = raw ? JSON.parse( raw ) : [];
				if ( ! Array.isArray( parsed ) ) {
					return [];
				}
				return parsed.map( function ( v ) {
					return parseInt( v, 10 );
				} ).filter( function ( v, idx, arr ) {
					return v > 0 && arr.indexOf( v ) === idx;
				} );
			} catch ( e ) {
				return [];
			}
		}

		function saveList( ids ) {
			try {
				window.localStorage.setItem( STORAGE_KEY, JSON.stringify( ids.slice( 0, MAX_ITEMS ) ) );
			} catch ( e ) {
				/* localStorage unavailable */
			}
		}

		var stored = readList();
		var toShow = stored.filter( function ( id ) {
			return id !== currentId;
		} );

		if ( currentId > 0 ) {
			var updated = [ currentId ].concat( toShow ).slice( 0, MAX_ITEMS );
			saveList( updated );
		}

		var section = document.querySelector( '[data-tb-recent-products]' );
		if ( ! section || ! toShow.length || ! cfg.ajaxUrl || ! cfg.nonce ) {
			return;
		}

		var slidesWrap = section.querySelector( '[data-tb-recent-slides]' );
		if ( ! slidesWrap ) {
			return;
		}

		var body = new FormData();
		body.append( 'action', 'horizon_store_recent_products' );
		body.append( 'nonce', cfg.nonce );
		body.append( 'ids', JSON.stringify( toShow.slice( 0, MAX_ITEMS ) ) );

		fetch( cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: body,
		} )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( res ) {
				if ( ! res || ! res.success || ! res.data || ! res.data.count || ! res.data.html ) {
					return;
				}
				slidesWrap.innerHTML = res.data.html;
				section.hidden = false;

				var swiperEl = section.querySelector( '.swiper' );
				if ( swiperEl && typeof window.Swiper !== 'undefined' ) {
					var prev = section.querySelector( '.tb-carousel-prev' );
					var next = section.querySelector( '.tb-carousel-next' );
					var opts = {
						slidesPerView: 2,
						spaceBetween: 14,
						breakpoints: {
							768: { slidesPerView: 3, spaceBetween: 20 },
							1024: { slidesPerView: 4, spaceBetween: 24 },
						},
						loop: false,
						rewind: true,
						speed: 650,
						watchOverflow: true,
						grabCursor: true,
						a11y: { enabled: true },
					};
					if ( prev && next ) {
						opts.navigation = { prevEl: prev, nextEl: next, disabledClass: 'is-disabled' };
					}
					new window.Swiper( swiperEl, opts );
				}

				// Let wishlist/compare script sync button active states on newly injected cards.
				document.dispatchEvent( new CustomEvent( 'tb:products-loaded', { detail: { container: section } } ) );
			} )
			.catch( function () {
				/* fail silently */
			} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			initBuyNow();
			initStickyAtc();
			initInfoModal();
			initShareAndAccordion();
			initRecentProducts();
		} );
	} else {
		initBuyNow();
		initStickyAtc();
		initInfoModal();
		initShareAndAccordion();
		initRecentProducts();
	}
} )();
