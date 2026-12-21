( function ( scope, factory ) {
    'use strict';
    if ( typeof module === 'object' && module.exports ) module.exports = factory;
    else scope.PEXALVOCrossSells = factory;
}( typeof window !== 'undefined' ? window : this, function ( section, options ) {
    'use strict';
    options = options || {};
    var document = section.ownerDocument;
    var window = document.defaultView;
    var track = section.querySelector( '.pexalvo-cross-track' );
    var slides = Array.prototype.slice.call( section.querySelectorAll( '[data-pexalvo-slide]' ) );
    var dots = Array.prototype.slice.call( section.querySelectorAll( '[data-pexalvo-dot]' ) );
    var legacyPlayback = section.querySelector( '[data-pexalvo-playback]' );
    if ( legacyPlayback ) legacyPlayback.remove();
    var reduced = window.matchMedia ? window.matchMedia( '(prefers-reduced-motion: reduce)' ) : null;
    var animated = section.getAttribute( 'data-slide-animation' ) === 'yes';
    var automatic = section.getAttribute( 'data-auto-slide' ) === 'yes';
    var pointerFocus = false;
    var hovered = section.matches ? section.matches( ':hover' ) : false;
    var active = slides.findIndex( function ( slide ) { return ! slide.hidden; } );
    var timer = null;
    var motion = null;
    var destroyed = false;
    var listeners = [];
    if ( active < 0 ) active = 0;

    function listen( target, name, callback, capture ) {
        target.addEventListener( name, callback, capture );
        listeners.push( function () { target.removeEventListener( name, callback, capture ); } );
    }

    function clearTimer() {
        if ( timer !== null ) window.clearTimeout( timer );
        timer = null;
    }

    function mayRotate() {
        var focused = document.activeElement;
        return ! destroyed && automatic && slides.length > 1 && ! hovered
            && ! document.hidden && ! ( reduced && reduced.matches ) && section.isConnected
            && ! slides[ active ].querySelector( 'details[open]' )
            && ( ! section.contains( focused ) || pointerFocus )
            && ( ! options.isActive || options.isActive() );
    }

    function refreshLiveRegion() {
        if ( track ) track.setAttribute( 'aria-live', mayRotate() ? 'off' : 'polite' );
    }

    function schedule() {
        clearTimer();
        refreshLiveRegion();
        if ( mayRotate() && ! motion ) {
            timer = window.setTimeout( function () {
                timer = null;
                if ( mayRotate() ) activate( active + 1, false, 1 );
            }, 5000 );
        }
    }

    function showActive() {
        slides.forEach( function ( slide, index ) {
            slide.hidden = index !== active;
            if ( index === active ) slide.removeAttribute( 'inert' );
            else slide.setAttribute( 'inert', '' );
            slide.setAttribute( 'aria-hidden', index === active ? 'false' : 'true' );
        } );
        dots.forEach( function ( dot, index ) { dot.setAttribute( 'aria-pressed', index === active ? 'true' : 'false' ); } );
    }

    function layout() {
        if ( options.onLayout ) options.onLayout();
    }

    function settle() {
        if ( ! motion ) return;
        var previous = motion;
        motion = null;
        previous.animations.forEach( function ( animation ) {
            animation.finished.catch( function () {} );
            animation.cancel();
        } );
        track.classList.remove( 'is-sliding' );
        track.style.height = previous.height;
        showActive();
        layout();
    }

    function activate( index, manual, direction ) {
        if ( destroyed || ! slides.length ) return;
        clearTimer();
        settle();
        var previous = active;
        active = ( index % slides.length + slides.length ) % slides.length;
        if ( previous === active ) { schedule(); return; }
        var outgoing = slides[ previous ];
        var incoming = slides[ active ];
        var canAnimate = track && ( animated || automatic ) && ! ( reduced && reduced.matches ) && ! document.hidden;
        var width = canAnimate ? track.getBoundingClientRect().width : 0;
        var useMotion = width > 0
            && ( ! options.isActive || options.isActive() )
            && typeof incoming.animate === 'function' && typeof outgoing.animate === 'function';
        var oldHeight = useMotion ? outgoing.getBoundingClientRect().height : 0;
        showActive();
        if ( ! useMotion ) { layout(); schedule(); return; }

        incoming.hidden = false;
        outgoing.hidden = false;
        outgoing.inert = true;
        outgoing.setAttribute( 'aria-hidden', 'true' );
        var state = { height: track.style.height, animations: [] };
        motion = state;
        track.classList.add( 'is-sliding' );
        track.style.height = Math.max( oldHeight, incoming.getBoundingClientRect().height ) + 'px';
        direction = direction || ( index > previous ? 1 : -1 );
        var timing = { duration: 420, easing: 'cubic-bezier(.22,.61,.36,1)' };
        try {
            state.animations.push( outgoing.animate( [
                { transform: 'translateX(0)' }, { transform: 'translateX(' + ( -direction * width ) + 'px)' }
            ], timing ) );
            state.animations.push( incoming.animate( [
                { transform: 'translateX(' + ( direction * width ) + 'px)' }, { transform: 'translateX(0)' }
            ], timing ) );
            Promise.all( state.animations.map( function ( animation ) { return animation.finished; } ) ).then( function () {
                if ( motion !== state ) return;
                settle();
                schedule();
            }, function () {
                if ( motion !== state ) return;
                settle();
                schedule();
            } );
        } catch ( error ) {
            settle();
            schedule();
        }
        layout();
    }

    function sync() {
        if ( document.hidden || ( options.isActive && ! options.isActive() ) || ( reduced && reduced.matches ) ) settle();
        schedule();
    }

    // A shopper can leave the card with the pointer while still choosing a variation.
    listen( section, 'toggle', schedule, true );
    listen( section, 'mouseenter', function () { hovered = true; schedule(); } );
    listen( section, 'mouseleave', function () { hovered = false; schedule(); } );
    listen( document, 'pointerdown', function () { pointerFocus = true; schedule(); } );
    listen( document, 'keydown', function () { pointerFocus = false; schedule(); } );
    listen( document, 'focusin', schedule );
    listen( document, 'visibilitychange', sync );
    listen( window, 'resize', function () { settle(); schedule(); } );
    if ( reduced && reduced.addEventListener ) listen( reduced, 'change', sync );
    showActive();
    schedule();

    return {
        element: section,
        activate: activate,
        sync: sync,
        destroy: function () {
            destroyed = true;
            clearTimer();
            settle();
            listeners.forEach( function ( remove ) { remove(); } );
        }
    };
} ) );
