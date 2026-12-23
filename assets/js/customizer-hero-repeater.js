/**
 * Horizon Store - Hero Slides repeater control (Customizer).
 * Stores slides as a JSON array in a single theme_mod ("tb_hs_hero_slides"):
 * [{ image_id, subtitle, title, text, btn_text, btn_url }, ...]
 */
( function ( api ) {
	'use strict';

	var cfg = window.tbHeroRepeater || {};
	var L = cfg.l10n || {};
	var MAX = parseInt( cfg.max, 10 ) || 8;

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

	api.controlConstructor.tb_hero_repeater = api.Control.extend( {
		ready: function () {
			var control = this;
			var root = control.container[ 0 ].querySelector( '.tb-hero-repeater' );
			var list = root.querySelector( '.tb-hero-repeater__list' );
			var addBtn = root.querySelector( '.tb-hero-repeater__add' );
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
				var input = type === 'textarea' ? el( 'textarea' ) : el( 'input' );
				if ( type !== 'textarea' ) {
					input.type = type;
				}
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
				var wrap = el( 'div', 'tb-hero-repeater__img' );
				var img = el( 'img' );
				img.alt = '';
				var pick = el( 'button', 'button', item.image_id ? L.change : L.select );
				var clear = el( 'button', 'button-link tb-hero-repeater__remove', L.removeImg );
				pick.type = clear.type = 'button';
				img.hidden = clear.hidden = ! item.image_id;

				function setPreviewUrl( url ) {
					if ( url ) {
						img.src = url;
						img.hidden = false;
						if ( headThumb ) {
							headThumb.src = url;
							headThumb.hidden = false;
						}
					} else {
						img.hidden = true;
						img.removeAttribute( 'src' );
						if ( headThumb ) {
							headThumb.hidden = true;
							headThumb.removeAttribute( 'src' );
						}
					}
				}

				function preview() {
					if ( ! item.image_id || ! window.wp || ! wp.media ) {
						setPreviewUrl( '' );
						return;
					}
					var att = wp.media.attachment( item.image_id );
					var extract = function () {
						var sizes = att.get( 'sizes' ) || {};
						return ( sizes.thumbnail || sizes.medium || sizes.full || {} ).url || att.get( 'url' ) || '';
					};
					var existing = extract();
					if ( existing ) {
						setPreviewUrl( existing );
						return;
					}
					att.fetch().then( function () {
						setPreviewUrl( extract() );
					} );
				}

				pick.addEventListener( 'click', function () {
					var frame = wp.media( { title: L.image, library: { type: 'image' }, multiple: false } );
					frame.on( 'select', function () {
						var selected = frame.state().get( 'selection' ).first();
						var data = selected ? selected.toJSON() : {};
						item.image_id = parseInt( data.id, 10 ) || 0;
						var sizes = data.sizes || {};
						var url = ( sizes.thumbnail || sizes.medium || sizes.full || {} ).url || data.url || '';
						clear.hidden = ! item.image_id;
						pick.textContent = item.image_id ? L.change : L.select;
						if ( url ) {
							setPreviewUrl( url );
						} else {
							preview();
						}
						save( true );
					} );
					frame.open();
				} );

				clear.addEventListener( 'click', function () {
					item.image_id = 0;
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
					var wrap = el( 'div', 'tb-hero-repeater__item' + ( i === openIndex ? ' is-open' : '' ) );
					var head = el( 'div', 'tb-hero-repeater__head' );
					var headThumb = el( 'img', 'tb-hero-repeater__thumb' );
					headThumb.alt = '';
					headThumb.hidden = true;
					var title = el( 'span', 'tb-hero-repeater__title', item.title || ( L.slidePrefix + ' ' + ( i + 1 ) ) );
					var up = el( 'button', 'button-link', '\u25B2' );
					var down = el( 'button', 'button-link', '\u25BC' );
					var remove = el( 'button', 'button-link tb-hero-repeater__remove', L.remove );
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

					var body = el( 'div', 'tb-hero-repeater__body' );
					wrap.appendChild( head );
					wrap.appendChild( body );

					imageField( body, item, headThumb );
					field( body, item, 'subtitle', L.subtitle, 'text', i );
					field( body, item, 'title', L.title, 'text', i, function ( v ) {
						title.textContent = v || ( L.slidePrefix + ' ' + ( i + 1 ) );
					} );
					field( body, item, 'text', L.text, 'textarea', i );
					field( body, item, 'btn_text', L.btnText, 'text', i );
					field( body, item, 'btn_url', L.btnUrl, 'url', i );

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
				items.push( { image_id: 0, subtitle: '', title: '', text: '', btn_text: '', btn_url: '' } );
				openIndex = items.length - 1;
				save( true );
				render();
				var input = list.lastChild && list.lastChild.querySelector( 'input[type=text]' );
				if ( input ) {
					input.focus();
				}
			} );

			render();
		},
	} );
} )( wp.customize );
