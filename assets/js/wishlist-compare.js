/**
 * Horizon Store - Wishlist & Product Compare UI (Vanilla JS, No jQuery)
 *
 * - Wishlist storage: localStorage ("horizon_store_wishlist") + cookie fallback + logged-in AJAX sync.
 * - Compare storage: localStorage ("horizon_store_compare", max 10 IDs) + cookie fallback.
 * - Live header count badges (.tb-wishlist-count, .tb-compare-count) synced across tabs via storage event.
 * - Accessible aria-live toast notifications.
 * - Floating compare bar when 2+ products are selected.
 * - Cache-friendly AJAX rendering for wishlist and compare pages.
 */
( function () {
	'use strict';

	var WISHLIST_KEY = 'horizon_store_wishlist';
	var COMPARE_KEY = 'horizon_store_compare';

	var params = window.horizonStoreWishlistCompareParams || {};
	var i18n = params.i18n || {};
	var COMPARE_MAX = parseInt( params.compareMax, 10 ) || 10;

	var toastTimer = null;
	var compareItemsCache = {};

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
		fd.append( 'action', 'horizon_store_wishlist_sync' );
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
		fd.append( 'action', 'horizon_store_wishlist_load' );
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
		fd.append( 'action', 'horizon_store_wishlist_add_all' );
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
	   5. Compare Actions, Floating Bar & AJAX Table
	   ========================================================================== */

	function cacheCardMetadataFromDOM( id ) {
		var card = document.querySelector( '.tb-pcard[data-product-id="' + id + '"]' );
		if ( card ) {
			var img = card.querySelector( '.tb-pcard__img--main' );
			var titleLink = card.querySelector( '.tb-pcard__title a' );
			if ( img && titleLink ) {
				compareItemsCache[ id ] = {
					id: id,
					name: titleLink.textContent.trim(),
					url: titleLink.getAttribute( 'href' ) || '#',
					thumb: img.getAttribute( 'src' ) || ''
				};
			}
		}
	}

	function isCompareBarDismissed() {
		try {
			return '1' === window.sessionStorage.getItem( 'tb_compare_bar_dismissed' );
		} catch ( e ) {
			return false;
		}
	}

	function setCompareBarDismissed( val ) {
		try {
			if ( val ) {
				window.sessionStorage.setItem( 'tb_compare_bar_dismissed', '1' );
			} else {
				window.sessionStorage.removeItem( 'tb_compare_bar_dismissed' );
			}
		} catch ( e ) {
			/* sessionStorage unavailable */
		}
	}

	function renderCompareBar( items ) {
		var bar = document.getElementById( 'tb-compare-bar' );
		if ( ! bar ) {
			return;
		}
		var isComparePage = !! document.querySelector( '[data-tb-compare-page]' );
		var list = getCompare();

		if ( list.length < 2 || isComparePage || isCompareBarDismissed() ) {
			bar.classList.remove( 'is-visible' );
			bar.setAttribute( 'aria-hidden', 'true' );
			bar.hidden = true;
			return;
		}

		if ( Array.isArray( items ) ) {
			items.forEach( function ( it ) {
				if ( it && it.id ) {
					compareItemsCache[ it.id ] = it;
				}
			} );
		}

		var countEl = bar.querySelector( '.tb-compare-bar__count' );
		if ( countEl ) {
			countEl.textContent = String( list.length );
		}

		var thumbsWrap = bar.querySelector( '.tb-compare-bar__thumbs' );
		if ( thumbsWrap ) {
			thumbsWrap.innerHTML = '';
			list.forEach( function ( id ) {
				var meta = compareItemsCache[ id ];
				var itemEl = document.createElement( 'div' );
				itemEl.className = 'tb-compare-bar__item';
				itemEl.setAttribute( 'role', 'listitem' );

				if ( meta && meta.thumb ) {
					var link = document.createElement( 'a' );
					link.href = meta.url || '#';
					link.className = 'tb-compare-bar__thumb-link';
					link.title = meta.name || '';
					var img = document.createElement( 'img' );
					img.src = meta.thumb;
					img.alt = meta.name || '';
					img.className = 'tb-compare-bar__thumb';
					link.appendChild( img );
					itemEl.appendChild( link );
				} else {
					var placeholder = document.createElement( 'span' );
					placeholder.className = 'tb-compare-bar__thumb tb-compare-bar__thumb--placeholder';
					placeholder.textContent = '#' + id;
					itemEl.appendChild( placeholder );
				}

				var rmBtn = document.createElement( 'button' );
				rmBtn.type = 'button';
				rmBtn.className = 'tb-reset-btn tb-compare-bar__remove tb-compare-remove';
				rmBtn.setAttribute( 'data-product-id', String( id ) );
				rmBtn.setAttribute( 'aria-label', i18n.removeCompare || 'Remove from compare' );
				rmBtn.innerHTML = '&times;';
				itemEl.appendChild( rmBtn );

				thumbsWrap.appendChild( itemEl );
			} );
		}

		bar.hidden = false;
		bar.setAttribute( 'aria-hidden', 'false' );
		requestAnimationFrame( function () {
			bar.classList.add( 'is-visible' );
		} );
	}

	function refreshCompareBarFromServer() {
		var list = getCompare();
		if ( list.length < 2 || document.querySelector( '[data-tb-compare-page]' ) ) {
			renderCompareBar( [] );
			return;
		}

		// Check if all items are already in cache.
		var missing = list.some( function ( id ) {
			cacheCardMetadataFromDOM( id );
			return ! compareItemsCache[ id ];
		} );

		if ( ! missing ) {
			renderCompareBar();
			return;
		}

		if ( ! params.ajaxUrl ) {
			renderCompareBar();
			return;
		}

		var fd = new FormData();
		fd.append( 'action', 'horizon_store_compare_load' );
		fd.append( 'nonce', params.nonce );
		fd.append( 'ids', JSON.stringify( list ) );

		fetch( params.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: fd
		} )
			.then( function ( r ) { return r.json(); } )
			.then( function ( res ) {
				if ( res && res.success && res.data ) {
					if ( Array.isArray( res.data.ids ) ) {
						saveCompareLocal( res.data.ids );
						markButtons( document );
					}
					renderCompareBar( res.data.items || [] );
				}
			} )
			.catch( function () {
				renderCompareBar();
			} );
	}

	function loadComparePage( container ) {
		if ( ! container || ! params.ajaxUrl ) {
			return;
		}
		var list = getCompare();
		var fd = new FormData();
		fd.append( 'action', 'horizon_store_compare_load' );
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
					renderCompareBar();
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
			setCompareBarDismissed( false );
		}

		saveCompareLocal( list );
		markButtons( document );
		pulseButton( triggerBtn );
		showToast( removing ? ( i18n.removedCompare || 'Removed from compare' ) : ( i18n.addedCompare || 'Added to compare' ) );

		var cpPage = document.querySelector( '[data-tb-compare-page]' );
		if ( cpPage ) {
			loadComparePage( cpPage );
		} else {
			refreshCompareBarFromServer();
		}
	}

	function clearAllCompare() {
		saveCompareLocal( [] );
		markButtons( document );
		renderCompareBar( [] );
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
			toggleCompare( cpRemove.getAttribute( 'data-product-id' ), cpRemove );
			return;
		}

		var cpDismiss = e.target.closest( '.tb-compare-bar__dismiss' );
		if ( cpDismiss ) {
			e.preventDefault();
			setCompareBarDismissed( true );
			renderCompareBar( [] );
			return;
		}

		var cpClear = e.target.closest( '.tb-compare-bar__clear, .tb-compare-clear-all' );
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

	// Re-mark buttons whenever AJAX content (filters, load more, quick view, product tabs) loads.
	document.addEventListener( 'tb:cards-loaded', function ( e ) {
		markButtons( e.detail && e.detail.root ? e.detail.root : document );
	} );

	// Keep tabs in sync via the storage event.
	window.addEventListener( 'storage', function ( e ) {
		if ( e.key === WISHLIST_KEY ) {
			markButtons( document );
			var wlPage = document.querySelector( '[data-tb-wishlist-page]' );
			if ( wlPage ) {
				loadWishlistPage( wlPage, 'set' );
			}
		} else if ( e.key === COMPARE_KEY ) {
			markButtons( document );
			var cpPage = document.querySelector( '[data-tb-compare-page]' );
			if ( cpPage ) {
				loadComparePage( cpPage );
			} else {
				refreshCompareBarFromServer();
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

		var wlPage = document.querySelector( '[data-tb-wishlist-page]' );
		if ( wlPage ) {
			loadWishlistPage( wlPage, params.isLoggedIn ? 'merge' : 'set' );
		}

		var cpPage = document.querySelector( '[data-tb-compare-page]' );
		if ( cpPage ) {
			loadComparePage( cpPage );
		} else {
			refreshCompareBarFromServer();
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
