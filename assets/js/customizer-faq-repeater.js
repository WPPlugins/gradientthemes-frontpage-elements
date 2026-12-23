/**
 * Horizon Store - FAQ repeater control (Customizer).
 * Stores items as JSON in a single setting: [{ "q": "...", "a": "..." }, ...]
 */
( function ( api ) {
	'use strict';

	var L = window.tbFaqRepeater || {};

	api.controlConstructor.tb_faq_repeater = api.Control.extend( {
		ready: function () {
			var control = this;
			var root = control.container[ 0 ].querySelector( '.tb-faq-repeater' );
			var list = root.querySelector( '.tb-faq-repeater__list' );
			var addBtn = root.querySelector( '.tb-faq-repeater__add' );
			var items;

			try {
				items = JSON.parse( control.setting.get() || '[]' );
			} catch ( e ) {
				items = [];
			}
			if ( ! Array.isArray( items ) ) {
				items = [];
			}

			var openIndex = -1;

			function save() {
				control.setting.set( JSON.stringify( items ) );
			}

			function el( tag, cls, text ) {
				var node = document.createElement( tag );
				if ( cls ) {
					node.className = cls;
				}
				if ( text ) {
					node.textContent = text;
				}
				return node;
			}

			function move( from, to ) {
				if ( to < 0 || to >= items.length ) {
					return;
				}
				var it = items.splice( from, 1 )[ 0 ];
				items.splice( to, 0, it );
				openIndex = to;
				save();
				render();
			}

			function render() {
				list.innerHTML = '';
				items.forEach( function ( item, i ) {
					var wrap = el( 'div', 'tb-faq-repeater__item' + ( i === openIndex ? ' is-open' : '' ) );
					var head = el( 'div', 'tb-faq-repeater__head' );
					var title = el( 'span', 'tb-faq-repeater__title', item.q || L.untitled );
					var up = el( 'button', 'button-link', '\u25B2' );
					var down = el( 'button', 'button-link', '\u25BC' );
					var remove = el( 'button', 'button-link tb-faq-repeater__remove', L.remove );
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

					var body = el( 'div', 'tb-faq-repeater__body' );
					var qId = control.id + '-q-' + i;
					var aId = control.id + '-a-' + i;
					var qLabel = el( 'label', '', L.question );
					qLabel.htmlFor = qId;
					var q = el( 'input' );
					q.type = 'text';
					q.id = qId;
					q.value = item.q || '';
					var aLabel = el( 'label', '', L.answer );
					aLabel.htmlFor = aId;
					var a = el( 'textarea' );
					a.id = aId;
					a.value = item.a || '';

					body.appendChild( qLabel );
					body.appendChild( q );
					body.appendChild( aLabel );
					body.appendChild( a );
					wrap.appendChild( head );
					wrap.appendChild( body );
					list.appendChild( wrap );

					head.addEventListener( 'click', function ( e ) {
						if ( e.target.closest( 'button' ) ) {
							return;
						}
						openIndex = openIndex === i ? -1 : i;
						wrap.classList.toggle( 'is-open', openIndex === i );
						Array.prototype.forEach.call( list.children, function ( child, ci ) {
							if ( ci !== i ) {
								child.classList.remove( 'is-open' );
							}
						} );
					} );
					q.addEventListener( 'input', function () {
						items[ i ].q = q.value;
						title.textContent = q.value || L.untitled;
						save();
					} );
					a.addEventListener( 'input', function () {
						items[ i ].a = a.value;
						save();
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
						save();
						render();
					} );
				} );

			}

			addBtn.addEventListener( 'click', function () {
				items.push( { q: '', a: '' } );
				openIndex = items.length - 1;
				save();
				render();
				var input = list.lastChild && list.lastChild.querySelector( 'input' );
				if ( input ) {
					input.focus();
				}
			} );

			render();
		},
	} );
} )( wp.customize );
