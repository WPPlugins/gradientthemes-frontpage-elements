/**
 * Horizon Store - Testimonials repeater control (Customizer).
 * Stores items as JSON in a single theme_mod.
 */
( function ( api ) {
	'use strict';

	var cfg = window.tbTestiRepeater || {};
	var L = cfg.l10n || {};
	var MAX = parseInt( cfg.max, 10 ) || 12;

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

	api.controlConstructor.tb_testi_repeater = api.Control.extend( {
		ready: function () {
			var control = this;
			var root = control.container[ 0 ].querySelector( '.tb-testi-repeater' );
			var list = root.querySelector( '.tb-testi-repeater__list' );
			var addBtn = root.querySelector( '.tb-testi-repeater__add' );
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

			function checkField( body, item, key, label, onChange ) {
				var lab = el( 'label', 'tb-check' );
				var input = el( 'input' );
				input.type = 'checkbox';
				input.checked = !! item[ key ];
				input.addEventListener( 'change', function () {
					item[ key ] = input.checked;
					if ( onChange ) {
						onChange( input.checked );
					}
					save( true );
				} );
				lab.appendChild( input );
				lab.appendChild( document.createTextNode( label ) );
				body.appendChild( lab );
			}

			function photoField( body, item ) {
				var wrap = el( 'div', 'tb-testi-repeater__photo' );
				var img = el( 'img' );
				img.alt = '';
				var pick = el( 'button', 'button', item.photo ? L.change : L.select );
				var clear = el( 'button', 'button-link tb-testi-repeater__remove', L.removeImg );
				pick.type = clear.type = 'button';
				img.hidden = clear.hidden = ! item.photo;

				function preview() {
					if ( ! item.photo || ! window.wp || ! wp.media ) {
						return;
					}
					var att = wp.media.attachment( item.photo );
					att.fetch().then( function () {
						var sizes = att.get( 'sizes' ) || {};
						img.src = ( sizes.thumbnail || sizes.full || {} ).url || att.get( 'url' );
					} );
				}

				pick.addEventListener( 'click', function () {
					var frame = wp.media( { title: L.photo, library: { type: 'image' }, multiple: false } );
					frame.on( 'select', function () {
						item.photo = frame.state().get( 'selection' ).first().id;
						img.hidden = clear.hidden = false;
						pick.textContent = L.change;
						preview();
						save( true );
					} );
					frame.open();
				} );
				clear.addEventListener( 'click', function () {
					item.photo = 0;
					img.hidden = clear.hidden = true;
					img.removeAttribute( 'src' );
					pick.textContent = L.select;
					save( true );
				} );

				body.appendChild( el( 'label', '', L.photo ) );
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
					if ( item.visible === undefined ) {
						item.visible = true;
					}
					if ( item.verified === undefined ) {
						item.verified = true;
					}
					item.rating = Math.max( 1, Math.min( 5, parseInt( item.rating, 10 ) || 5 ) );

					var wrap = el( 'div', 'tb-testi-repeater__item' + ( i === openIndex ? ' is-open' : '' ) + ( item.visible ? '' : ' is-hidden' ) );
					var head = el( 'div', 'tb-testi-repeater__head' );
					var title = el( 'span', 'tb-testi-repeater__title', item.name || L.untitled );
					var stars = el( 'span', 'tb-testi-repeater__stars', new Array( item.rating + 1 ).join( '\u2605' ) );
					var up = el( 'button', 'button-link', '\u25B2' );
					var down = el( 'button', 'button-link', '\u25BC' );
					var remove = el( 'button', 'button-link tb-testi-repeater__remove', L.remove );
					[ up, down, remove ].forEach( function ( b ) {
						b.type = 'button';
					} );
					up.setAttribute( 'aria-label', L.up );
					down.setAttribute( 'aria-label', L.down );
					up.disabled = i === 0;
					down.disabled = i === items.length - 1;
					[ title, stars, up, down, remove ].forEach( function ( n ) {
						head.appendChild( n );
					} );

					var body = el( 'div', 'tb-testi-repeater__body' );
					wrap.appendChild( head );
					wrap.appendChild( body );

					checkField( body, item, 'visible', L.visible, function ( on ) {
						wrap.classList.toggle( 'is-hidden', ! on );
					} );
					checkField( body, item, 'verified', L.verified );
					photoField( body, item );
					field( body, item, 'name', L.name, 'text', i, function ( v ) {
						title.textContent = v || L.untitled;
					} );
					field( body, item, 'role', L.role, 'text', i );

					// Rating select (1-5).
					var rId = control.id + '-rating-' + i;
					var rLab = el( 'label', '', L.rating );
					rLab.htmlFor = rId;
					var rSel = el( 'select' );
					rSel.id = rId;
					for ( var r = 5; r >= 1; r-- ) {
						var opt = el( 'option', '', r + ' \u2605' );
						opt.value = String( r );
						opt.selected = item.rating === r;
						rSel.appendChild( opt );
					}
					rSel.addEventListener( 'change', function () {
						item.rating = parseInt( rSel.value, 10 ) || 5;
						stars.textContent = new Array( item.rating + 1 ).join( '\u2605' );
						save( true );
					} );
					body.appendChild( rLab );
					body.appendChild( rSel );

					field( body, item, 'text', L.text, 'textarea', i );
					field( body, item, 'product', L.product, 'text', i );
					field( body, item, 'date', L.date, 'text', i );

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
				items.push( { photo: 0, name: '', role: '', rating: 5, text: '', product: '', date: '', verified: true, visible: true } );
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
