/**
 * Gradient Front Page Elements - Banners repeater control (Customizer).
 * Stores up to 4 banner items as a JSON array:
 * [{ image, link_text, link_url }, ...]
 */
( function ( api ) {
	'use strict';

	var cfg = window.tbBannerRepeater || {};
	var L = cfg.l10n || {};
	var MAX = parseInt( cfg.max, 10 ) || 4;

	function el( tag, cls, text ) {
		var n = document.createElement( tag );
		if ( cls ) {
			n.className = cls;
		}
		if ( text ) {
			n.textContent = text;
		}
		return n;
	}

	api.controlConstructor.tb_banner_repeater = api.Control.extend( {
		ready: function () {
			var control = this;
			var root = control.container[ 0 ].querySelector( '.tb-banner-repeater' );
			var list = root.querySelector( '.tb-banner-repeater__list' );
			var addBtn = root.querySelector( '.tb-banner-repeater__add' );
			var openIndex = -1;
			var items;

			try {
				items = JSON.parse( control.setting.get() || '[]' );
			} catch ( e ) {
				items = [];
			}
			if ( ! Array.isArray( items ) ) {
				items = [];
			}

			var saveTimer;
			function save( immediate ) {
				clearTimeout( saveTimer );
				var run = function () {
					control.setting.set( JSON.stringify( items ) );
				};
				if ( immediate ) {
					run();
				} else {
					saveTimer = setTimeout( run, 300 );
				}
			}

			function field( body, item, key, label, type, idx, onInput ) {
				var id = control.id + '-' + key + '-' + idx;
				var lab = el( 'label', '', label );
				lab.htmlFor = id;
				var input = el( 'input' );
				input.type = type;
				input.id = id;
				input.value = item[ key ] || '';
				input.addEventListener( 'input', function () {
					item[ key ] = input.value;
					if ( onInput ) {
						onInput( input.value );
					}
					save();
				} );
				body.appendChild( lab );
				body.appendChild( input );
				return input;
			}

			function imageField( body, item, headThumb ) {
				var wrap = el( 'div', 'tb-banner-repeater__img' );
				var img = el( 'img' );
				img.alt = '';
				var pick = el( 'button', 'button', item.image ? L.change : L.select );
				var clear = el( 'button', 'button-link tb-banner-repeater__remove', L.removeImg );
				pick.type = clear.type = 'button';
				img.hidden = clear.hidden = ! item.image;

				function preview() {
					if ( ! item.image || ! window.wp || ! wp.media ) {
						if ( headThumb ) {
							headThumb.hidden = true;
							headThumb.removeAttribute( 'src' );
						}
						return;
					}
					var att = wp.media.attachment( item.image );
					att.fetch().then( function () {
						var sizes = att.get( 'sizes' ) || {};
						var url = ( sizes.thumbnail || sizes.medium || sizes.full || {} ).url || att.get( 'url' );
						if ( url ) {
							img.src = url;
							if ( headThumb ) {
								headThumb.src = url;
								headThumb.hidden = false;
							}
						}
					} );
				}

				pick.addEventListener( 'click', function () {
					var frame = wp.media( { title: L.image, library: { type: 'image' }, multiple: false } );
					frame.on( 'select', function () {
						item.image = frame.state().get( 'selection' ).first().id;
						img.hidden = clear.hidden = false;
						pick.textContent = L.change;
						preview();
						save( true );
					} );
					frame.open();
				} );

				clear.addEventListener( 'click', function () {
					item.image = 0;
					img.hidden = clear.hidden = true;
					img.removeAttribute( 'src' );
					pick.textContent = L.select;
					preview();
					save( true );
				} );

				body.appendChild( el( 'label', '', L.image ) );
				wrap.appendChild( img );
				wrap.appendChild( pick );
				wrap.appendChild( clear );
				body.appendChild( wrap );
				preview();
			}

			function move( from, to ) {
				if ( to < 0 || to >= items.length ) {
					return;
				}
				items.splice( to, 0, items.splice( from, 1 )[ 0 ] );
				openIndex = to;
				save( true );
				render();
			}

			function render() {
				list.innerHTML = '';
				items.forEach( function ( item, i ) {
					var wrap = el( 'div', 'tb-banner-repeater__item' + ( i === openIndex ? ' is-open' : '' ) );
					var head = el( 'div', 'tb-banner-repeater__head' );
					var headThumb = el( 'img', 'tb-banner-repeater__thumb' );
					headThumb.alt = '';
					headThumb.hidden = true;
					var title = el( 'span', 'tb-banner-repeater__title', item.link_text || ( L.bannerPrefix + ' ' + ( i + 1 ) ) );
					var up = el( 'button', 'button-link', '\u25B2' );
					var down = el( 'button', 'button-link', '\u25BC' );
					var remove = el( 'button', 'button-link tb-banner-repeater__remove', L.remove );
					[ up, down, remove ].forEach( function ( b ) {
						b.type = 'button';
					} );
					up.setAttribute( 'aria-label', L.up );
					down.setAttribute( 'aria-label', L.down );
					up.disabled = i === 0;
					down.disabled = i === items.length - 1;

					head.appendChild( headThumb );
					head.appendChild( title );
					head.appendChild( up );
					head.appendChild( down );
					head.appendChild( remove );

					var body = el( 'div', 'tb-banner-repeater__body' );
					wrap.appendChild( head );
					wrap.appendChild( body );

					imageField( body, item, headThumb );
					field( body, item, 'link_text', L.linkText, 'text', i, function ( v ) {
						title.textContent = v || ( L.bannerPrefix + ' ' + ( i + 1 ) );
					} );
					field( body, item, 'link_url', L.linkUrl, 'url', i );

					head.addEventListener( 'click', function ( e ) {
						if ( e.target.closest( 'button' ) ) {
							return;
						}
						openIndex = openIndex === i ? -1 : i;
						Array.prototype.forEach.call( list.children, function ( child, ci ) {
							child.classList.toggle( 'is-open', ci === openIndex );
						} );
					} );
					up.addEventListener( 'click', function () {
						move( i, i - 1 );
					} );
					down.addEventListener( 'click', function () {
						move( i, i + 1 );
					} );
					remove.addEventListener( 'click', function () {
						items.splice( i, 1 );
						openIndex = -1;
						save( true );
						render();
					} );

					list.appendChild( wrap );
				} );

				addBtn.disabled = items.length >= MAX;
				addBtn.title = items.length >= MAX ? L.max : '';
			}

			addBtn.addEventListener( 'click', function () {
				if ( items.length >= MAX ) {
					return;
				}
				items.push( { image: 0, link_text: L.defaultLinkText || 'Shop Now', link_url: '' } );
				openIndex = items.length - 1;
				save( true );
				render();
			} );

			render();
		},
	} );
} )( wp.customize );
