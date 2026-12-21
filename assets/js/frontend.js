( function ( $, window, document ) {
	'use strict';

	var busy = false;
	var backgroundRead = false;
	var pendingCartMutations = [];
	var quantityChanges = Object.create( null );
	var previousFocus = null;
	var externalAddVersion = 0;
	var pendingAutoOpen = false;
	var externalCartTimer = null;
	var pendingExternalSync = false;
	var inertElements = [];
	var noticeTimer = null;
	var operationControls = [];
	var operationContainer = null;
	var cartLayoutObserver = null;
	var cartLayoutFrame = null;
	var crossSellCarousel = null;
	var crossSellScript = null;

	function root() { return $( '#pexalvo-root' ); }
	function drawer() { return root().find( '.pexalvo-drawer' ); }
	function overlay() { return root().find( '.pexalvo-overlay' ); }

	function destroyCrossSells() {
		if ( ! crossSellCarousel ) return;
		crossSellCarousel.destroy();
		crossSellCarousel = null;
	}

	function setupCrossSells() {
		destroyCrossSells();
		var section = root().find( '.pexalvo-cross-sells' )[ 0 ];
		if ( ! section ) return;
		if ( typeof window.PEXALVOCrossSells !== 'function' ) {
			// A cached page may have been generated before the merchant enabled cross-sells.
			if ( ! crossSellScript && PEXALVO.crossSellsUrl ) {
				crossSellScript = document.createElement( 'script' );
				crossSellScript.src = PEXALVO.crossSellsUrl;
				crossSellScript.onload = setupCrossSells;
				crossSellScript.onerror = function () {
					crossSellScript.remove();
					crossSellScript = null;
				};
				document.head.appendChild( crossSellScript );
			}
			return;
		}
		crossSellCarousel = window.PEXALVOCrossSells( section, {
			isActive: function () { return root().hasClass( 'is-open' ) && ! busy; },
			onLayout: scheduleCartLayout
		} );
	}

	function cartScrollState() {
		var content = root().find( '.pexalvo-content' )[ 0 ];
		if ( ! content ) return null;
		var outer = content.querySelector( '.pexalvo-flow' ) || content;
		var items = content.querySelector( '.pexalvo-items' );
		return { outer: outer.scrollTop, items: items ? items.scrollTop : 0 };
	}

	function updateCartLayout( scrollState ) {
		var content = root().find( '.pexalvo-content' )[ 0 ];
		var items, outer, position, overflowing;
		if ( ! content || ! content.clientHeight ) return;
		scrollState = scrollState || cartScrollState();
		position = scrollState.outer + scrollState.items;
		outer = content.querySelector( '.pexalvo-flow' ) || content;
		items = content.querySelector( '.pexalvo-items' );
		// Always measure the normal fixed-region layout. Measuring an expanded
		// fallback would otherwise keep that mode active after the space returns.
		content.classList.remove( 'is-overflowing' );
		overflowing = outer.scrollHeight > outer.clientHeight + 1;
		content.classList.toggle( 'is-overflowing', overflowing );
		var scroller = overflowing || ! items ? outer : items;
		if ( scroller.scrollTop !== position ) scroller.scrollTop = position;
	}

	function scheduleCartLayout() {
		if ( cartLayoutFrame !== null ) return;
		if ( typeof window.requestAnimationFrame !== 'function' ) {
			updateCartLayout();
			return;
		}
		cartLayoutFrame = window.requestAnimationFrame( function () {
			cartLayoutFrame = null;
			updateCartLayout();
		} );
	}

	function observeCartLayout() {
		var content = root().find( '.pexalvo-content' )[ 0 ];
		var inner = content && content.querySelector( '.pexalvo-inner' );
		if ( cartLayoutObserver ) cartLayoutObserver.disconnect();
		if ( inner ) {
			root().find( '.pexalvo-article-count' ).text( inner.getAttribute( 'data-pexalvo-articles' ) || '' );
		}
		if ( ! content || typeof window.ResizeObserver !== 'function' ) return;
		if ( ! cartLayoutObserver ) cartLayoutObserver = new window.ResizeObserver( scheduleCartLayout );
		cartLayoutObserver.observe( content );
		if ( ! inner ) return;
		// Recheck when an editor, recommendation or shipping form changes height.
		// Exclude the list itself, whose height is the result of this calculation.
		inner.querySelectorAll( ':scope > *, .pexalvo-flow > :not(.pexalvo-items)' ).forEach( function ( child ) {
			cartLayoutObserver.observe( child );
		} );
	}

	window.addEventListener( 'resize', scheduleCartLayout );

	function isVisualBuilderCanvas() {
		try {
			return /(?:^|[?&])et_fb=1(?:&|$)/.test( window.location.search.replace( /^\?/, '' ) )
				|| /(?:^|[?&])et_fb=1(?:&|$)/.test( window.top.location.search.replace( /^\?/, '' ) );
		} catch ( error ) {
			return false;
		}
	}

	function notifyVisualBuilder() {
		var message = { type: 'pexalvo:open-module-settings' };
		var appFrames = document.querySelectorAll( 'iframe' );
		var sent = false;

		Array.prototype.forEach.call( appFrames, function ( frame ) {
			try {
				if ( frame.contentWindow && /(?:^|[?&])app_window=1(?:&|$)/.test( frame.contentWindow.location.search.replace( /^\?/, '' ) ) ) {
					frame.contentWindow.postMessage( message, window.location.origin );
					sent = true;
				}
			} catch ( error ) { /* Same-origin Divi frames only. */ }
		} );

		if ( ! sent && window !== window.top ) {
			window.top.postMessage( message, window.location.origin );
		}
	}

	function builderCartState() {
		var count = document.querySelector( '#pexalvo-root .pexalvo-count' );
		var total = document.querySelector( '#pexalvo-root .pexalvo-launcher-total' );

		return {
			type: 'pexalvo:sync-cart',
			count: count ? count.textContent : '',
			total: total ? total.innerHTML : ''
		};
	}

	function broadcastBuilderCartState() {
		var message;
		if ( ! isVisualBuilderCanvas() ) return;
		message = builderCartState();

		Array.prototype.forEach.call( document.querySelectorAll( 'iframe' ), function ( frame ) {
			try {
				if ( frame.contentWindow && /(?:^|[?&])app_window=1(?:&|$)/.test( frame.contentWindow.location.search.replace( /^\?/, '' ) ) ) {
					frame.contentWindow.postMessage( message, window.location.origin );
				}
			} catch ( error ) { /* Same-origin Divi frames only. */ }
		} );
	}

	window.addEventListener( 'message', function ( event ) {
		if ( event.origin !== window.location.origin || ! event.data || event.data.type !== 'pexalvo:request-cart-state' ) return;
		if ( ! isVisualBuilderCanvas() ) return;
		broadcastBuilderCartState();
	} );

	function requestBuilderModuleSettings( event ) {
		var floating = event.target && event.target.closest ? event.target.closest( '.pexalvo-floating' ) : null;
		if ( ! floating || ! isVisualBuilderCanvas() ) return;

		event.preventDefault();
		event.stopPropagation();
		if ( event.stopImmediatePropagation ) event.stopImmediatePropagation();
		notifyVisualBuilder();
	}

	document.addEventListener( 'click', requestBuilderModuleSettings, true );

	function closeContainingMobileMenu( trigger ) {
		var menu = $( trigger ).closest( '.et_mobile_menu, #mobile_menu, #mobile_menu_slide' );
		var navigation, toggle, isOpen;
		if ( ! menu.length ) return;

		navigation = menu.closest( '.et_mobile_nav_menu, #et_mobile_nav_menu, .et_pb_menu, .et_pb_fullwidth_menu' );
		toggle = navigation.find( '.mobile_menu_bar' ).first();
		isOpen = menu.is( ':visible' )
			|| toggle.attr( 'aria-expanded' ) === 'true'
			|| toggle.parent().hasClass( 'opened' );

		if ( toggle.length && isOpen ) {
			toggle.trigger( 'click' );
		}
	}

	function setBackgroundInert( enabled ) {
		var current, parent;
		if ( ! window.HTMLElement || !( 'inert' in window.HTMLElement.prototype ) ) return;

		if ( ! enabled ) {
			inertElements.forEach( function ( entry ) { entry.element.inert = entry.wasInert; } );
			inertElements = [];
			return;
		}

		if ( inertElements.length || ! root()[ 0 ] ) return;
		current = root()[ 0 ];
		while ( current && current !== document.body ) {
			parent = current.parentElement;
			if ( ! parent ) break;
			Array.prototype.forEach.call( parent.children, function ( sibling ) {
				if ( sibling === current || /^(SCRIPT|STYLE|LINK)$/.test( sibling.tagName ) ) return;
				inertElements.push( { element: sibling, wasInert: sibling.inert } );
				sibling.inert = true;
			} );
			current = parent;
		}
	}

	function openCart( event ) {
		if ( ! root().length ) return;
		if ( event && event.currentTarget ) closeContainingMobileMenu( event.currentTarget );
		if ( ! root().hasClass( 'is-open' ) ) previousFocus = event && event.currentTarget ? event.currentTarget : document.activeElement;
		root().addClass( 'is-open' );
		overlay().prop( 'hidden', false );
		drawer().prop( 'inert', false ).attr( 'aria-hidden', 'false' );
		$( 'body' ).addClass( 'pexalvo-no-scroll' );
		setBackgroundInert( true );
		updateBusyIndicator();
		updateCartLayout();
		if ( crossSellCarousel ) crossSellCarousel.sync();
		window.setTimeout( function () {
			if ( root().hasClass( 'is-open' ) ) drawer().find( '[data-pexalvo-close]' ).first().trigger( 'focus' );
		}, 50 );
		if ( ! window.PEXALVOCartSync || ( ! busy && ! window.PEXALVOCartSync.isFresh() ) ) externalCartUpdate();
	}

	function closeCart() {
		if ( ! root().hasClass( 'is-open' ) ) return;
		root().removeClass( 'is-open' );
		updateBusyIndicator();
		if ( crossSellCarousel ) crossSellCarousel.sync();
		drawer().prop( 'inert', true ).attr( 'aria-hidden', 'true' );
		overlay().prop( 'hidden', true );
		$( 'body' ).removeClass( 'pexalvo-no-scroll' );
		setBackgroundInert( false );
		if ( previousFocus && previousFocus.focus ) previousFocus.focus();
	}

	function setState( state ) {
		root().attr( 'data-pexalvo-state', state );
	}

	function notice( message, isError, allowHtml, persistent, noticeType ) {
		var element = root().find( '.pexalvo-notice' );
		window.clearTimeout( noticeTimer );
		element
			.toggleClass( 'is-error', Boolean( isError ) )
			.toggleClass( 'is-coupon', noticeType === 'coupon' )
			.attr( 'role', isError ? 'alert' : 'status' )
			.attr( 'aria-live', isError ? 'assertive' : 'polite' );
		if ( allowHtml ) element.html( message || '' );
		else element.text( message || '' );
		setState( isError ? 'error' : ( message ? 'success' : 'idle' ) );
		updateCartLayout();
		if ( message && ! persistent ) {
			noticeTimer = window.setTimeout( function () {
				element.empty().removeClass( 'is-error is-coupon' );
				setState( 'idle' );
				updateCartLayout();
			}, 4000 );
		}
	}

	function operationScope( control ) {
		var element = $( control );
		var operation = element.closest( '[data-pexalvo-operation]' );
		return operation.length ? operation : element.closest( '.pexalvo-item, .pexalvo-coupon-form, .pexalvo-coupons span, .pexalvo-cross, .pexalvo-shipping-methods' );
	}

	function setOperationControls( control, disabled ) {
		var scope, controls;
		var quantityOperation = $( control ).is( '[data-pexalvo-qty]' );
		if ( ! disabled ) {
			operationControls.forEach( function ( entry ) { entry.element.prop( 'disabled', entry.wasDisabled ); } );
			operationControls = [];
			if ( operationContainer ) operationContainer.removeClass( 'is-updating' );
			operationContainer = null;
			return;
		}

		scope = operationScope( control );
		if ( ! scope.length ) return;
		operationContainer = scope.addClass( 'is-updating' );
		controls = scope.find( 'button,input,select,textarea' ).addBack( 'button,input,select,textarea' );
		controls.each( function () {
			var element = $( this );
			// Keep quantity clicks available while their latest value waits in the
			// per-row queue. Pre-disabled buttons retain their original state.
			if ( quantityOperation && element.is( '[data-pexalvo-inc],[data-pexalvo-dec]' ) ) return;
			operationControls.push( { element: element, wasDisabled: element.prop( 'disabled' ) } );
			element.prop( 'disabled', true );
		} );
	}

	function updateBusyIndicator() {
		var sync = window.PEXALVOCartSync;
		var waiting = Boolean( root().hasClass( 'is-open' ) && sync && ! sync.hasConfirmedDrawer() );
		var blocking = busy && ( ! backgroundRead || waiting );
		root().toggleClass( 'is-awaiting-content', waiting ).toggleClass( 'is-loading', blocking ).attr( 'aria-busy', blocking ? 'true' : 'false' );
		root().find( '.pexalvo-loading-overlay' ).attr( 'aria-hidden', blocking ? 'false' : 'true' );
	}

	function setBusy( value, control, background ) {
		busy = value;
		backgroundRead = value && Boolean( background );
		setOperationControls( control, value );
		updateBusyIndicator();
		root().toggleClass( 'is-quantity-loading', Boolean( value && $( control ).is( '[data-pexalvo-qty]' ) ) );
		if ( value && ! backgroundRead ) {
			notice( PEXALVO.i18n.working, false, false, true );
			setState( 'loading' );
		} else if ( root().attr( 'data-pexalvo-state' ) === 'loading' ) {
			setState( 'idle' );
		}
		if ( ! value && pendingExternalSync ) {
			pendingExternalSync = false;
			window.setTimeout( externalCartUpdate, 0 );
		}
		if ( ! value ) window.setTimeout( flushCartMutations, 0 );
		if ( crossSellCarousel ) crossSellCarousel.sync();
	}

	function cartItem( cartKey ) {
		return root().find( '.pexalvo-item' ).filter( function () {
			return String( $( this ).data( 'cart-key' ) ) === String( cartKey );
		} ).first();
	}

	function focusCartControl( cartKey, selector ) {
		return function () {
			if ( ! root().hasClass( 'is-open' ) ) return;
			var target = cartItem( cartKey ).find( selector ).filter( ':visible:not(:disabled)' ).first();
			if ( target.length ) target.trigger( 'focus' );
		};
	}

	function focusAfterRemoval( itemIndex ) {
		return function () {
			if ( ! root().hasClass( 'is-open' ) ) return;
			var items = root().find( '.pexalvo-item' );
			var target;
			if ( items.length ) {
				target = items.eq( Math.min( itemIndex, items.length - 1 ) ).find( '[data-pexalvo-qty],[data-pexalvo-remove],.pexalvo-name[href]' ).filter( ':visible:not(:disabled)' ).first();
			} else {
				target = drawer().find( '[data-pexalvo-close]' ).first();
			}
			if ( target && target.length ) target.trigger( 'focus' );
		};
	}

	function focusCouponControl() {
		if ( ! root().hasClass( 'is-open' ) ) return;
		var target = root().find( '.pexalvo-coupon-form [name="coupon"]' ).filter( ':visible:not(:disabled)' ).first();
		if ( ! target.length ) target = root().find( '.pexalvo-checkout, [data-pexalvo-close]' ).filter( ':visible:not(:disabled)' ).first();
		if ( target.length ) target.trigger( 'focus' );
	}

	function cartControlLocator( control ) {
		var element = $( control )[ 0 ];
		var attributes = [ 'data-pexalvo-remove', 'data-pexalvo-add', 'data-pexalvo-remove-coupon', 'data-pexalvo-dot' ];
		return function () {
			if ( ! element ) return $();
			if ( element.isConnected ) return $( element );
			if ( element.id ) return $( document.getElementById( element.id ) );
			var attribute = attributes.find( function ( name ) { return element.hasAttribute( name ); } );
			if ( ! attribute ) return $();
			return root().find( '[' + attribute + ']' ).filter( function () {
				return this.getAttribute( attribute ) === element.getAttribute( attribute );
			} ).first();
		};
	}

	function focusAfterRecommendation( control ) {
		var findControl = cartControlLocator( control );
		return function () {
			if ( ! root().hasClass( 'is-open' ) || drawer()[ 0 ].contains( document.activeElement ) ) return;
			var target = findControl().filter( ':visible:not(:disabled)' );
			if ( ! target.length ) {
				target = root().find( '[data-pexalvo-add]' ).filter( ':visible:not(:disabled)' ).first();
			}
			if ( target.length ) target.trigger( 'focus' );
			else focusAfterRemoval( 0 )();
		};
	}

	function requestError( xhr ) {
		var serverMessage = xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message;
		if ( serverMessage ) return { message: serverMessage, allowHtml: true };
		if ( ! xhr || xhr.status === 0 ) return { message: PEXALVO.i18n.networkError, allowHtml: false };
		if ( xhr.status === 403 ) return { message: PEXALVO.i18n.sessionExpired, allowHtml: false };
		if ( xhr.status === 409 ) return { message: PEXALVO.i18n.cartUnavailable, allowHtml: false };
		return { message: PEXALVO.i18n.error, allowHtml: false };
	}

	function rollback( context ) {
		if ( context && typeof context.rollback === 'function' ) context.rollback();
	}

	function applyClassicFragments( data ) {
		var params = window.wc_cart_fragments_params;
		var fragments = data && data.fragments;
		var keys;
		if ( ! params || ! fragments || typeof fragments !== 'object' || Array.isArray( fragments ) || typeof data.cart_hash !== 'string' ) return false;
		keys = Object.keys( fragments );
		if ( ! keys.length ) return false;
		try {
			// Validate every selector and value before replacing any existing DOM.
			keys.forEach( function ( key ) {
				if ( ! key || typeof fragments[ key ] !== 'string' ) throw new Error( 'Invalid cart fragment' );
				$( key );
			} );
			// A preceding parent fragment can replace a later fragment's target.
			keys.forEach( function ( key ) { $( key ).replaceWith( fragments[ key ] ); } );
		} catch ( error ) {
			return false;
		}
		// Match WooCommerce cart-fragments.js cache keys, hash propagation between
		// tabs and expiration timestamp. Blocked storage must not undo a valid DOM.
		try {
			if ( params.fragment_name && params.cart_hash_key ) {
				window.sessionStorage.setItem( params.fragment_name, JSON.stringify( fragments ) );
				window.localStorage.setItem( params.cart_hash_key, data.cart_hash );
				window.sessionStorage.setItem( params.cart_hash_key, data.cart_hash );
				if ( data.cart_hash ) window.sessionStorage.setItem( 'wc_cart_created', ( new Date() ).getTime() );
			}
		} catch ( error ) { /* Browsers may deny Web Storage; cart rendering still succeeds. */ }
		try {
			$( document.body ).trigger( 'wc_fragments_refreshed' );
		} catch ( error ) {
			return false;
		}
		return true;
	}

	function refreshClassicFragments( data ) {
		if ( window.wc_cart_fragments_params && ! applyClassicFragments( data ) ) $( document.body ).trigger( 'wc_fragment_refresh' );
	}

	function refreshClassicPages() {
		if ( isVisualBuilderCanvas() ) return;
		var checkout = $( 'form.checkout' ).length;
		if ( ! checkout && ! $( '.woocommerce-cart-form' ).length ) return;
		// Checkout serializes its shipping fields. Mirror confirmed choices before
		// asking WooCommerce to render its own cart/order review from the session.
		root().find( '.pexalvo-shipping-methods' ).each( function () {
			var group = $( this );
			var packageId = Number( group.attr( 'data-pexalvo-package' ) );
			var chosen = group.attr( 'data-chosen-rate' );
			if ( chosen ) $( 'input[name="shipping_method[' + packageId + ']"], select[name="shipping_method[' + packageId + ']"]' ).each( function () {
				if ( this.type === 'radio' ) this.checked = this.value === chosen;
				else $( this ).val( chosen );
			} );
		} );
		$( document.body ).trigger( checkout ? 'update_checkout' : 'wc_update_cart' );
	}

	function replaceCartContent( html, context ) {
		var scrollState = cartScrollState();
		var content = root().find( '.pexalvo-content' );
		var active = document.activeElement;
		var input = root().find( '.pexalvo-coupon-form [name="coupon"]' )[ 0 ];
		var draft = input ? input.value : '';
		var focused = input && active === input;
		var findFocus = ! focused && content[ 0 ] && content[ 0 ].contains( active ) ? cartControlLocator( active ) : null;
		var start = focused ? input.selectionStart : null;
		var end = focused ? input.selectionEnd : null;
		var direction = focused ? input.selectionDirection : null;
		// Clear only the code just applied successfully, not a newer draft.
		var clear = context && context.submittedCoupon === draft.trim();
		if ( crossSellCarousel ) destroyCrossSells();
		content.html( html );
		var replacement = root().find( '.pexalvo-coupon-form [name="coupon"]' )[ 0 ];
		setupCrossSells();
		observeCartLayout();
		updateCartLayout( scrollState );
		if ( findFocus && root().hasClass( 'is-open' ) ) {
			var target = findFocus().filter( ':visible:not(:disabled)' );
			if ( ! target.length ) target = drawer().find( 'button[data-pexalvo-close]' );
			target.trigger( 'focus' );
		}
		if ( ! input || ! replacement ) return;
		replacement.value = clear ? '' : draft;
		if ( focused && root().hasClass( 'is-open' ) ) {
			replacement.focus( { preventScroll: true } );
			if ( ! clear && start !== null && typeof replacement.setSelectionRange === 'function' ) {
				replacement.setSelectionRange( start, end, direction );
			}
		}
	}

	function applyCartResponse( response, refreshFragments, context ) {
		if ( ! response || ! response.success || ! response.data ) {
			if ( window.PEXALVOCartSync ) window.PEXALVOCartSync.invalidate();
			notice( response && response.data && response.data.message ? response.data.message : PEXALVO.i18n.error, true, Boolean( response && response.data && response.data.message ), false, context && context.noticeType );
			return false;
		}
		if ( response.data.nonce ) PEXALVO.nonce = response.data.nonce;
		if ( typeof response.data.html !== 'undefined' && ( ! window.PEXALVOCartSync || window.PEXALVOCartSync.shouldRender( response.data.html, context ) ) ) replaceCartContent( response.data.html, context );
		if ( window.PEXALVOCartSync ) window.PEXALVOCartSync.confirm( response.data );
		updateBusyIndicator();
		// A response replaces every row; retain edits still waiting to be sent.
		Object.keys( quantityChanges ).forEach( function ( cartKey ) {
			cartItem( cartKey ).find( '[data-pexalvo-qty]' ).val( quantityChanges[ cartKey ].quantity );
		} );
		if ( typeof response.data.count !== 'undefined' ) $( '.pexalvo-count' ).text( response.data.count );
		if ( typeof response.data.total !== 'undefined' ) $( '.pexalvo-launcher-total' ).html( response.data.total );
		broadcastBuilderCartState();
		if ( response.data.message || ! ( context && context.background ) ) {
			notice( response.data.message || ( context && context.successMessage ) || '', false, true, false, context && context.noticeType );
		}
		if ( refreshFragments ) {
			if ( window.PEXALVOCartSync ) window.PEXALVOCartSync.publish();
			refreshClassicFragments( response.data );
			refreshClassicPages();
		}
		return true;
	}

	function request( action, data, refreshFragments, context, continueBusy ) {
		if ( busy && ! continueBusy ) return $.Deferred().reject().promise();
		var addVersion = externalAddVersion;
		if ( window.PEXALVOCartSync && action !== 'pexalvo_refresh' ) window.PEXALVOCartSync.invalidate();
		if ( ! continueBusy ) setBusy( true, context && context.control, context && context.background );
		var url = PEXALVO.cartAjaxUrls && typeof PEXALVO.cartAjaxUrls[ action ] === 'string' && PEXALVO.cartAjaxUrls[ action ]
			? PEXALVO.cartAjaxUrls[ action ] : PEXALVO.ajaxUrl;
		data = data || {};
		data.action = action;
		data.nonce = PEXALVO.nonce;
		if ( refreshFragments && window.wc_cart_fragments_params ) data.include_fragments = '1';
		return $.post( url, data )
			.then( null, function ( xhr ) {
				// Cached pages can contain expired nonces. Recover only a read,
				// never replay a cart mutation whose result may be uncertain.
				if ( action !== 'pexalvo_refresh' || ! xhr || xhr.status !== 403 || ! PEXALVO.fragmentsUrl ) {
					return $.Deferred().reject( xhr ).promise();
				}
				return $.post( PEXALVO.fragmentsUrl ).then( function ( response ) {
					var fragment = response && response.fragments && response.fragments['span.pexalvo-cart-nonce'];
					var nonce = fragment && $( $.parseHTML( fragment, document, false ) ).filter( 'span.pexalvo-cart-nonce' ).attr( 'data-nonce' );
					if ( ! nonce ) return $.Deferred().reject( xhr ).promise();
					PEXALVO.nonce = data.nonce = nonce;
					return $.post( url, data );
				} );
			} )
			.done( function ( response ) {
				if ( ! applyCartResponse( response, Boolean( refreshFragments ), context ) ) {
					rollback( context );
				} else {
					syncAutoOpen( response.data, addVersion );
					if ( context && typeof context.afterSuccess === 'function' ) window.setTimeout( context.afterSuccess, 0 );
				}
			} )
			.fail( function ( xhr ) {
				if ( window.PEXALVOCartSync ) window.PEXALVOCartSync.invalidate();
				var error = requestError( xhr );
				rollback( context );
				notice( error.message, true, error.allowHtml, false, context && context.noticeType );
			} )
			.always( function () { setBusy( false ); } );
	}

	function mutateCart( operation, args, fallbackAction, fallbackData, context ) {
		var adapter, mutation;
		if ( busy ) {
			return queueCartMutation( operation, args, fallbackAction, fallbackData, context );
		}
		if ( window.PEXALVOCartSync ) window.PEXALVOCartSync.invalidate();
		adapter = window.PEXALVOBlocksCartAdapter ? window.PEXALVOBlocksCartAdapter.create() : null;
		mutation = adapter ? adapter.mutate( operation, args, { refreshCart: true } ) : null;
		if ( ! mutation || ! mutation.supported ) return request( fallbackAction, fallbackData, true, context );
		setBusy( true, context && context.control );
		return Promise.resolve( mutation.result ).then(
			function () {
				return request( 'pexalvo_refresh', {}, true, context, true );
			},
			function ( error ) {
				setBusy( false );
				rollback( context );
				notice( error && error.message ? error.message : PEXALVO.i18n.error, true, false, false, context && context.noticeType );
				return false;
			}
		);
	}

	function queueCartMutation( operation, args, fallbackAction, fallbackData, context ) {
		var key = JSON.stringify( [ operation, operation === 'selectShipping' ? args[ 1 ] : args ] );
		var pending = pendingCartMutations.find( function ( action ) { return action.key === key; } );
		var findControl = cartControlLocator( context && context.control );
		var execute = function () {
			if ( context ) context.control = findControl();
			return mutateCart( operation, args, fallbackAction, fallbackData, context );
		};
		if ( pending ) {
			pending.execute = execute;
			return pending.promise;
		}
		pending = { key: key, execute: execute };
		pending.promise = new Promise( function ( resolve ) { pending.resolve = resolve; } );
		pendingCartMutations.push( pending );
		return pending.promise;
	}

	function flushCartMutations() {
		if ( busy ) return;
		var pending = pendingCartMutations.shift();
		if ( ! pending ) {
			flushQuantityChanges();
			return;
		}
		// The action has never been sent. Mutations with an uncertain result are not replayed.
		Promise.resolve().then( pending.execute ).then( pending.resolve, function () { pending.resolve( false ); } );
	}

	function autoOpenEnabled() {
		return PEXALVO && ( PEXALVO.autoOpen === true || PEXALVO.autoOpen === 1 || PEXALVO.autoOpen === '1' || PEXALVO.autoOpen === 'yes' );
	}

	function syncAutoOpen( data, addVersion ) {
		// The live response also refreshes settings embedded in cached pages.
		if ( typeof data.auto_open === 'boolean' ) PEXALVO.autoOpen = data.auto_open;
		var added = pendingAutoOpen && addVersion === externalAddVersion;
		if ( ! added && data.open_after_add !== true ) return;
		if ( added ) pendingAutoOpen = false;
		if ( autoOpenEnabled() && ! isVisualBuilderCanvas() ) openCart();
	}

	function externalAdd( event ) {
		// Store-backed additions already received their cart data. Share the
		// adapter's ownership window so a recommendation does not refresh twice.
		if ( event && event.type === 'wc-blocks_added_to_cart' && event.detail && event.detail.preserveCartData === true
			&& window.PEXALVOBlocksCartAdapter && typeof window.PEXALVOBlocksCartAdapter.notifyExternalChange === 'function'
			&& window.PEXALVOBlocksCartAdapter.notifyExternalChange( externalAdd ) ) return;
		// Open only after a read started after this add has confirmed its cart
		// and the current setting. Duplicate WooCommerce events share that read.
		externalAddVersion++;
		pendingAutoOpen = true;
		externalCartUpdate();
	}

	function externalCartUpdate() {
		if ( window.PEXALVOCartSync ) window.PEXALVOCartSync.invalidate();
		window.clearTimeout( externalCartTimer );
		if ( busy ) {
			pendingExternalSync = true;
			return;
		}
		externalCartTimer = window.setTimeout( function () {
			if ( busy ) pendingExternalSync = true;
			else refreshCart( root().hasClass( 'is-open' ) || pendingAutoOpen );
		}, 50 );
	}

	function refreshCart( includeDrawer ) {
		var sync = window.PEXALVOCartSync;
		var revision = includeDrawer && sync ? sync.knownRevision() : '';
		var data = ! includeDrawer || revision ? { state_only: '1' } : {};
		if ( revision ) data.drawer_revision = revision;
		var read = request( 'pexalvo_refresh', data, false, { background: ! includeDrawer || Boolean( sync && sync.hasConfirmedDrawer() ) } );
		if ( ! includeDrawer ) read.always( function () {
			if ( root().hasClass( 'is-open' ) && ( ! sync || ! sync.hasConfirmedDrawer() ) ) externalCartUpdate();
		} );
		return read;
	}

	function watchBlocksCart() {
		if ( ! window.PEXALVOBlocksCartAdapter || typeof window.PEXALVOBlocksCartAdapter.watch !== 'function' ) return false;
		return Boolean( window.PEXALVOBlocksCartAdapter.watch( externalCartUpdate ) );
	}

	function ajaxData( settings ) {
		var data = settings && settings.data;
		if ( ! data ) return '';
		if ( typeof data === 'string' ) return data;
		try { return $.param( data ); } catch ( error ) { return ''; }
	}

	function ajaxResponse( xhr ) {
		if ( ! xhr ) return null;
		if ( xhr.responseJSON ) return xhr.responseJSON;
		if ( ! xhr.responseText ) return null;
		try { return JSON.parse( xhr.responseText ); } catch ( error ) { return null; }
	}

	function isSuccessfulAddRequest( xhr, settings ) {
		var requestText = String( settings && settings.url || '' ) + '&' + ajaxData( settings );
		var response;
		if ( requestText.toLowerCase().indexOf( 'add_to_cart' ) === -1 ) return false;
		if ( xhr && xhr.status && ( xhr.status < 200 || xhr.status >= 300 ) ) return false;
		response = ajaxResponse( xhr );
		if ( ! response || response.error === true || response.success === false ) return false;
		return response.success === true || Boolean( response.fragments ) || Boolean( response.cart_hash );
	}

	$( document ).on( 'click', '[data-pexalvo-open]', openCart );
	$( document ).on( 'click', '[data-pexalvo-close]', closeCart );
	$( document ).on( 'keydown', function ( event ) {
		var focusable, first, last;
		if ( event.key === 'Escape' ) closeCart();
		if ( event.key !== 'Tab' || ! root().hasClass( 'is-open' ) ) return;
		focusable = drawer().find( 'a[href],button,input,select,textarea,summary,[tabindex]' )
			.filter( ':visible:not(:disabled)' )
			.filter( function () { return this.tabIndex >= 0 && ! $( this ).closest( '[aria-hidden="true"]' ).length && ! $( this ).closest( '[inert]' ).length; } );
		if ( ! focusable.length ) return;
		first = focusable[ 0 ];
		last = focusable[ focusable.length - 1 ];
		if ( ! drawer()[ 0 ].contains( document.activeElement ) ) {
			event.preventDefault();
			( event.shiftKey ? last : first ).focus();
		} else if ( event.shiftKey && document.activeElement === first ) {
			event.preventDefault();
			last.focus();
		} else if ( ! event.shiftKey && document.activeElement === last ) {
			event.preventDefault();
			first.focus();
		}
	} );

	$( document.body ).on( 'added_to_cart', externalAdd );
	$( document.body ).on( 'removed_from_cart updated_wc_div updated_cart_totals updated_checkout updated_shipping_method', externalCartUpdate );
	document.body.addEventListener( 'wc-blocks_added_to_cart', externalAdd );
	document.body.addEventListener( 'wc-blocks_store_sync_required', externalCartUpdate );
	if ( ! watchBlocksCart() ) window.addEventListener( 'load', watchBlocksCart, { once: true } );
	$( document ).ajaxComplete( function ( event, xhr, settings ) {
		if ( isSuccessfulAddRequest( xhr, settings ) ) externalAdd();
	} );

	$( document ).on( 'click', '[data-pexalvo-remove]', function () {
		var control = $( this );
		var cartKey = control.data( 'pexalvo-remove' );
		var itemIndex = root().find( '.pexalvo-item' ).index( control.closest( '.pexalvo-item' ) );
		mutateCart( 'removeItem', [ cartKey ], 'pexalvo_remove_item', { cart_key: cartKey }, { control: this, afterSuccess: focusAfterRemoval( itemIndex ) } );
	} );

	// Registered extensions share the queue, focus restoration and fragment updates.
	$( document ).on( 'pexalvo:mutate', '#pexalvo-root', function ( event, action, data, control ) {
		if ( ! PEXALVO.cartAjaxUrls || ! Object.prototype.hasOwnProperty.call( PEXALVO.cartAjaxUrls, action ) ) return;
		mutateCart( 'extension', [ action, data ], action, data, {
			control: control,
			successMessage: PEXALVO.i18n.cartUpdated,
			afterSuccess: function () {
				focusAfterRecommendation( control )();
				if ( window.PEXALVOBlocksCartAdapter ) window.PEXALVOBlocksCartAdapter.invalidate();
			}
		} );
	} );

	$( document ).on( 'click', '[data-pexalvo-add]', function () {
		var productId = Number( $( this ).data( 'pexalvo-add' ) );
		mutateCart( 'addItem', [ productId, 1 ], 'pexalvo_add_recommendation', { product_id: productId }, { control: this, afterSuccess: focusAfterRecommendation( this ) } );
	} );

	$( document ).on( 'click', '[data-pexalvo-details]', function () {
		var button = $( this );
		var panel = $( '#' + button.attr( 'aria-controls' ) );
		var isOpen = button.attr( 'aria-expanded' ) === 'true';
		button.attr( 'aria-expanded', isOpen ? 'false' : 'true' );
		panel.prop( 'hidden', isOpen );
		updateCartLayout();
	} );

	function activateSlide( section, index, direction ) {
		if ( crossSellCarousel && crossSellCarousel.element === section[ 0 ] ) {
			crossSellCarousel.activate( index, true, direction );
			return;
		}
		var slides = section.find( '[data-pexalvo-slide]' );
		var dots = section.find( '[data-pexalvo-dot]' );
		var total = slides.length;
		if ( ! total ) return;
		index = ( index + total ) % total;
		slides.each( function () { $( this ).prop( 'hidden', Number( $( this ).data( 'pexalvo-slide' ) ) !== index ); } );
		dots.attr( 'aria-pressed', 'false' ).filter( '[data-pexalvo-dot="' + index + '"]' ).attr( 'aria-pressed', 'true' );
		updateCartLayout();
	}

	$( document ).on( 'click keydown', '[data-pexalvo-step]', function ( event ) {
		var section = $( this ).closest( '.pexalvo-cross-sells' );
		var direction = Number( this.getAttribute( 'data-pexalvo-step' ) );
		if ( event.type === 'keydown' ) {
			if ( event.key !== 'ArrowLeft' && event.key !== 'ArrowRight' ) return;
			event.preventDefault();
			direction = event.key === 'ArrowLeft' ? -1 : 1;
		}
		var active = Number( section.find( '[data-pexalvo-dot][aria-pressed="true"]' ).attr( 'data-pexalvo-dot' ) ) || 0;
		activateSlide( section, active + direction, direction );
	} );

	$( document ).on( 'click', '[data-pexalvo-dot]', function () {
		activateSlide( $( this ).closest( '.pexalvo-cross-sells' ), Number( $( this ).data( 'pexalvo-dot' ) ) );
	} );

	$( document ).on( 'keydown', '[data-pexalvo-dot]', function ( event ) {
		var dots, index, next;
		if ( event.key !== 'ArrowLeft' && event.key !== 'ArrowRight' ) return;
		event.preventDefault();
		dots = $( this ).closest( '.pexalvo-cross-dots' ).find( '[data-pexalvo-dot]' );
		index = dots.index( this );
		next = ( index + ( event.key === 'ArrowRight' ? 1 : -1 ) + dots.length ) % dots.length;
		activateSlide( $( this ).closest( '.pexalvo-cross-sells' ), next, event.key === 'ArrowRight' ? 1 : -1 );
		dots.eq( next ).trigger( 'focus' );
	} );

	var swipe = { track: null, x: 0, y: 0 };

	// Cancel only a horizontal drag. Otherwise a browser fling can consume the
	// next tap on the new slide. Vertical scrolling and zoom remain native.
	function moveSwipe( event ) {
		if ( ! event.cancelable || event.touches.length !== 1 ) return;
		var dx = Math.abs( event.touches[ 0 ].clientX - swipe.x );
		var dy = Math.abs( event.touches[ 0 ].clientY - swipe.y );
		if ( dx > 8 && dx > dy ) event.preventDefault();
	}

	function clearSwipe() {
		if ( swipe.track ) swipe.track.removeEventListener( 'touchmove', moveSwipe );
		swipe.track = null;
	}

	document.addEventListener( 'touchstart', function ( event ) {
		var track = event.target.closest && event.target.closest( '.pexalvo-cross-track' );
		// Keep native selects, text editing and pinch gestures out of slide navigation.
		clearSwipe();
		if ( ! track || event.touches.length !== 1 || event.target.closest( 'select,input,textarea' ) ) return;
		swipe.track = track;
		track.addEventListener( 'touchmove', moveSwipe, { passive: false } );
		swipe.x = event.touches[ 0 ].clientX;
		swipe.y = event.touches[ 0 ].clientY;
	}, { passive: true } );

	document.addEventListener( 'touchend', function ( event ) {
		var deltaX, deltaY, section, active;
		var track = swipe.track;
		clearSwipe();
		if ( ! track || ! event.changedTouches.length || ! track.isConnected ) return;
		deltaX = event.changedTouches[ 0 ].clientX - swipe.x;
		deltaY = event.changedTouches[ 0 ].clientY - swipe.y;
		section = $( track ).closest( '.pexalvo-cross-sells' );
		if ( Math.abs( deltaX ) < 35 || Math.abs( deltaX ) <= Math.abs( deltaY ) ) return;
		event.preventDefault();
		active = Number( section.find( '[data-pexalvo-dot][aria-pressed="true"]' ).data( 'pexalvo-dot' ) ) || 0;
		activateSlide( section, active + ( deltaX < 0 ? 1 : -1 ), deltaX < 0 ? 1 : -1 );
	}, { passive: false } );

	document.addEventListener( 'touchcancel', clearSwipe, { passive: true } );

	$( document ).on( 'change', '[data-pexalvo-shipping]', function () {
		var input = $( this );
		var group = input.closest( '.pexalvo-shipping-methods' );
		var packageId = Number( group.attr( 'data-pexalvo-package' ) );
		var rateId = String( input.val() );
		function currentGroup() {
			return root().find( '.pexalvo-shipping-methods' ).filter( function () {
				return Number( $( this ).attr( 'data-pexalvo-package' ) ) === packageId;
			} );
		}
		function restoreChoice() {
			var current = currentGroup();
			var chosen = current.attr( 'data-chosen-rate' );
			current.find( '[data-pexalvo-shipping]' ).val( chosen );
		}
		mutateCart( 'selectShipping', [ rateId, packageId ], 'pexalvo_select_shipping', { package_id: packageId, rate_id: rateId }, {
			control: this,
			rollback: restoreChoice,
			afterSuccess: function () {
				restoreChoice();
				if ( root().hasClass( 'is-open' ) ) currentGroup().find( '[data-pexalvo-shipping]' ).trigger( 'focus' );
			}
		} );
	} );

	$( document ).on( 'click', '[data-pexalvo-inc],[data-pexalvo-dec]', function () {
		var item = $( this ).closest( '.pexalvo-item' );
		var input = item.find( '[data-pexalvo-qty]' );
		var value = parseFloat( input.val() ) || 0;
		var minimum = parseFloat( input.attr( 'min' ) ) || 0;
		var maximum = parseFloat( input.attr( 'max' ) );
		var step = parseFloat( input.attr( 'step' ) ) || 1;
		if ( ! Number.isFinite( maximum ) ) maximum = 9999;
		if ( maximum < minimum || maximum === 0 ) return;
		input.data( 'pexalvo-focus-selector', $( this ).is( '[data-pexalvo-inc]' ) ? '[data-pexalvo-inc]' : '[data-pexalvo-dec]' );
		input.data( 'pexalvo-quantity-delay', 75 );
		value += $( this ).is( '[data-pexalvo-inc]' ) ? step : -step;
		// Match the server's precision for fractional quantities (e.g. 0.2 + 0.1).
		value = Math.max( minimum, Math.min( maximum, Number( value.toFixed( 10 ) ) ) );
		input.val( value ).trigger( 'change' );
	} );

	function flushQuantityChanges() {
		if ( busy ) return;
		var keys = Object.keys( quantityChanges );
		for ( var index = 0; index < keys.length; index++ ) {
			var cartKey = keys[ index ];
			var change = quantityChanges[ cartKey ];
			if ( ! change.ready ) continue;
			delete quantityChanges[ cartKey ];
			// Resolve the current row, not the detached input from an earlier render.
			var input = cartItem( cartKey ).find( '[data-pexalvo-qty]' );
			if ( ! input.length ) continue;
			var confirmedQuantity = input.attr( 'value' );
			mutateCart( 'changeQuantity', [ cartKey, change.quantity ], 'pexalvo_update_qty', { cart_key: cartKey, qty: change.quantity }, {
				control: input,
				successMessage: PEXALVO.i18n.cartUpdated,
				afterSuccess: focusCartControl( cartKey, change.focusSelector ),
				rollback: function () {
					var pending = quantityChanges[ cartKey ];
					cartItem( cartKey ).find( '[data-pexalvo-qty]' ).val( pending ? pending.quantity : confirmedQuantity );
				}
			} );
			return;
		}
	}

	$( document ).on( 'change', '[data-pexalvo-qty]', function () {
		var input = $( this );
		var item = input.closest( '.pexalvo-item' );
		var quantity = parseFloat( input.val() );
		var cartKey = item.data( 'cart-key' );
		var focusSelector = input.data( 'pexalvo-focus-selector' ) || '[data-pexalvo-qty]';
		var delay = input.data( 'pexalvo-quantity-delay' ) === 75 ? 75 : 250;
		if ( quantityChanges[ cartKey ] ) window.clearTimeout( quantityChanges[ cartKey ].timer );
		input.removeData( 'pexalvo-focus-selector' );
		input.removeData( 'pexalvo-quantity-delay' );
		var change = { quantity: quantity, focusSelector: focusSelector, ready: false };
		quantityChanges[ cartKey ] = change;
		change.timer = window.setTimeout( function () {
			change.ready = true;
			flushQuantityChanges();
		}, delay );
	} );

	$( document ).on( 'submit', '.pexalvo-coupon-form', function ( event ) {
		var code;
		event.preventDefault();
		code = $( this ).find( '[name="coupon"]' ).val().trim();
		if ( code ) mutateCart( 'applyCoupon', [ code ], 'pexalvo_apply_coupon', { coupon: code }, { control: this, afterSuccess: focusCouponControl, noticeType: 'coupon', submittedCoupon: code } );
	} );

	$( document ).on( 'click', '[data-pexalvo-remove-coupon]', function () {
		var code = $( this ).data( 'pexalvo-remove-coupon' );
		mutateCart( 'removeCoupon', [ code ], 'pexalvo_remove_coupon', { coupon: code }, { control: this, afterSuccess: focusCouponControl, noticeType: 'coupon' } );
	} );

	$( broadcastBuilderCartState );
	$( function () {
		var sync = window.PEXALVOCartSync;
		if ( sync ) sync.rememberMarkup( root().find( '.pexalvo-content' )[ 0 ], root().attr( 'data-pexalvo-drawer-revision' ), root().attr( 'data-pexalvo-rendered-at' ) );
		setupCrossSells();
		observeCartLayout();
		updateCartLayout();
		if ( root().length && ! isVisualBuilderCanvas() ) {
			if ( sync ) sync.watch( externalCartUpdate, function () {
				var fresh = root().hasClass( 'is-open' ) ? sync.isFresh() : sync.isStateFresh();
				if ( ! busy && ! fresh ) externalCartUpdate();
			} );
			if ( ! root().hasClass( 'is-open' ) ) refreshCart( false );
		}
	} );
}( jQuery, window, document ) );
