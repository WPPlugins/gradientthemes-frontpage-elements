/**
 * Horizon Store - Wishlist & Product Compare UI (Vanilla JS, No jQuery)
 *
 * - Wishlist storage: localStorage ("gradientthemes_fpe_wishlist") + cookie fallback + logged-in AJAX sync.
 * - Compare storage: localStorage ("gradientthemes_fpe_compare", max 10 IDs) + cookie fallback.
 * - Live header count badges (.tb-wishlist-count, .tb-compare-count) synced across tabs via storage event.
 * - Accessible aria-live toast notifications.
 * - Header hover popups for wishlist & compare.
 * - Cache-friendly AJAX rendering for wishlist and compare pages.
 */
( function () {
	'use strict';

	var WISHLIST_KEY = 'gradientthemes_fpe_wishlist';
	var COMPARE_KEY = 'gradientthemes_fpe_compare';

	var params = window.horizonStoreWishlistCompareParams || {};
	var i18n = params.i18n || {};
	var COMPARE_MAX = parseInt( params.compareMax, 10 ) || 10;

	var toastTimer = null;
	var compareItemsCache = {};
	var wishlistItemsCache = {};
	var popupFetchInFlight = { wishlist: false, compare: false };
	var popupCloseTimers = { wishlist: null, compare: null };
	var popupMounted = false;

	/* ==========================================================================
	   1. Storage Helpers (localStorage + Cookie Fallback)
	   ========================================================================== */

	function parseIds( raw, max ) {
		var arr = [];
		if ( Array.isArray( raw ) ) {
			arr = raw;
		} else if ( typeof raw === 'string' && raw.trim() !== '' ) {
			try {
				var parsed = JSON.parse( raw );
				if ( Array.isArray( parsed ) ) {
					arr = parsed;
				}
			} catch ( e ) {
				arr = raw.split( /[\s,\-]+/ );
			}
		}
		var out = [];
		for ( var i = 0; i < arr.length; i++ ) {
			var id = parseInt( arr[ i ], 10 );
			if ( id > 0 && out.indexOf( id ) === -1 ) {
				out.push( id );
				if ( max && out.length >= max ) {
					break;
				}
			}
		}
		return out;
	}

	function getCookie( name ) {
		var match = document.cookie.match( new RegExp( '(?:^|; )' + name.replace( /([.$?*|{}()[\]\\/+^])/g, '\\$1' ) + '=([^;]*)' ) );
		return match ? decodeURIComponent( match[ 1 ] ) : '';
	}

	function setCookie( name, ids ) {
		document.cookie = name + '=' + ids.join( '-' ) + ';path=/;max-age=31536000;SameSite=Lax';
	}

	function getWishlist() {
		var raw = '';
		try {
			raw = window.localStorage.getItem( WISHLIST_KEY );
		} catch ( e ) {
			raw = '';
		}
		if ( ! raw ) {
			raw = getCookie( WISHLIST_KEY );
		}
		return parseIds( raw, 100 );
	}

	function saveWishlistLocal( ids ) {
		var clean = parseIds( ids, 100 );
		try {
			window.localStorage.setItem( WISHLIST_KEY, JSON.stringify( clean ) );
		} catch ( e ) {
			/* localStorage unavailable */
		}
		setCookie( WISHLIST_KEY, clean );
		return clean;
	}

	function getCompare() {
		var raw = '';
		try {
			raw = window.localStorage.getItem( COMPARE_KEY );
		} catch ( e ) {
			raw = '';
		}
		if ( ! raw ) {
			raw = getCookie( COMPARE_KEY );
		}
		return parseIds( raw, COMPARE_MAX );
	}

	function saveCompareLocal( ids ) {
		var clean = parseIds( ids, COMPARE_MAX );
		try {
			window.localStorage.setItem( COMPARE_KEY, JSON.stringify( clean ) );
		} catch ( e ) {
			/* localStorage unavailable */
		}
		setCookie( COMPARE_KEY, clean );
		return clean;
	}

	/* ==========================================================================
	   2. Toast Notification (Accessible aria-live region)
	   ========================================================================== */

	function showToast( message, isWarning ) {
		if ( ! message ) {
			return;
		}
		var region = document.getElementById( 'tb-wc-toast-region' );
		if ( ! region ) {
			region = document.createElement( 'div' );
			region.id = 'tb-wc-toast-region';
			region.className = 'tb-wc-toast-region';
			region.setAttribute( 'role', 'status' );
			region.setAttribute( 'aria-live', 'polite' );
			region.setAttribute( 'aria-atomic', 'true' );
			document.body.appendChild( region );
		}

		clearTimeout( toastTimer );
		region.innerHTML = '';

		var toast = document.createElement( 'div' );
		toast.className = 'tb-wc-toast' + ( isWarning ? ' tb-wc-toast--warning' : '' );
		toast.textContent = message;
		region.appendChild( toast );

		requestAnimationFrame( function () {
			toast.classList.add( 'is-visible' );
		} );

		toastTimer = setTimeout( function () {
			toast.classList.remove( 'is-visible' );
			setTimeout( function () {
				if ( toast.parentNode === region ) {
					region.removeChild( toast );
				}
			}, 260 );
		}, 2800 );
	}

	/* ==========================================================================
	   3. UI State Sync (Buttons & Header Count Badges)
	   ========================================================================== */

	function updateHeaderBadges() {
		var wlCount = getWishlist().length;
		var cpCount = getCompare().length;

		document.querySelectorAll( '.tb-wishlist-count' ).forEach( function ( badge ) {
			badge.textContent = String( wlCount );
			badge.classList.toggle( 'is-empty', wlCount === 0 );
		} );

		document.querySelectorAll( '.tb-compare-count' ).forEach( function ( badge ) {
			badge.textContent = String( cpCount );
			badge.classList.toggle( 'is-empty', cpCount === 0 );
		} );
	}

	function markButtons( root ) {
		var scope = root || document;
		var wlList = getWishlist();
		var cpList = getCompare();

		scope.querySelectorAll( '.tb-wishlist-toggle' ).forEach( function ( btn ) {
			var id = parseInt( btn.getAttribute( 'data-product-id' ), 10 );
			var active = wlList.indexOf( id ) !== -1;
			btn.classList.toggle( 'is-active', active );
			btn.setAttribute( 'aria-pressed', active ? 'true' : 'false' );
			btn.setAttribute( 'aria-label', active ? ( i18n.removeWishlist || 'Remove from wishlist' ) : ( i18n.addWishlist || 'Add to wishlist' ) );

			var labelSpan = btn.querySelector( '.tb-single-action-btn__text' );
			if ( labelSpan ) {
				var addTxt = labelSpan.getAttribute( 'data-label-add' ) || i18n.addWishlistText || 'Add to Wishlist';
				var remTxt = labelSpan.getAttribute( 'data-label-remove' ) || i18n.inWishlist || 'In Wishlist';
				labelSpan.textContent = active ? remTxt : addTxt;
			}
		} );

		scope.querySelectorAll( '.tb-compare-toggle' ).forEach( function ( btn ) {
			var id = parseInt( btn.getAttribute( 'data-product-id' ), 10 );
			var active = cpList.indexOf( id ) !== -1;
			btn.classList.toggle( 'is-active', active );
			btn.setAttribute( 'aria-pressed', active ? 'true' : 'false' );
			btn.setAttribute( 'aria-label', active ? ( i18n.removeCompare || 'Remove from compare' ) : ( i18n.addCompare || 'Add to compare' ) );

			var labelSpan = btn.querySelector( '.tb-single-action-btn__text' );
			if ( labelSpan ) {
				var addTxt = labelSpan.getAttribute( 'data-label-add' ) || i18n.addCompareText || 'Compare';
				var remTxt = labelSpan.getAttribute( 'data-label-remove' ) || i18n.inCompare || 'In Compare';
				labelSpan.textContent = active ? remTxt : addTxt;
			}
		} );

		updateHeaderBadges();
	}

	function pulseButton( btn ) {
		if ( ! btn ) {
			return;
		}
		btn.classList.remove( 'is-pulse' );
		void btn.offsetWidth;
		btn.classList.add( 'is-pulse' );
	}

	/* ==========================================================================
	   4. Wishlist Actions & AJAX Sync
	   ========================================================================== */

	function syncWishlistWithServer( ids, mode, callback ) {
		if ( ! params.ajaxUrl || ! params.nonce ) {
			if ( callback ) {
				callback( ids );
			}
			return;
		}
		var fd = new FormData();
		fd.append( 'action', 'gradientthemes_fpe_wishlist_sync' );
		fd.append( 'nonce', params.nonce );
		fd.append( 'mode', mode || 'set' );
		fd.append( 'ids', JSON.stringify( ids ) );

		fetch( params.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: fd
		} )
			.then( function ( r ) { return r.json(); } )
			.then( function ( res ) {
				if ( res && res.success && res.data && Array.isArray( res.data.ids ) ) {
					saveWishlistLocal( res.data.ids );
					markButtons( document );
					if ( callback ) {
						callback( res.data.ids );
					}
				} else if ( callback ) {
					callback( ids );
				}
			} )
			.catch( function () {
				if ( callback ) {
					callback( ids );
				}
			} );
	}

	function toggleWishlist( id, triggerBtn ) {
		id = parseInt( id, 10 );
		if ( ! id ) {
			return;
		}
		var list = getWishlist();
		var idx = list.indexOf( id );
		var removing = idx !== -1;

		if ( removing ) {
			list.splice( idx, 1 );
		} else {
			list.push( id );
		}

		saveWishlistLocal( list );
		markButtons( document );
		pulseButton( triggerBtn );
		showToast( removing ? ( i18n.removedWishlist || 'Removed' ) : ( i18n.addedWishlist || 'Added to wishlist' ) );
		refreshHeaderPopupUI( 'wishlist' );

		if ( params.isLoggedIn ) {
			syncWishlistWithServer( list, 'set' );
		}

		// If currently viewing the Wishlist page, update or reload it.
		var wlPage = document.querySelector( '[data-tb-wishlist-page]' );
		if ( wlPage ) {
			if ( removing ) {
				var row = wlPage.querySelector( '.tb-wishlist-row[data-product-id="' + id + '"]' );
				if ( row ) {
					row.remove();
				}
				if ( ! wlPage.querySelector( '.tb-wishlist-row' ) || list.length === 0 ) {
					loadWishlistPage( wlPage, 'set' );
				} else {
					loadWishlistPage( wlPage, 'set' );
				}
			} else {
				loadWishlistPage( wlPage, 'set' );
			}
		}
	}

	function loadWishlistPage( container, mode ) {
		if ( ! container || ! params.ajaxUrl ) {
			return;
		}
		var list = getWishlist();
		var fd = new FormData();
		fd.append( 'action', 'gradientthemes_fpe_wishlist_load' );
		fd.append( 'nonce', params.nonce );
		fd.append( 'mode', mode || 'set' );
		fd.append( 'ids', JSON.stringify( list ) );

		container.setAttribute( 'aria-busy', 'true' );

		fetch( params.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: fd
		} )
			.then( function ( r ) { return r.json(); } )
			.then( function ( res ) {
				container.removeAttribute( 'aria-busy' );
				if ( res && res.success && res.data ) {
					if ( Array.isArray( res.data.ids ) ) {
						saveWishlistLocal( res.data.ids );
					}
					container.innerHTML = res.data.html || '';
					markButtons( document );
				}
			} )
			.catch( function () {
				container.removeAttribute( 'aria-busy' );
				container.innerHTML = '<p class="tb-empty">' + ( i18n.error || 'Something went wrong. Please try again.' ) + '</p>';
			} );
	}

	function addAllWishlistToCart( btn ) {
		if ( ! params.ajaxUrl ) {
			return;
		}
		var list = getWishlist();
		if ( ! list.length ) {
			return;
		}
		btn.disabled = true;
		btn.classList.add( 'loading' );

		var fd = new FormData();
		fd.append( 'action', 'gradientthemes_fpe_wishlist_add_all' );
		fd.append( 'nonce', params.nonce );
		fd.append( 'ids', JSON.stringify( list ) );

		fetch( params.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: fd
		} )
			.then( function ( r ) { return r.json(); } )
			.then( function ( res ) {
				btn.disabled = false;
				btn.classList.remove( 'loading' );
				if ( res && res.success && res.data ) {
					if ( res.data.fragments ) {
						Object.keys( res.data.fragments ).forEach( function ( selector ) {
							document.querySelectorAll( selector ).forEach( function ( el ) {
								el.outerHTML = res.data.fragments[ selector ];
							} );
						} );
					}
					showToast( res.data.message || ( i18n.addedWishlist || 'Added to basket' ) );
				} else {
					showToast( i18n.error || 'Something went wrong.', true );
				}
			} )
			.catch( function () {
				btn.disabled = false;
				btn.classList.remove( 'loading' );
				showToast( i18n.error || 'Something went wrong.', true );
			} );
	}

	/* ==========================================================================
	   5. Compare Actions, Header Hover Popups & AJAX Table
	   ========================================================================== */

	function cacheCardMetadataFromDOM( id ) {
		var card = document.querySelector( '.tb-pcard[data-product-id="' + id + '"]' );
		if ( card ) {
			var img = card.querySelector( '.tb-pcard__img--main' );
			var titleLink = card.querySelector( '.tb-pcard__title a' );
			var priceEl = card.querySelector( '.tb-pcard__price, .price' );
			if ( img && titleLink ) {
				var entry = {
					id: id,
					name: titleLink.textContent.trim(),
					url: titleLink.getAttribute( 'href' ) || '#',
					thumb: img.getAttribute( 'src' ) || '',
					priceText: priceEl ? priceEl.textContent.replace( /\s+/g, ' ' ).trim() : '',
					rich: false
				};
				if ( ! compareItemsCache[ id ] ) {
					compareItemsCache[ id ] = entry;
				}
				if ( ! wishlistItemsCache[ id ] ) {
					wishlistItemsCache[ id ] = Object.assign( {}, entry );
				}
			}
		}
	}

	/* ==========================================================================
	   5b. Header Hover Popups (Wishlist & Compare — Mini-Cart Style)
	   ========================================================================== */

	function getPopupIconSvg( type ) {
		if ( type === 'wishlist' ) {
			return '<svg class="tb-icon tb-icon--heart" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>';
		}
		return '<svg class="tb-icon tb-icon--compare" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 4l3 3-3 3"/><path d="M4 7h16"/><path d="M7 20l-3-3 3-3"/><path d="M20 17H4"/></svg>';
	}

	function canShowHoverPopup() {
		if ( window.innerWidth <= 1024 ) {
			return false;
		}
		if ( window.matchMedia && window.matchMedia( '(hover: none)' ).matches ) {
			return false;
		}
		return true;
	}

	function getPopupWraps( type ) {
		return document.querySelectorAll( '.tb-utility-dropdown--' + type );
	}

	function closeHeaderPopup( type ) {
		clearTimeout( popupCloseTimers[ type ] );
		getPopupWraps( type ).forEach( function ( wrap ) {
			wrap.classList.remove( 'is-open' );
			var trigger = wrap.querySelector( '.woo-utility-link' );
			var panel = wrap.querySelector( '.tb-utility-popup' );
			if ( trigger ) {
				trigger.setAttribute( 'aria-expanded', 'false' );
			}
			if ( panel ) {
				panel.hidden = true;
			}
		} );
	}

	function positionHeaderPopup( wrap, panel ) {
		if ( ! wrap || ! panel ) {
			return;
		}
		panel.style.left = '';
		panel.style.right = '';
		var rect = panel.getBoundingClientRect();
		if ( rect.left < 12 ) {
			panel.style.right = 'auto';
			panel.style.left = '0';
		} else if ( rect.right > window.innerWidth - 12 ) {
			panel.style.left = 'auto';
			panel.style.right = '0';
		}
	}

	function renderPopupContent( type, panel, isLoading ) {
		if ( ! panel ) {
			return;
		}
		var isWishlist = type === 'wishlist';
		var list = isWishlist ? getWishlist() : getCompare();
		var cache = isWishlist ? wishlistItemsCache : compareItemsCache;
		var titleText = isWishlist ? ( i18n.wishlistTitle || 'Your Wishlist' ) : ( i18n.compareTitle || 'Compare Products' );
		var pageUrl = isWishlist ? ( params.wishlistPageUrl || '/wishlist/' ) : ( params.comparePageUrl || '/compare/' );
		var shopUrl = params.shopUrl || '/';

		panel.innerHTML = '';

		// Header
		var header = document.createElement( 'div' );
		header.className = 'tb-utility-popup__header';

		var titleWrap = document.createElement( 'div' );
		titleWrap.className = 'tb-utility-popup__title-wrap';
		titleWrap.innerHTML = getPopupIconSvg( type );

		var titleEl = document.createElement( 'span' );
		titleEl.className = 'tb-utility-popup__title';
		titleEl.textContent = titleText;
		titleWrap.appendChild( titleEl );

		var countPill = document.createElement( 'span' );
		countPill.className = 'tb-utility-popup__count' + ( list.length === 0 ? ' is-empty' : '' );
		countPill.textContent = String( list.length );
		titleWrap.appendChild( countPill );
		header.appendChild( titleWrap );

		if ( ! isWishlist && list.length > 0 ) {
			var clearBtn = document.createElement( 'button' );
			clearBtn.type = 'button';
			clearBtn.className = 'tb-reset-btn tb-utility-popup__clear tb-compare-clear-all';
			clearBtn.textContent = i18n.clearAll || 'Clear all';
			header.appendChild( clearBtn );
		}
		panel.appendChild( header );

		// Body
		var body = document.createElement( 'div' );
		body.className = 'tb-utility-popup__body';

		if ( list.length === 0 ) {
			var empty = document.createElement( 'div' );
			empty.className = 'tb-utility-popup__empty';

			var emptyIcon = document.createElement( 'div' );
			emptyIcon.className = 'tb-utility-popup__empty-icon';
			emptyIcon.setAttribute( 'aria-hidden', 'true' );
			emptyIcon.innerHTML = getPopupIconSvg( type );
			empty.appendChild( emptyIcon );

			var emptyTitle = document.createElement( 'p' );
			emptyTitle.className = 'tb-utility-popup__empty-title';
			emptyTitle.textContent = isWishlist ? ( i18n.emptyWishlistTitle || 'Your wishlist is empty' ) : ( i18n.emptyCompareTitle || 'No products to compare' );
			empty.appendChild( emptyTitle );

			var emptyText = document.createElement( 'p' );
			emptyText.className = 'tb-utility-popup__empty-text';
			emptyText.textContent = isWishlist ? ( i18n.emptyWishlistText || 'Save products you love to find them here anytime.' ) : ( i18n.emptyCompareText || 'Add products to compare features side by side.' );
			empty.appendChild( emptyText );

			body.appendChild( empty );
		} else {
			var ul = document.createElement( 'ul' );
			ul.className = 'tb-utility-popup__items';

			list.forEach( function ( id ) {
				var meta = cache[ id ];
				var li = document.createElement( 'li' );
				li.className = 'tb-utility-popup__item';
				li.setAttribute( 'data-product-id', String( id ) );

				var thumbLink = document.createElement( 'a' );
				thumbLink.className = 'tb-utility-popup__thumb';
				thumbLink.href = ( meta && meta.url ) ? meta.url : '#';

				if ( meta && meta.thumb ) {
					var img = document.createElement( 'img' );
					img.src = meta.thumb;
					img.alt = meta.name || '';
					img.loading = 'lazy';
					img.decoding = 'async';
					thumbLink.appendChild( img );
				} else {
					var ph = document.createElement( 'span' );
					ph.className = 'tb-utility-popup__thumb-ph';
					ph.textContent = '…';
					thumbLink.appendChild( ph );
				}
				li.appendChild( thumbLink );

				var info = document.createElement( 'div' );
				info.className = 'tb-utility-popup__info';

				var nameLink = document.createElement( 'a' );
				nameLink.className = 'tb-utility-popup__name';
				nameLink.href = ( meta && meta.url ) ? meta.url : '#';
				nameLink.textContent = ( meta && meta.name ) ? meta.name : ( i18n.loading || 'Loading…' );
				info.appendChild( nameLink );

				var metaRow = document.createElement( 'div' );
				metaRow.className = 'tb-utility-popup__meta';

				var priceEl = document.createElement( 'span' );
				priceEl.className = 'tb-utility-popup__price';
				if ( meta && meta.price ) {
					priceEl.innerHTML = meta.price;
				} else if ( meta && meta.priceText ) {
					priceEl.textContent = meta.priceText;
				}
				if ( priceEl.innerHTML || priceEl.textContent ) {
					metaRow.appendChild( priceEl );
				}

				if ( meta && typeof meta.in_stock === 'boolean' ) {
					var stockEl = document.createElement( 'span' );
					stockEl.className = 'tb-utility-popup__stock ' + ( meta.in_stock ? 'is-in-stock' : 'is-out-of-stock' );
					stockEl.textContent = meta.in_stock ? ( i18n.inStock || 'In Stock' ) : ( i18n.outOfStock || 'Out of Stock' );
					metaRow.appendChild( stockEl );
				}

				if ( metaRow.childNodes.length ) {
					info.appendChild( metaRow );
				}
				li.appendChild( info );

				var rmBtn = document.createElement( 'button' );
				rmBtn.type = 'button';
				rmBtn.className = 'tb-reset-btn tb-utility-popup__remove ' + ( isWishlist ? 'tb-wishlist-remove' : 'tb-compare-remove' );
				rmBtn.setAttribute( 'data-product-id', String( id ) );
				rmBtn.setAttribute( 'aria-label', isWishlist ? ( i18n.removeWishlist || 'Remove from wishlist' ) : ( i18n.removeCompare || 'Remove from compare' ) );
				rmBtn.innerHTML = '&times;';
				li.appendChild( rmBtn );

				ul.appendChild( li );
			} );

			body.appendChild( ul );

			if ( isLoading ) {
				var loadingNote = document.createElement( 'div' );
				loadingNote.className = 'tb-utility-popup__loading';
				loadingNote.textContent = i18n.loading || 'Loading…';
				body.appendChild( loadingNote );
			}
		}

		panel.appendChild( body );

		// Footer
		var footer = document.createElement( 'div' );
		footer.className = 'tb-utility-popup__footer';

		if ( list.length === 0 ) {
			var browseBtn = document.createElement( 'a' );
			browseBtn.href = shopUrl;
			browseBtn.className = 'button tb-btn tb-btn-primary tb-utility-popup__btn tb-utility-popup__btn--full';
			browseBtn.textContent = i18n.browseProducts || 'Browse Products';
			footer.appendChild( browseBtn );
		} else if ( isWishlist ) {
			var actions = document.createElement( 'div' );
			actions.className = 'tb-utility-popup__actions';

			var viewBtn = document.createElement( 'a' );
			viewBtn.href = pageUrl;
			viewBtn.className = 'button tb-btn tb-btn-outline tb-utility-popup__btn';
			viewBtn.textContent = i18n.viewWishlist || 'View Wishlist';
			actions.appendChild( viewBtn );

			var addAllBtn = document.createElement( 'button' );
			addAllBtn.type = 'button';
			addAllBtn.className = 'button tb-btn tb-btn-primary tb-utility-popup__btn tb-wishlist-add-all';
			addAllBtn.textContent = i18n.addAllToCart || 'Add All to Cart';
			actions.appendChild( addAllBtn );

			footer.appendChild( actions );
		} else {
			if ( list.length === 1 ) {
				var hint = document.createElement( 'p' );
				hint.className = 'tb-utility-popup__hint';
				hint.textContent = i18n.compareHintOne || 'Add 1 more product to compare side by side.';
				footer.appendChild( hint );
			}
			var cpBtn = document.createElement( 'a' );
			cpBtn.href = pageUrl;
			cpBtn.className = 'button tb-btn tb-btn-primary tb-utility-popup__btn tb-utility-popup__btn--full';
			cpBtn.textContent = i18n.compareNow || 'Compare now';
			footer.appendChild( cpBtn );
		}

		panel.appendChild( footer );
	}

	function refreshHeaderPopupUI( type, forceFetch ) {
		if ( ! popupMounted ) {
			return;
		}
		var isWishlist = type === 'wishlist';
		var list = isWishlist ? getWishlist() : getCompare();
		var cache = isWishlist ? wishlistItemsCache : compareItemsCache;

		list.forEach( function ( id ) {
			cacheCardMetadataFromDOM( id );
		} );

		var missingRich = list.some( function ( id ) {
			return ! cache[ id ] || ! cache[ id ].rich;
		} );

		var renderKey = list.join( ',' ) + '|' + ( missingRich ? '0' : '1' ) + '|' + ( popupFetchInFlight[ type ] ? 'L' : 'R' );

		getPopupWraps( type ).forEach( function ( wrap ) {
			var panel = wrap.querySelector( '.tb-utility-popup' );
			if ( ! panel ) {
				return;
			}
			var needsRender = forceFetch || panel.getAttribute( 'data-render-key' ) !== renderKey;
			if ( ( wrap.classList.contains( 'is-open' ) && needsRender ) || forceFetch ) {
				renderPopupContent( type, panel, ( missingRich || forceFetch ) && list.length > 0 && popupFetchInFlight[ type ] );
				panel.setAttribute( 'data-render-key', renderKey );
				if ( wrap.classList.contains( 'is-open' ) ) {
					positionHeaderPopup( wrap, panel );
				}
			}
		} );

		if ( list.length > 0 && ( missingRich || forceFetch ) && ! popupFetchInFlight[ type ] && params.ajaxUrl && params.nonce ) {
			popupFetchInFlight[ type ] = true;
			var fd = new FormData();
			fd.append( 'action', isWishlist ? 'gradientthemes_fpe_wishlist_preview' : 'gradientthemes_fpe_compare_load' );
			fd.append( 'nonce', params.nonce );
			fd.append( 'ids', JSON.stringify( list ) );

			fetch( params.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body: fd
			} )
				.then( function ( r ) { return r.json(); } )
				.then( function ( res ) {
					popupFetchInFlight[ type ] = false;
					if ( res && res.success && res.data ) {
						if ( Array.isArray( res.data.ids ) ) {
							if ( isWishlist ) {
								saveWishlistLocal( res.data.ids );
							} else {
								saveCompareLocal( res.data.ids );
							}
							markButtons( document );
						}
						if ( Array.isArray( res.data.items ) ) {
							res.data.items.forEach( function ( it ) {
								if ( it && it.id ) {
									it.rich = true;
									cache[ it.id ] = it;
								}
							} );
						}
					}
					var updatedList = isWishlist ? getWishlist() : getCompare();
					var updatedKey = updatedList.join( ',' ) + '|1|R';
					getPopupWraps( type ).forEach( function ( wrap ) {
						if ( wrap.classList.contains( 'is-open' ) ) {
							var panel = wrap.querySelector( '.tb-utility-popup' );
							renderPopupContent( type, panel, false );
							panel.setAttribute( 'data-render-key', updatedKey );
							positionHeaderPopup( wrap, panel );
						}
					} );
				} )
				.catch( function () {
					popupFetchInFlight[ type ] = false;
					getPopupWraps( type ).forEach( function ( wrap ) {
						if ( wrap.classList.contains( 'is-open' ) ) {
							var panel = wrap.querySelector( '.tb-utility-popup' );
							renderPopupContent( type, panel, false );
							panel.setAttribute( 'data-render-key', list.join( ',' ) + '|0|R' );
						}
					} );
				} );
		}
	}

	function openHeaderPopup( type, targetWrap ) {
		if ( ! canShowHoverPopup() ) {
			return;
		}
		clearTimeout( popupCloseTimers[ type ] );

		var panel = targetWrap.querySelector( '.tb-utility-popup' );
		var trigger = targetWrap.querySelector( '.woo-utility-link' );
		if ( ! panel ) {
			return;
		}

		// Do not re-render when already open (prevents focusin on mousedown from destroying the clicked link/button).
		if ( targetWrap.classList.contains( 'is-open' ) && ! panel.hidden ) {
			return;
		}

		closeHeaderPopup( type === 'wishlist' ? 'compare' : 'wishlist' );
		document.querySelectorAll( '.tb-utility-dropdown--cart.is-open, .tb-utility-dropdown--account.is-open' ).forEach( function ( otherWrap ) {
			otherWrap.classList.remove( 'is-open' );
			var otherPanel = otherWrap.querySelector( '.tb-utility-popup' );
			if ( otherPanel ) {
				otherPanel.hidden = true;
			}
			var otherLink = otherWrap.querySelector( '.woo-utility-link' );
			if ( otherLink ) {
				otherLink.setAttribute( 'aria-expanded', 'false' );
			}
		} );

		targetWrap.classList.add( 'is-open' );
		panel.hidden = false;
		if ( trigger ) {
			trigger.setAttribute( 'aria-expanded', 'true' );
		}

		var list = type === 'wishlist' ? getWishlist() : getCompare();
		var cache = type === 'wishlist' ? wishlistItemsCache : compareItemsCache;
		var missingRich = list.some( function ( id ) {
			return ! cache[ id ] || ! cache[ id ].rich;
		} );
		renderPopupContent( type, panel, false );
		panel.setAttribute( 'data-render-key', list.join( ',' ) + '|' + ( missingRich ? '0' : '1' ) + '|' + ( popupFetchInFlight[ type ] ? 'L' : 'R' ) );
		positionHeaderPopup( targetWrap, panel );
		refreshHeaderPopupUI( type );
	}

	function mountHeaderPopups() {
		var configs = [
			{ type: 'wishlist', selector: '.tb-header-wishlist-link', label: i18n.wishlistTitle || 'Your Wishlist' },
			{ type: 'compare', selector: '.tb-header-compare-link', label: i18n.compareTitle || 'Compare Products' }
		];

		configs.forEach( function ( cfg ) {
			document.querySelectorAll( cfg.selector ).forEach( function ( link ) {
				if ( link.closest( '.tb-utility-dropdown' ) ) {
					return;
				}
				var parent = link.parentNode;
				if ( ! parent ) {
					return;
				}
				var wrap = document.createElement( 'div' );
				wrap.className = 'tb-utility-dropdown tb-utility-dropdown--' + cfg.type;

				parent.insertBefore( wrap, link );
				wrap.appendChild( link );

				link.removeAttribute( 'data-tooltip' );
				link.classList.add( 'tb-has-popup' );
				link.setAttribute( 'aria-haspopup', 'true' );
				link.setAttribute( 'aria-expanded', 'false' );

				var panel = document.createElement( 'div' );
				panel.className = 'tb-utility-popup tb-utility-popup--' + cfg.type;
				panel.setAttribute( 'role', 'region' );
				panel.setAttribute( 'aria-label', cfg.label );
				panel.hidden = true;
				wrap.appendChild( panel );

				wrap.addEventListener( 'mouseenter', function () {
					openHeaderPopup( cfg.type, wrap );
				} );

				wrap.addEventListener( 'mouseleave', function () {
					clearTimeout( popupCloseTimers[ cfg.type ] );
					popupCloseTimers[ cfg.type ] = setTimeout( function () {
						closeHeaderPopup( cfg.type );
					}, 160 );
				} );

				wrap.addEventListener( 'focusin', function () {
					openHeaderPopup( cfg.type, wrap );
				} );

				wrap.addEventListener( 'focusout', function ( e ) {
					if ( ! wrap.contains( e.relatedTarget ) && ! wrap.matches( ':hover' ) ) {
						closeHeaderPopup( cfg.type );
					}
				} );
			} );
		} );

		popupMounted = true;
	}

	function loadComparePage( container ) {
		if ( ! container || ! params.ajaxUrl ) {
			return;
		}
		var list = getCompare();
		var fd = new FormData();
		fd.append( 'action', 'gradientthemes_fpe_compare_load' );
		fd.append( 'nonce', params.nonce );
		fd.append( 'render_table', '1' );
		fd.append( 'ids', JSON.stringify( list ) );

		container.setAttribute( 'aria-busy', 'true' );

		fetch( params.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: fd
		} )
			.then( function ( r ) { return r.json(); } )
			.then( function ( res ) {
				container.removeAttribute( 'aria-busy' );
				if ( res && res.success && res.data ) {
					if ( Array.isArray( res.data.ids ) ) {
						saveCompareLocal( res.data.ids );
					}
					if ( Array.isArray( res.data.items ) ) {
						res.data.items.forEach( function ( it ) {
							if ( it && it.id ) {
								compareItemsCache[ it.id ] = it;
							}
						} );
					}
					container.innerHTML = res.data.html || '';
					markButtons( document );
				}
			} )
			.catch( function () {
				container.removeAttribute( 'aria-busy' );
				container.innerHTML = '<p class="tb-empty">' + ( i18n.error || 'Something went wrong. Please try again.' ) + '</p>';
			} );
	}

	function toggleCompare( id, triggerBtn ) {
		id = parseInt( id, 10 );
		if ( ! id ) {
			return;
		}
		var list = getCompare();
		var idx = list.indexOf( id );
		var removing = idx !== -1;

		if ( removing ) {
			list.splice( idx, 1 );
		} else {
			if ( list.length >= COMPARE_MAX ) {
				showToast( i18n.compareLimit || 'You can compare up to 10 products', true );
				return;
			}
			cacheCardMetadataFromDOM( id );
			list.push( id );
		}

		saveCompareLocal( list );
		markButtons( document );
		pulseButton( triggerBtn );
		showToast( removing ? ( i18n.removedCompare || 'Removed from compare' ) : ( i18n.addedCompare || 'Added to compare' ) );
		refreshHeaderPopupUI( 'compare' );

		var cpPage = document.querySelector( '[data-tb-compare-page]' );
		if ( cpPage ) {
			loadComparePage( cpPage );
		}
	}

	function clearAllCompare() {
		saveCompareLocal( [] );
		markButtons( document );
		refreshHeaderPopupUI( 'compare' );
		showToast( i18n.removedCompare || 'Cleared compare list' );

		var cpPage = document.querySelector( '[data-tb-compare-page]' );
		if ( cpPage ) {
			loadComparePage( cpPage );
		}
	}

	/* ==========================================================================
	   6. Event Delegation & Cross-Tab Synchronization
	   ========================================================================== */

	document.addEventListener( 'click', function ( e ) {
		var wlToggle = e.target.closest( '.tb-wishlist-toggle' );
		if ( wlToggle ) {
			e.preventDefault();
			toggleWishlist( wlToggle.getAttribute( 'data-product-id' ), wlToggle );
			return;
		}

		var wlRemove = e.target.closest( '.tb-wishlist-remove' );
		if ( wlRemove ) {
			e.preventDefault();
			e.stopPropagation();
			toggleWishlist( wlRemove.getAttribute( 'data-product-id' ), wlRemove );
			return;
		}

		var wlAddAll = e.target.closest( '.tb-wishlist-add-all' );
		if ( wlAddAll ) {
			e.preventDefault();
			addAllWishlistToCart( wlAddAll );
			return;
		}

		var cpToggle = e.target.closest( '.tb-compare-toggle' );
		if ( cpToggle ) {
			e.preventDefault();
			toggleCompare( cpToggle.getAttribute( 'data-product-id' ), cpToggle );
			return;
		}

		var cpRemove = e.target.closest( '.tb-compare-remove' );
		if ( cpRemove ) {
			e.preventDefault();
			e.stopPropagation();
			toggleCompare( cpRemove.getAttribute( 'data-product-id' ), cpRemove );
			return;
		}

		var cpClear = e.target.closest( '.tb-compare-clear-all' );
		if ( cpClear ) {
			e.preventDefault();
			clearAllCompare();
			return;
		}
	} );

	document.addEventListener( 'change', function ( e ) {
		if ( e.target && e.target.classList && e.target.classList.contains( 'tb-compare-diff-checkbox' ) ) {
			var table = document.querySelector( '.tb-compare-table' );
			if ( table ) {
				table.classList.toggle( 'tb-compare-table--only-diff', e.target.checked );
			}
		}
	} );

	document.addEventListener( 'keydown', function ( e ) {
		if ( e.key === 'Escape' ) {
			closeHeaderPopup( 'wishlist' );
			closeHeaderPopup( 'compare' );
		}
	} );

	// Re-mark buttons whenever AJAX content (filters, load more, quick view, product tabs) loads.
	document.addEventListener( 'tb:cards-loaded', function ( e ) {
		markButtons( e.detail && e.detail.root ? e.detail.root : document );
	} );

	// Keep tabs in sync via the storage event.
	window.addEventListener( 'storage', function ( e ) {
		if ( e.key === WISHLIST_KEY ) {
			markButtons( document );
			refreshHeaderPopupUI( 'wishlist' );
			var wlPage = document.querySelector( '[data-tb-wishlist-page]' );
			if ( wlPage ) {
				loadWishlistPage( wlPage, 'set' );
			}
		} else if ( e.key === COMPARE_KEY ) {
			markButtons( document );
			refreshHeaderPopupUI( 'compare' );
			var cpPage = document.querySelector( '[data-tb-compare-page]' );
			if ( cpPage ) {
				loadComparePage( cpPage );
			}
		}
	} );

	/* ==========================================================================
	   7. Initial Boot
	   ========================================================================== */

	function init() {
		var localWl = getWishlist();

		// Logged-in two-way merge on boot: merge localStorage items with server user meta.
		if ( params.isLoggedIn && Array.isArray( params.serverWishlist ) ) {
			var serverWl = parseIds( params.serverWishlist, 100 );
			var merged = serverWl.slice();
			var hasNewLocal = false;

			localWl.forEach( function ( id ) {
				if ( merged.indexOf( id ) === -1 ) {
					merged.push( id );
					hasNewLocal = true;
				}
			} );

			saveWishlistLocal( merged );
			if ( hasNewLocal ) {
				syncWishlistWithServer( merged, 'merge' );
			}
		} else {
			saveWishlistLocal( localWl );
		}

		saveCompareLocal( getCompare() );
		markButtons( document );
		mountHeaderPopups();

		var wlPage = document.querySelector( '[data-tb-wishlist-page]' );
		if ( wlPage ) {
			loadWishlistPage( wlPage, params.isLoggedIn ? 'merge' : 'set' );
		}

		var cpPage = document.querySelector( '[data-tb-compare-page]' );
		if ( cpPage ) {
			loadComparePage( cpPage );
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
