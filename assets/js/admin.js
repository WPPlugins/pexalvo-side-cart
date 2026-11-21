( function ( $ ) {
    'use strict';
    $( function () {
        $( '.pexalvo-admin .pexalvo-color-field' ).each( function () {
            var field = $( this );
            var original = field.val();
            var hex = /^#(?:[a-f\d]{3}|[a-f\d]{6})$/i;
            var initializing = true;
            if ( typeof field.wpColorPicker !== 'function' ) return;
            // Iris converts rgba to opaque hex. Keep the submitted value in its
            // own visible field and use an unnamed core picker as a palette.
            var palette = $( '<input>', { type: 'text', id: field.attr( 'id' ) + '-palette' } );
            palette.val( hex.test( original ) ? original : '' ).insertAfter( field ).wpColorPicker( {
                change: function ( event, ui ) {
                    if ( ! initializing ) field.val( ui.color.toString() ).trigger( 'change' );
                },
                clear: function () {
                    if ( ! initializing ) field.val( '' ).trigger( 'change' );
                }
            } );
            initializing = false;
            field.data( 'pexalvoRefreshPalette', function ( value ) {
                // Refresh the auxiliary picker without normalizing the saved
                // raw color (rgba, alpha hex and Divi references included).
                initializing = true;
                if ( hex.test( value ) ) palette.wpColorPicker( 'color', value );
                else palette.closest( '.wp-picker-container' ).find( '.wp-picker-clear' ).trigger( 'click' );
                initializing = false;
            } );
            field.on( 'input', function () {
                var value = field.val();
                if ( hex.test( value ) ) palette.wpColorPicker( 'color', value );
            } );
        } );
    } );
}( jQuery ) );
