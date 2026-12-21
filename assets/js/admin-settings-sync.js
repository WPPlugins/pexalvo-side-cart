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

        var pending = $( '.pexalvo-admin__dirty' );
        var emptyPreview = form.find( '.pexalvo-preview__empty-icon' )[0];
        var emptyStyle = emptyPreview && { color: emptyPreview.style.color, backgroundColor: emptyPreview.style.backgroundColor };

        function previewColor( key, property, fallback ) {
            var control = form.find( '#pexalvo-setting-' + key );
            var reset = control.closest( 'fieldset' ).find( '.pexalvo-color-reset input' ).prop( 'checked' );
            var value = control.val().trim();
            if ( /^[a-f\d]{3,8}$/i.test( value ) ) value = '#' + value;
            // A blank Divi-linked field preserves its resolved color unless explicitly reset.
            if ( ! value && control.attr( 'placeholder' ) && ! reset ) value = emptyStyle[ property ];
            emptyPreview.style[ property ] = ! reset && value && CSS.supports( 'color', value ) ? value : fallback;
        }

        function updateForm() {
            if ( emptyPreview ) {
                var selected = form.find( '#pexalvo-setting-launcher_icon' ).val();
                emptyPreview.querySelectorAll( '[data-empty-icon]' ).forEach( function ( icon ) {
                    icon.hidden = icon.dataset.emptyIcon !== selected;
                } );
                previewColor( 'empty_icon_color', 'color', '#111111' );
                previewColor( 'empty_icon_bg', 'backgroundColor', '#f5f5f5' );
            }
            pending.prop( 'hidden', ! fields.some( dirty ) );
            // Only the dependent options collapse. Keep their saved values and local edits.
            [ 'gift_enabled', 'show_cross_sells' ].forEach( function ( key ) {
                var control = form.find( '#pexalvo-setting-' + key );
                if ( control.length ) {
                    control.closest( '[data-pexalvo-key]' ).nextAll( '[data-pexalvo-key]' )
                        .prop( 'hidden', ! control.prop( 'checked' ) );
                }
            } );
        }
        form.on( 'input change', updateForm );
        form[0].addEventListener( 'invalid', function ( event ) {
            var group = event.target.closest( 'details' );
            if ( group ) group.open = true;
            var row = event.target.closest( '[data-pexalvo-key]' );
            if ( row ) row.hidden = false;
        }, true );
        updateForm();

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
            updateForm();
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
            updateForm();
            refreshSettings();
        } );
    } );
}( jQuery, window, document ) );
