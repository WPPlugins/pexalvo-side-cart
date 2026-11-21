( function ( $, window, document ) {
    'use strict';
    $( function () {
        var config = window.PEXALVO_ADMIN;
        var form = $( '.pexalvo-settings-form' );
        var fields = [];
        var loading = null;
        var submitting = false;
        var disabledForSubmit = [];
        if ( ! config || ! config.ajaxUrl || ! config.nonce || ! form.length ) return;

        function value( entry ) {
            return entry.type === 'toggle' ? ( entry.input.prop( 'checked' ) ? 'yes' : 'no' ) : String( entry.input.val() || '' );
        }

        function displayValue( entry, raw ) {
            var text = raw == null ? '' : String( raw );
            if ( entry.type === 'color' && text.indexOf( '$variable(' ) === 0 ) return '';
            if ( entry.type === 'font' ) return text.split( '|' )[ 0 ] === 'Default' ? '' : text.split( '|' )[ 0 ];
            return text;
        }

        function dirty( entry ) {
            return value( entry ) !== entry.baseline || entry.reset.prop( 'checked' ) === true;
        }

        form.find( '[data-pexalvo-key]' ).each( function () {
            var row = $( this );
            var key = row.attr( 'data-pexalvo-key' );
            var entry = {
                key: key, row: row, type: row.attr( 'data-pexalvo-type' ),
                input: row.find( '[name="pexalvo_settings[' + key + ']"]' ).not( '[type="hidden"]' ).first(),
                reset: row.find( '[name="pexalvo_reset_color[' + key + ']"]' )
            };
            entry.baseline = value( entry );
            fields.push( entry );
        } );

        function applySettings( settings ) {
            fields.forEach( function ( entry ) {
                if ( ! Object.prototype.hasOwnProperty.call( settings, entry.key ) ) return;
                var raw = settings[ entry.key ];
                var next = displayValue( entry, raw );
                if ( ! dirty( entry ) ) {
                    if ( entry.type === 'toggle' ) entry.input.prop( 'checked', next === 'yes' );
                    else entry.input.val( next );
                    if ( entry.type === 'color' ) {
                        var globalColor = String( raw ).indexOf( '$variable(' ) === 0;
                        entry.input.attr( 'placeholder', globalColor ? config.keepDiviColor : '' );
                        entry.row.find( '.pexalvo-color-note,.pexalvo-color-reset' ).prop( 'hidden', ! globalColor );
                        var palette = entry.input.data( 'pexalvoRefreshPalette' );
                        if ( typeof palette === 'function' ) palette( next );
                    }
                }
                // Retain local edits, while comparing their next save against
                // the latest server value rather than an obsolete form.
                entry.baseline = next;
            } );
        }

        function refreshSettings() {
            if ( submitting || document.visibilityState === 'hidden' ) return;
            if ( loading ) return loading;
            loading = $.post( config.ajaxUrl, { action: 'pexalvo_divi_get_settings', nonce: config.nonce } )
                .done( function ( response ) {
                    if ( submitting || ! response || ! response.success || ! response.data || ! response.data.settings ) return;
                    if ( response.data.nonce ) config.nonce = response.data.nonce;
                    applySettings( response.data.settings );
                } )
                .always( function () { loading = null; } );
            return loading;
        }

        form.on( 'submit.pexalvoSettingsSync', function () {
            submitting = true;
            // The shared writer accepts partial settings. Submit only local
            // changes so another editor's saved styles cannot be rolled back.
            fields.forEach( function ( entry ) {
                if ( dirty( entry ) ) {
                    if ( entry.type === 'color' && value( entry ) === '' ) entry.reset.prop( 'checked', true );
                    return;
                }
                entry.row.find( '[name^="pexalvo_settings["]' ).each( function () {
                    if ( ! this.disabled ) { this.disabled = true; disabledForSubmit.push( this ); }
                } );
            } );
        } );
        window.addEventListener( 'focus', refreshSettings );
        document.addEventListener( 'visibilitychange', refreshSettings );
        window.addEventListener( 'pageshow', function ( event ) {
            if ( ! event.persisted ) return;
            disabledForSubmit.forEach( function ( input ) { input.disabled = false; } );
            disabledForSubmit = [];
            submitting = false;
            refreshSettings();
        } );
    } );
}( jQuery, window, document ) );
