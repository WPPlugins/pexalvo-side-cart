( function ( window, document ) {
 'use strict';
 var hash = null, observedCookie = null, confirmedAt = 0, html = null, initialMarkup = false;
 var drawerRevision = '', renderedAt = 0, drawerConfirmed = false, dirty = true, watching = false;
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
 function isStateFresh() {
  return ! dirty && hash !== null && cookieHash() === observedCookie && Date.now() - confirmedAt < 60000;
 }
 function markupIsRecent() {
  var age = Date.now() - renderedAt;
  return age >= 0 && age < 300000;
 }
 window.PEXALVOCartSync = {
  isStateFresh: isStateFresh,
  isFresh: function () { return drawerConfirmed && markupIsRecent() && isStateFresh(); },
  hasConfirmedDrawer: function () { return drawerConfirmed; },
  knownRevision: function () { return markupIsRecent() ? drawerRevision : ''; },
  invalidate: function () { dirty = true; },
  rememberMarkup: function ( content, revision, timestamp ) {
   if ( content && html === null ) {
    html = content.innerHTML;
    initialMarkup = true;
    drawerRevision = revision || '';
    renderedAt = Number( timestamp ) * 1000;
   }
  },
  shouldRender: function ( nextHtml, context ) {
   if ( context && context.submittedCoupon ) return true;
   if ( nextHtml === html ) return false;
   if ( ! initialMarkup ) return true;
   var template = document.createElement( 'template' );
   template.innerHTML = nextHtml;
   return template.innerHTML !== html;
  },
  confirm: function ( data ) {
   if ( typeof data.html === 'string' ) {
    html = data.html;
    initialMarkup = false;
    drawerRevision = data.drawer_revision || '';
    renderedAt = Date.now();
    drawerConfirmed = true;
   } else {
    drawerConfirmed = Boolean( drawerRevision && data.drawer_revision === drawerRevision && ( drawerConfirmed || markupIsRecent() ) );
   }
   hash = typeof data.cart_hash === 'string' ? data.cart_hash : null;
   observedCookie = cookieHash();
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
