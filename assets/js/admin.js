/**
 * Settings screen: tabs, presets, and a live preview that does not save.
 */
( function ( window, document ) {
	'use strict';

	var form = document.getElementById( 'krivoshein-snow-form' );
	if ( ! form ) {
		return;
	}

	var $ = window.jQuery;
	var timer = 0;

	function field( key ) {
		return form.querySelector( '[name="krivoshein_snow[' + key + ']"]' );
	}

	function flag( key ) {
		var box = form.querySelector( 'input[type="checkbox"][name="krivoshein_snow[' + key + ']"]' );
		return !!( box && box.checked );
	}

	function setFlag( key, on ) {
		var box = form.querySelector( 'input[type="checkbox"][name="krivoshein_snow[' + key + ']"]' );
		if ( box ) {
			box.checked = !! on;
		}
	}

	function num( key, fallback ) {
		var el = document.getElementById( 'krivoshein-snow-' + key );
		var value = el ? parseFloat( el.value ) : fallback;
		return isNaN( value ) ? fallback : value;
	}

	function setNum( key, value ) {
		var el = document.getElementById( 'krivoshein-snow-' + key );
		if ( el ) {
			el.value = String( value );
		}
	}

	function colors() {
		var inputs = form.querySelectorAll( '.krivoshein-snow-color' );
		var list = [];
		var i;
		for ( i = 0; i < inputs.length; i++ ) {
			if ( inputs[ i ].value ) {
				list.push( inputs[ i ].value );
			}
		}
		if ( ! list.length ) {
			list.push( '#ffffff' );
		}
		return list;
	}

	function setColor( input, value ) {
		if ( $ && $( input ).closest( '.wp-picker-container' ).length ) {
			if ( value ) {
				$( input ).wpColorPicker( 'color', value );
			} else {
				$( input ).val( '' );
				$( input ).closest( '.wp-picker-container' ).find( '.wp-color-result' ).css( 'background-color', 'transparent' );
			}
			return;
		}
		input.value = value || '';
	}

	function readConfig() {
		var layers = form.querySelector( 'input[name="krivoshein_snow[layers]"]:checked' );
		var scheme = field( 'garland_scheme' );
		return {
			paused: ! flag( 'enabled' ),
			colors: colors(),
			shape: field( 'shape' ) ? field( 'shape' ).value : 'mix',
			count: num( 'count', 90 ),
			mobile: true,
			mobileCount: num( 'count', 90 ),
			speed: num( 'speed', 1 ),
			sizeMin: num( 'size_min', 1.5 ),
			sizeMax: num( 'size_max', 5.5 ),
			opacity: num( 'opacity', 0.9 ),
			wind: num( 'wind', 0.45 ),
			rotation: flag( 'rotation' ),
			sway: flag( 'sway' ),
			gusts: flag( 'gusts' ),
			layers: layers ? parseInt( layers.value, 10 ) : 3,
			snowdrift: flag( 'snowdrift' ),
			cursor: flag( 'cursor_react' ),
			garland: flag( 'garland' ),
			garlandScheme: scheme ? scheme.value : 'classic',
			density: 'normal'
		};
	}

	function publish() {
		window.clearTimeout( timer );
		timer = window.setTimeout( function () {
			var canvas = document.getElementById( 'krivoshein-snow-preview' );
			if ( ! canvas ) {
				return;
			}
			canvas.dispatchEvent( new CustomEvent( 'krivoshein-snow-preview', {
				bubbles: true,
				detail: readConfig()
			} ) );
		}, 40 );
	}

	function showTab( id ) {
		var tabs = document.querySelectorAll( '.krivoshein-snow-tabs .nav-tab' );
		var sections = document.querySelectorAll( '.krivoshein-snow-section' );
		var i;
		for ( i = 0; i < tabs.length; i++ ) {
			var on = tabs[ i ].getAttribute( 'data-tab' ) === id;
			tabs[ i ].classList.toggle( 'nav-tab-active', on );
			tabs[ i ].setAttribute( 'aria-selected', on ? 'true' : 'false' );
		}
		for ( i = 0; i < sections.length; i++ ) {
			sections[ i ].classList.toggle( 'is-active', sections[ i ].getAttribute( 'data-section' ) === id );
		}
	}

	document.querySelectorAll( '.krivoshein-snow-tabs .nav-tab' ).forEach( function ( tab ) {
		tab.addEventListener( 'click', function () {
			showTab( tab.getAttribute( 'data-tab' ) );
		} );
	} );

	function applyPreset( values ) {
		var inputs = form.querySelectorAll( '.krivoshein-snow-color' );
		var i;
		for ( i = 0; i < inputs.length; i++ ) {
			var list = values.colors || [];
			setColor( inputs[ i ], list[ i ] || '' );
		}
		if ( field( 'shape' ) ) {
			field( 'shape' ).value = values.shape || 'mix';
		}
		setNum( 'count', values.count );
		setNum( 'speed', values.speed );
		setNum( 'size_min', values.size_min );
		setNum( 'size_max', values.size_max );
		setNum( 'opacity', values.opacity );
		setNum( 'wind', values.wind );
		setFlag( 'rotation', values.rotation );
		setFlag( 'sway', values.sway );
		setFlag( 'gusts', values.gusts );
		var radios = form.querySelectorAll( 'input[name="krivoshein_snow[layers]"]' );
		for ( i = 0; i < radios.length; i++ ) {
			radios[ i ].checked = String( radios[ i ].value ) === String( values.layers );
		}
		publish();
	}

	document.querySelectorAll( '[data-preset]' ).forEach( function ( button ) {
		button.addEventListener( 'click', function () {
			var pack = window.krivosheinSnowAdmin || {};
			var preset = pack.presets ? pack.presets[ button.getAttribute( 'data-preset' ) ] : null;
			if ( preset ) {
				applyPreset( preset );
			}
		} );
	} );

	if ( $ && $.fn.wpColorPicker ) {
		$( '.krivoshein-snow-color' ).wpColorPicker( {
			change: function () {
				window.setTimeout( publish, 0 );
			},
			clear: function () {
				window.setTimeout( publish, 0 );
			}
		} );
	}

	form.addEventListener( 'input', publish );
	form.addEventListener( 'change', publish );

	var reset = document.querySelector( 'input[name="action"][value="krivoshein_snow_reset"]' );
	if ( reset && reset.form && window.wp && window.wp.i18n ) {
		reset.form.addEventListener( 'submit', function ( event ) {
			var question = window.wp.i18n.__( 'Reset all settings to the defaults?', 'krivoshein-falling-snow' );
			if ( ! window.confirm( question ) ) {
				event.preventDefault();
			}
		} );
	}

	publish();
}( window, document ) );
