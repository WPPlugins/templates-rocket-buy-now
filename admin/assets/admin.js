/**
 * Templates Rocket Buy Now — settings screen behaviour.
 * Shows the colour pickers only when "Custom colours" is selected.
 *
 * @package Buy_Now_Rocket
 * @since   1.0.0
 */
( function () {
	'use strict';

	var radios = document.querySelectorAll( 'input[name="bnrkt_settings[style]"]' );
	var row    = document.getElementById( 'bnrkt-color-fields' );

	if ( ! row || ! radios.length ) {
		return;
	}

	function sync() {
		var checked = document.querySelector( 'input[name="bnrkt_settings[style]"]:checked' );
		row.style.display = ( checked && 'custom' === checked.value ) ? '' : 'none';
	}

	Array.prototype.forEach.call( radios, function ( radio ) {
		radio.addEventListener( 'change', sync );
	} );

	sync();
} )();
