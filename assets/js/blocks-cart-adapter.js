( function ( window ) {
	'use strict';

	var methods = {
		removeItem: 'removeItemFromCart',
		addItem: 'addItemToCart',
		changeQuantity: 'changeCartItemQuantity',
		applyCoupon: 'applyCoupon',
		removeCoupon: 'removeCoupon',
		selectShipping: 'selectShippingRate'
	};
	var pendingOwnedMutations = 0;
	var deferredNotifications = [];
	var deferredSyncRequired = false;

	function notify( callback ) {
		if ( pendingOwnedMutations ) {
			if ( deferredNotifications.indexOf( callback ) === -1 ) deferredNotifications.push( callback );
		} else {
			callback();
		}
	}

	function finishOwnedMutation( coveredByRead ) {
		if ( ! coveredByRead ) deferredSyncRequired = true;
		pendingOwnedMutations -= 1;
		if ( pendingOwnedMutations ) return;
		var callbacks = deferredNotifications;
		var shouldNotify = deferredSyncRequired;
		deferredNotifications = [];
		deferredSyncRequired = false;
		// A successful Pexalvo mutation is followed immediately by its own read.
		// That read covers every update already received, including optimistic ones.
		// On failure there is no such read, so preserve the deferred external sync.
		if ( shouldNotify ) callbacks.forEach( function ( callback ) { callback(); } );
	}

	function create() {
		var wpData = window.wp && window.wp.data;
		var cartStore = window.wc && window.wc.wcBlocksData && window.wc.wcBlocksData.cartStore;
		var actions;

		if ( ! wpData || ! cartStore ) return null;
		try {
			actions = wpData.dispatch( cartStore );
		} catch ( error ) {
			return null;
		}

		return {
			mutate: function ( operation, args, options ) {
				var method = methods[ operation ];
				if ( ! method || typeof actions[ method ] !== 'function' ) return { supported: false };
				var ownsSync = options && options.refreshCart === true;
				var result;
				if ( ownsSync ) pendingOwnedMutations += 1;
				try {
					result = actions[ method ].apply( actions, args );
				} catch ( error ) {
					if ( ownsSync ) finishOwnedMutation( false );
					return { supported: true, result: Promise.reject( error ) };
				}
				if ( ownsSync ) result = Promise.resolve( result ).then( function ( cart ) {
					finishOwnedMutation( true );
					return cart;
				}, function ( error ) {
					finishOwnedMutation( false );
					throw error;
				} );
				return { supported: true, result: result };
			}
		};
	}

	function watch( callback ) {
		var wpData = window.wp && window.wp.data;
		var cartStore = window.wc && window.wc.wcBlocksData && window.wc.wcBlocksData.cartStore;
		var selector, previousSignature;

		if ( ! wpData || ! cartStore || typeof wpData.select !== 'function' || typeof wpData.subscribe !== 'function' ) return null;
		try {
			selector = wpData.select( cartStore );
			if ( ! selector || typeof selector.getCartData !== 'function' ) return null;
			previousSignature = cartSignature( selector.getCartData() );
			return wpData.subscribe( function () {
				var signature = cartSignature( selector.getCartData() );
				if ( signature === previousSignature ) return;
				previousSignature = signature;
				notify( callback );
			}, cartStore );
		} catch ( error ) {
			return null;
		}
	}

	function notifyExternalChange( callback ) {
		var wpData = window.wp && window.wp.data;
		var cartStore = window.wc && window.wc.wcBlocksData && window.wc.wcBlocksData.cartStore;
		if ( ! wpData || ! cartStore || typeof callback !== 'function' ) return false;
		notify( callback );
		return true;
	}

	function cartSignature( cartData ) {
		var items = cartData && Array.isArray( cartData.items ) ? cartData.items : [];
		var coupons = cartData && Array.isArray( cartData.coupons ) ? cartData.coupons : [];
		return JSON.stringify( {
			items: items.map( function ( item ) { return [ item.key, item.quantity ]; } ),
			coupons: coupons.map( function ( coupon ) { return coupon.code; } ),
			// Totals include shipping, taxes, discounts and currency formatting.
			// Do not watch the whole store (loading flags would cause refresh loops).
			totals: cartData && cartData.totals || null,
			// Equal-price methods and address changes can change choices without changing totals.
			shippingRates: cartData && cartData.shippingRates || []
		} );
	}

	window.PEXALVOBlocksCartAdapter = Object.freeze( { create: create, watch: watch, notifyExternalChange: notifyExternalChange } );
}( window ) );
