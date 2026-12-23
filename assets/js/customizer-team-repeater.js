/**
 * Horizon Store - Team members repeater control (Customizer).
 * Stores members as a JSON string in a single theme_mod.
 */
( function ( api ) {
	'use strict';

	var cfg = window.tbTeamRepeater || {};
	var L = cfg.l10n || {};
	var NETS = cfg.networks || {};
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

	api.controlConstructor.tb_team_repeater = api.Control.extend( {
		ready: function () {
			var control = this;
			var root = control.container[ 0 ].querySelector( '.tb-team-repeater' );
			var list = root.querySelector( '.tb-team-repeater__list' );
			var addBtn = root.querySelector( '.tb-team-repeater__add' );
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

			function field( body, item, key, label, type, idx ) {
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
					if ( key === 'name' ) {
						body.parentNode.querySelector( '.tb-team-repeater__title' ).textContent = input.value || L.untitled;
					}
					save();
				} );
				body.appendChild( lab );
				body.appendChild( input );
				return input;
			}

			function photoField( body, item ) {
				var wrap = el( 'div', 'tb-team-repeater__photo' );
				var img = el( 'img' );
				img.alt = '';
				var pick = el( 'button', 'button', item.photo ? L.change : L.select );
				var clear = el( 'button', 'button-link tb-team-repeater__remove', L.removeImg );
				pick.type = clear.type = 'button';
				img.hidden = clear.hidden = ! item.photo;

				function preview() {
					if ( ! item.photo || ! window.wp || ! wp.media ) {
						return;
					}
					var att = wp.media.attachment( item.photo );
					att.fetch().then( function () {
						var sizes = att.get( 'sizes' ) || {};
						img.src = ( sizes.thumbnail || sizes.medium || sizes.full || {} ).url || att.get( 'url' );
					} );
				}

				pick.addEventListener( 'click', function () {
					var frame = wp.media( { title: L.photo, library: { type: 'image' }, multiple: false } );
					frame.on( 'select', function () {
						var att = frame.state().get( 'selection' ).first();
						item.photo = att.id;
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
					var wrap = el( 'div', 'tb-team-repeater__item' + ( i === openIndex ? ' is-open' : '' ) + ( item.visible ? '' : ' is-hidden' ) );
					var head = el( 'div', 'tb-team-repeater__head' );
					var title = el( 'span', 'tb-team-repeater__title', item.name || L.untitled );
					var up = el( 'button', 'button-link', '\u25B2' );
					var down = el( 'button', 'button-link', '\u25BC' );
					var remove = el( 'button', 'button-link tb-team-repeater__remove', L.remove );
					[ up, down, remove ].forEach( function ( b ) {
						b.type = 'button';
					} );
					up.setAttribute( 'aria-label', L.up );
					down.setAttribute( 'aria-label', L.down );
					up.disabled = i === 0;
					down.disabled = i === items.length - 1;
					head.appendChild( title );
					head.appendChild( up );
					head.appendChild( down );
					head.appendChild( remove );

					var body = el( 'div', 'tb-team-repeater__body' );
					wrap.appendChild( head );
					wrap.appendChild( body );

					// Visibility toggle.
					var vis = el( 'label', 'tb-check' );
					var visInput = el( 'input' );
					visInput.type = 'checkbox';
					visInput.checked = !! item.visible;
					visInput.addEventListener( 'change', function () {
						item.visible = visInput.checked;
						wrap.classList.toggle( 'is-hidden', ! item.visible );
						save( true );
					} );
					vis.appendChild( visInput );
					vis.appendChild( document.createTextNode( L.visible ) );
					body.appendChild( vis );

					photoField( body, item );
					field( body, item, 'name', L.name, 'text', i );
					field( body, item, 'role', L.role, 'text', i );
					field( body, item, 'bio', L.bio, 'textarea', i );
					field( body, item, 'email', L.email, 'email', i );
					field( body, item, 'profile', L.profile, 'url', i );

					var fs = el( 'div', 'tb-team-repeater__fs' );
					body.appendChild( fs );
					Object.keys( NETS ).forEach( function ( net ) {
						field( fs, item, net, NETS[ net ] + ' ' + L.url, 'url', i );
					} );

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
				items.push( { photo: 0, name: '', role: '', bio: '', email: '', profile: '', visible: true } );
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
