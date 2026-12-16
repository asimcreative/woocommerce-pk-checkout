/**
 * PK Checkout for WooCommerce - classic checkout and My Account address forms.
 *
 * - Turns the Town / City text input into a searchable select (selectWoo)
 *   while the country is Pakistan, and back into a text input otherwise.
 * - Optionally filters cities by the selected province.
 * - Refreshes the order review when the payment method or city changes, so the
 *   COD fee and per-city COD rules are applied live.
 *
 * @package AsimSaleem\PkCheckout
 */
( function ( $ ) {
	'use strict';

	var cfg = window.pkwcCheckout;
	if ( ! cfg || ! $ ) {
		return;
	}

	var GROUPS = [ 'billing', 'shipping' ];
	var originals = {}; // Detached original <input> elements, keyed by group.
	var knownCities = {}; // Lowercased city name => true.
	var allCities = [];

	$.each( cfg.cities || {}, function ( code, list ) {
		$.each( list, function ( i, name ) {
			var key = String( name ).toLowerCase();
			if ( ! knownCities[ key ] ) {
				knownCities[ key ] = true;
				allCities.push( name );
			}
		} );
	} );
	allCities.sort( function ( a, b ) {
		return a.localeCompare( b );
	} );

	function hasSelectWoo() {
		return typeof $.fn.selectWoo === 'function';
	}

	function countryOf( group ) {
		var $country = $( '#' + group + '_country' );
		return $country.length ? String( $country.val() || '' ) : '';
	}

	function stateOf( group ) {
		return String( $( '#' + group + '_state' ).val() || '' );
	}

	function citiesFor( group ) {
		var state = stateOf( group );
		if ( cfg.filterByProvince && state && cfg.cities[ state ] ) {
			return cfg.cities[ state ].slice();
		}
		return allCities.slice();
	}

	function isKnown( name ) {
		return !! knownCities[ String( name ).toLowerCase() ];
	}

	function inList( list, name ) {
		var needle = String( name ).toLowerCase();
		for ( var i = 0; i < list.length; i++ ) {
			if ( String( list[ i ] ).toLowerCase() === needle ) {
				return list[ i ];
			}
		}
		return null;
	}

	function populate( $select, list, current ) {
		var match = current ? inList( list, current ) : null;

		// Drop the current value if it belongs to a different province, or if
		// free-text cities are not allowed.
		if ( current && ! match && ( isKnown( current ) || ! cfg.allowCustom ) ) {
			current = '';
		}

		$select.empty().append( $( '<option></option>' ).attr( 'value', '' ).text( cfg.i18n.placeholder ) );

		$.each( list, function ( i, name ) {
			$select.append( $( '<option></option>' ).attr( 'value', name ).text( name ) );
		} );

		if ( current && ! match ) {
			$select.append( $( '<option></option>' ).attr( 'value', current ).text( current ) );
		}

		$select.val( match || current || '' );
		$select.data( 'pkwcState', stateOf( $select.data( 'pkwcGroup' ) ) );
	}

	function initSelectWoo( $select ) {
		if ( ! hasSelectWoo() ) {
			return;
		}
		if ( $select.data( 'select2' ) ) {
			$select.selectWoo( 'destroy' );
		}
		$select.selectWoo( {
			width: '100%',
			placeholder: cfg.i18n.placeholder,
			tags: !! cfg.allowCustom,
			language: {
				noResults: function () {
					return cfg.i18n.noResults;
				}
			}
		} );
	}

	function toSelect( group ) {
		var $field = $( '#' + group + '_city' );
		if ( ! $field.length ) {
			return;
		}

		if ( $field.is( 'select.pkwc-city-select' ) ) {
			// Already a select: only rebuild when the province changed.
			if ( $field.data( 'pkwcState' ) !== stateOf( group ) ) {
				populate( $field, citiesFor( group ), String( $field.val() || '' ) );
				initSelectWoo( $field );
			}
			return;
		}

		if ( ! $field.is( 'input' ) ) {
			return; // Some other plugin already replaced the field.
		}

		var current = String( $field.val() || '' );
		var $select = $( '<select></select>' )
			.attr( {
				id: $field.attr( 'id' ),
				name: $field.attr( 'name' ),
				autocomplete: $field.attr( 'autocomplete' ) || 'address-level2',
				'data-placeholder': cfg.i18n.placeholder
			} )
			.addClass( 'select pkwc-city-select' )
			.data( 'pkwcGroup', group );

		$.each( [ 'aria-required', 'aria-invalid', 'aria-describedby', 'required' ], function ( i, attr ) {
			var value = $field.attr( attr );
			if ( typeof value !== 'undefined' ) {
				$select.attr( attr, value );
			}
		} );

		$select.insertAfter( $field );
		originals[ group ] = $field.detach();

		populate( $select, citiesFor( group ), current );
		initSelectWoo( $select );
	}

	function toInput( group ) {
		var $select = $( '#' + group + '_city' );
		if ( ! $select.is( 'select.pkwc-city-select' ) ) {
			return;
		}

		var value = String( $select.val() || '' );
		var $input = originals[ group ] || $( '<input type="text" class="input-text" />' ).attr( {
			id: $select.attr( 'id' ),
			name: $select.attr( 'name' ),
			autocomplete: 'address-level2'
		} );

		if ( hasSelectWoo() && $select.data( 'select2' ) ) {
			$select.selectWoo( 'destroy' );
		}

		$input.val( value ).insertAfter( $select );
		$select.remove();
		delete originals[ group ];
	}

	function refresh( group ) {
		if ( ! cfg.citySelect ) {
			return;
		}
		if ( countryOf( group ) === 'PK' ) {
			toSelect( group );
		} else {
			toInput( group );
		}
	}

	function refreshAll() {
		$.each( GROUPS, function ( i, group ) {
			refresh( group );
		} );
	}

	function updateCheckout() {
		if ( $( 'form.checkout' ).length ) {
			$( document.body ).trigger( 'update_checkout' );
		}
	}

	$( function () {
		refreshAll();

		// Fired by WooCommerce after the country changes and the state field is rebuilt.
		$( document.body ).on( 'country_to_state_changed', function () {
			refreshAll();
		} );

		$( document.body ).on( 'change', '#billing_state, #shipping_state', function () {
			refresh( this.id.indexOf( 'shipping' ) === 0 ? 'shipping' : 'billing' );
		} );

		if ( cfg.refreshOnCity ) {
			$( document.body ).on( 'change', '#billing_city, #shipping_city', updateCheckout );
		}

		if ( cfg.refreshOnPayment ) {
			$( 'form.checkout' ).on( 'change', 'input[name="payment_method"]', updateCheckout );
		}
	} );
}( window.jQuery ) );
