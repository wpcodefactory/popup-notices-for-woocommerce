/**
 * Popups for WooCommerce - Admin settings
 *
 * On a phone the tabs are one row to swipe: show the open tab.
 *
 * @version 2.0.0
 * @since   2.0.0
 *
 * @author WPFactory
 */

jQuery( function ( $ ) {
	$( '.pnwc-admin-header__tabs' ).each( function () {
		var current = $( this ).find( '.current' )[ 0 ];
		if ( current && this.scrollWidth > this.clientWidth ) {
			var a = this.getBoundingClientRect(), b = current.getBoundingClientRect();
			this.scrollLeft += b.left + b.width / 2 - a.left - a.width / 2;
		}
	} );
} );
