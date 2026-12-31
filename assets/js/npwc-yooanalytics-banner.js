/* Remembers when the YooAnalytics banner is dismissed. WordPress adds the button and hides the notice. */

jQuery( function ( $ ) {
	$( document ).on( 'click', '.npwc-yoo-notice .notice-dismiss', function () {
		$.post( npwcYooAnalyticsBanner.ajaxUrl, {
			action: npwcYooAnalyticsBanner.action,
			nonce: npwcYooAnalyticsBanner.nonce
		} );
	} );

	$( document ).on( 'click', '.npwc-yoo-banner__dismiss', function () {
		$( this ).closest( '.npwc-yoo-notice' ).find( '.notice-dismiss' ).trigger( 'click' );
	} );
} );
