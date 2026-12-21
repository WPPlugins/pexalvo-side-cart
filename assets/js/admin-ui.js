( function () {
    'use strict';
    var root = document.querySelector( '.pexalvo-admin' );
    if ( ! root ) return;

    // Without JS the links stay visible, including on narrow screens.
    var menu = root.querySelector( '.pexalvo-admin__menu' );
    var bar = root.querySelector( '.pexalvo-admin__bar' );
    menu.hidden = false;
    menu.addEventListener( 'click', function () {
        menu.setAttribute( 'aria-expanded', String( menu.getAttribute( 'aria-expanded' ) !== 'true' ) );
    } );
    bar.addEventListener( 'keydown', function ( event ) {
        if ( event.key === 'Escape' && menu.offsetWidth && menu.getAttribute( 'aria-expanded' ) === 'true' ) {
            menu.setAttribute( 'aria-expanded', 'false' );
            menu.focus();
        }
    } );

    var preview = root.querySelector( '.pexalvo-preview' );
    if ( ! preview ) return;
    var controls = preview.querySelector( '.pexalvo-preview__switch' );
    controls.hidden = false;
    controls.addEventListener( 'click', function ( event ) {
        var button = event.target.closest( '[data-preview]' );
        if ( ! button ) return;
        controls.querySelectorAll( 'button' ).forEach( function ( item ) {
            item.setAttribute( 'aria-pressed', String( item === button ) );
        } );
        preview.querySelectorAll( '[data-sample]' ).forEach( function ( item ) {
            item.hidden = item.dataset.sample !== button.dataset.preview;
        } );
    } );

    var sample = preview.querySelector( '.pexalvo-preview__cart' );
    // Pick contrasting text for the sample only. Never change the store's saved colors.
    var swatch = preview.querySelector( '.pexalvo-preview__action' );
    var rgb = getComputedStyle( swatch ).backgroundColor.match( /^rgba?\((.+)\)$/ );
    if ( rgb ) {
        var rgba = rgb[1].split( ',' ).map( Number );
        var alpha = rgba.length > 3 ? rgba[3] : 1;
        var channels = rgba.slice( 0, 3 ).map( function ( channel ) {
            var c = channel * alpha / 255 + 1 - alpha;
            return c <= 0.04045 ? c / 12.92 : Math.pow( ( c + 0.055 ) / 1.055, 2.4 );
        } );
        if ( channels[0] * 0.2126 + channels[1] * 0.7152 + channels[2] * 0.0722 > 0.179 ) {
            sample.style.setProperty( '--pexalvo-sample-text', '#000' );
        }
    }

    var copy = root.querySelector( '[data-copy-shortcode]' );
    var code = root.querySelector( '.pexalvo-dashboard__code code' );
    var status = copy.parentElement.querySelector( '[role="status"]' );
    copy.hidden = false;
    copy.addEventListener( 'click', async function () {
        status.textContent = '';
        try {
            await navigator.clipboard.writeText( code.textContent );
            status.textContent = copy.dataset.success;
        } catch ( error ) {
            var range = document.createRange();
            range.selectNodeContents( code );
            window.getSelection().removeAllRanges();
            window.getSelection().addRange( range );
            status.textContent = copy.dataset.failure;
        }
    } );
} )();
