( function ( window ) {
	'use strict';

	var methods = {
		removeItem: 'removeItemFromCart',
		addItem: 'addItemToCart',
		changeQuantity: 'changeCartItemQuantity',
		applyCoupon: 'applyCoupon',
		removeCoupon: 'removeCoupon'
	};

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
			mutate: function ( operation, args ) {
				var method = methods[ operation ];
				if ( ! method || typeof actions[ method ] !== 'function' ) return { supported: false };
				return { supported: true, result: actions[ method ].apply( actions, args ) };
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
				callback();
			}, cartStore );
		} catch ( error ) {
			return null;
		}
	}

	function cartSignature( cartData ) {
		var items = cartData && Array.isArray( cartData.items ) ? cartData.items : [];
		var coupons = cartData && Array.isArray( cartData.coupons ) ? cartData.coupons : [];
		return JSON.stringify( {
			items: items.map( function ( item ) { return [ item.key, item.quantity ]; } ),
			coupons: coupons.map( function ( coupon ) { return coupon.code; } ),
			// Totals include shipping, taxes, discounts and currency formatting.
			// Do not watch the whole store (loading flags would cause refresh loops).
			totals: cartData && cartData.totals || null
		} );
	}

	window.PEXALVOBlocksCartAdapter = Object.freeze( { create: create, watch: watch } );
}( window ) );
