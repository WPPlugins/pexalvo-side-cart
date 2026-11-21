( function ( window, document ) {
 'use strict';
 var hash = null, confirmedAt = 0, html = null, dirty = true, watching = false;
 var storageKey = 'pexalvo_cart_changed';
 function cookieHash() {
  try {
   var cookies = String( document.cookie || '' ).split( ';' );
   for ( var i = 0; i < cookies.length; i++ ) {
    var cookie = cookies[ i ].trim();
    if ( cookie.indexOf( 'woocommerce_cart_hash=' ) === 0 ) return decodeURIComponent( cookie.slice( 22 ) );
   }
   return '';
  } catch ( error ) { return null; }
 }
 window.PEXALVOCartSync = {
  isFresh: function () {
   return ! dirty && hash !== null && cookieHash() === hash && Date.now() - confirmedAt < 60000;
  },
  invalidate: function () { dirty = true; },
  shouldRender: function ( nextHtml, context ) {
   return nextHtml !== html || Boolean( context && context.submittedCoupon );
  },
  confirm: function ( data ) {
   if ( typeof data.html !== 'string' ) return;
   html = data.html;
   hash = typeof data.cart_hash === 'string' ? data.cart_hash : null;
   confirmedAt = Date.now(); dirty = false;
  },
  publish: function () {
   try { window.localStorage.setItem( storageKey, Date.now() + ':' + String( hash ) ); }
   catch ( error ) { /* Cookie and focus checks still work without storage. */ }
  },
  watch: function ( changed, check ) {
   if ( watching ) return;
   watching = true;
   window.addEventListener( 'storage', function ( event ) {
    var params = window.wc_cart_fragments_params;
    if ( event.key === null || event.key === storageKey || ( params && event.key === params.cart_hash_key ) ) changed();
   } );
   window.addEventListener( 'focus', check );
   document.addEventListener( 'visibilitychange', function () { if ( ! document.hidden ) check(); } );
   window.addEventListener( 'pageshow', function ( event ) { if ( event.persisted ) changed(); } );
   if ( window.jQuery ) window.jQuery( document.body ).on( 'wc_fragments_loaded wc_fragments_refreshed', check );
  }
 };
}( window, document ) );
