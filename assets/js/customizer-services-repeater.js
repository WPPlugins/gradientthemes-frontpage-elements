/**
 * Horizon Store - Services repeater control (Customizer).
 * Stores items as a JSON string: icon_type (font|svg|image), icon, svg, image,
 * title, text, link, new_tab, visible.
 */
( function ( api ) {
	'use strict';

	var cfg = window.tbSvcRepeater || {};
	var L = cfg.l10n || {};
	var ICONS = cfg.icons || [];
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

	api.controlConstructor.tb_svc_repeater = api.Control.extend( {
		ready: function () {
			var control = this;
			var root = control.container[ 0 ].querySelector( '.tb-svc-repeater' );
			var list = root.querySelector( '.tb-svc-repeater__list' );
			var addBtn = root.querySelector( '.tb-svc-repeater__add' );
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
					saveTimer = setTimeout( run, 350 );
				}
			}

			function textField( parent, item, key, label, type, idx, onInput ) {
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
				parent.appendChild( lab );
				parent.appendChild( input );
				return input;
			}

			function checkField( parent, item, key, label, onChange ) {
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
				parent.appendChild( lab );
			}

			function iconPicker( parent, item, headIcon ) {
				parent.appendChild( el( 'label', '', L.pick ) );
				var search = el( 'input' );
				search.type = 'search';
				search.placeholder = L.search;
				search.setAttribute( 'aria-label', L.search );
				search.value = item.icon ? item.icon.replace( /^dashicons-/, '' ) : '';
				var grid = el( 'div', 'tb-svc-icons' );
				grid.setAttribute( 'role', 'group' );
				grid.setAttribute( 'aria-label', L.pick );

				function filterIcons( query ) {
					var q = ( query || '' ).trim().toLowerCase().replace( /^dashicons-/, '' );
					Array.prototype.forEach.call( grid.children, function ( c ) {
						var slug = ( c.dataset.icon || '' ).toLowerCase();
						var clean = slug.replace( /^dashicons-/, '' );
						var spaced = clean.replace( /-/g, ' ' );
						var matched = ! q || slug.indexOf( q ) !== -1 || clean.indexOf( q ) !== -1 || spaced.indexOf( q ) !== -1;
						c.hidden = ! matched;
					} );
				}

				ICONS.forEach( function ( name ) {
					var b = el( 'button' );
					var cleanName = name.replace( /^dashicons-/, '' );
					b.type = 'button';
					b.title = cleanName;
					b.setAttribute( 'aria-label', cleanName );
					b.setAttribute( 'aria-pressed', item.icon === name ? 'true' : 'false' );
					b.dataset.icon = name;
					b.appendChild( el( 'span', 'dashicons ' + name ) );
					b.addEventListener( 'click', function () {
						item.icon = name;
						Array.prototype.forEach.call( grid.children, function ( c ) {
							c.setAttribute( 'aria-pressed', c === b ? 'true' : 'false' );
						} );
						headIcon.className = 'dashicons ' + name;
						search.value = cleanName;
						filterIcons( '' );
						save( true );
					} );
					grid.appendChild( b );
				} );

				search.addEventListener( 'input', function () {
					filterIcons( search.value );
				} );
				search.addEventListener( 'search', function () {
					filterIcons( search.value );
				} );

				parent.appendChild( search );
				parent.appendChild( grid );
			}

			function imageField( parent, item ) {
				var wrap = el( 'div', 'tb-svc-repeater__img' );
				var img = el( 'img' );
				img.alt = '';
				var pick = el( 'button', 'button', item.image ? L.change : L.select );
				var clear = el( 'button', 'button-link tb-svc-repeater__remove', L.removeImg );
				pick.type = clear.type = 'button';
				img.hidden = clear.hidden = ! item.image;

				function preview() {
					if ( ! item.image || ! window.wp || ! wp.media ) {
						return;
					}
					var att = wp.media.attachment( item.image );
					att.fetch().then( function () {
						var sizes = att.get( 'sizes' ) || {};
						img.src = ( sizes.thumbnail || sizes.full || {} ).url || att.get( 'url' );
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
					save( true );
				} );

				wrap.appendChild( img );
				wrap.appendChild( pick );
				wrap.appendChild( clear );
				parent.appendChild( wrap );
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
					item.icon_type = item.icon_type || 'font';

					var wrap = el( 'div', 'tb-svc-repeater__item' + ( i === openIndex ? ' is-open' : '' ) + ( item.visible ? '' : ' is-hidden' ) );
					var head = el( 'div', 'tb-svc-repeater__head' );
					var headIcon = el( 'span', item.icon_type === 'font' && item.icon ? 'dashicons ' + item.icon : 'dashicons dashicons-format-image' );
					var title = el( 'span', 'tb-svc-repeater__title', item.title || L.untitled );
					var up = el( 'button', 'button-link', '\u25B2' );
					var down = el( 'button', 'button-link', '\u25BC' );
					var remove = el( 'button', 'button-link tb-svc-repeater__remove', L.remove );
					[ up, down, remove ].forEach( function ( b ) {
						b.type = 'button';
					} );
					up.setAttribute( 'aria-label', L.up );
					down.setAttribute( 'aria-label', L.down );
					up.disabled = i === 0;
					down.disabled = i === items.length - 1;
					[ headIcon, title, up, down, remove ].forEach( function ( n ) {
						head.appendChild( n );
					} );

					var body = el( 'div', 'tb-svc-repeater__body' );
					wrap.appendChild( head );
					wrap.appendChild( body );

					checkField( body, item, 'visible', L.visible, function ( on ) {
						wrap.classList.toggle( 'is-hidden', ! on );
					} );

					// Icon type.
					var typeId = control.id + '-type-' + i;
					var typeLab = el( 'label', '', L.iconType );
					typeLab.htmlFor = typeId;
					var typeSel = el( 'select' );
					typeSel.id = typeId;
					[ [ 'font', L.font ], [ 'svg', L.svg ], [ 'image', L.image ] ].forEach( function ( o ) {
						var opt = el( 'option', '', o[ 1 ] );
						opt.value = o[ 0 ];
						opt.selected = item.icon_type === o[ 0 ];
						typeSel.appendChild( opt );
					} );
					body.appendChild( typeLab );
					body.appendChild( typeSel );

					var panes = {
						font: el( 'div' ),
						svg: el( 'div' ),
						image: el( 'div' ),
					};
					iconPicker( panes.font, item, headIcon );
					textField( panes.svg, item, 'svg', L.svgCode, 'textarea', i );
					imageField( panes.image, item );
					Object.keys( panes ).forEach( function ( k ) {
						panes[ k ].hidden = k !== item.icon_type;
						body.appendChild( panes[ k ] );
					} );
					typeSel.addEventListener( 'change', function () {
						item.icon_type = typeSel.value;
						Object.keys( panes ).forEach( function ( k ) {
							panes[ k ].hidden = k !== item.icon_type;
						} );
						headIcon.className = item.icon_type === 'font' && item.icon ? 'dashicons ' + item.icon : 'dashicons dashicons-format-image';
						save( true );
					} );

					textField( body, item, 'title', L.title, 'text', i, function ( v ) {
						title.textContent = v || L.untitled;
					} );
					textField( body, item, 'text', L.text, 'textarea', i );
					textField( body, item, 'link', L.link, 'url', i );
					checkField( body, item, 'new_tab', L.newTab );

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
				items.push( { icon_type: 'font', icon: 'dashicons-star-filled', svg: '', image: 0, title: '', text: '', link: '', new_tab: false, visible: true } );
				openIndex = items.length - 1;
				save( true );
				render();
			} );

			render();
		},
	} );
} )( wp.customize );
