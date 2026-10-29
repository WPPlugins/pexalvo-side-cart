( function ( $, window, document ) {
	'use strict';

	var busy = false;
	var quantityChanges = Object.create( null );
	var previousFocus = null;
	var lastExternalAdd = 0;
	var externalCartTimer = null;
	var pendingExternalSync = false;
	var inertElements = [];
	var noticeTimer = null;
	var operationControls = [];
	var operationContainer = null;
	var cartLayoutObserver = null;
	var cartLayoutFrame = null;

	function root() { return $( '#pexalvo-root' ); }
	function drawer() { return root().find( '.pexalvo-drawer' ); }
	function overlay() { return root().find( '.pexalvo-overlay' ); }

	function cartScrollState() {
		var content = root().find( '.pexalvo-content' )[ 0 ];
		var items = content && content.querySelector( '.pexalvo-items' );
		return content ? { outer: content.scrollTop, items: items ? items.scrollTop : 0 } : null;
	}

	function updateCartLayout( scrollState ) {
		var content = root().find( '.pexalvo-content' )[ 0 ];
		var items, position, overflowing;
		if ( ! content || ! content.clientHeight ) return;
		scrollState = scrollState || cartScrollState();
		position = scrollState.outer + scrollState.items;
		items = content.querySelector( '.pexalvo-items' );
		// Always measure the normal fixed-region layout. Measuring an expanded
		// fallback would otherwise keep that mode active after the space returns.
		content.classList.remove( 'is-overflowing' );
		overflowing = content.scrollHeight > content.clientHeight + 1;
		content.classList.toggle( 'is-overflowing', overflowing );
		if ( overflowing ) {
			if ( items ) items.scrollTop = 0;
			content.scrollTop = position;
		} else {
			content.scrollTop = 0;
			if ( items ) items.scrollTop = position;
		}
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
		if ( ! content || typeof window.ResizeObserver !== 'function' ) return;
		if ( ! cartLayoutObserver ) cartLayoutObserver = new window.ResizeObserver( scheduleCartLayout );
		cartLayoutObserver.observe( content );
		if ( inner ) Array.prototype.forEach.call( inner.children, function ( child ) {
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
		updateCartLayout();
		window.setTimeout( function () {
			if ( root().hasClass( 'is-open' ) ) drawer().find( '[data-pexalvo-close]' ).first().trigger( 'focus' );
		}, 50 );
		externalCartUpdate();
	}

	function closeCart() {
		if ( ! root().hasClass( 'is-open' ) ) return;
		root().removeClass( 'is-open' );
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
			.attr( 'role', isError ? 'alert' : 'status' );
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
		return element.closest( '.pexalvo-item, .pexalvo-coupon-form, .pexalvo-coupons span, .pexalvo-cross' );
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

	function setBusy( value, control ) {
		busy = value;
		setOperationControls( control, value );
		root().toggleClass( 'is-loading', value ).attr( 'aria-busy', value ? 'true' : 'false' );
		root().toggleClass( 'is-quantity-loading', Boolean( value && $( control ).is( '[data-pexalvo-qty]' ) ) );
		root().find( '.pexalvo-loading-overlay' ).attr( 'aria-hidden', value ? 'false' : 'true' );
		if ( value ) {
			notice( PEXALVO.i18n.working, false, false, true );
			setState( 'loading' );
		} else if ( root().attr( 'data-pexalvo-state' ) === 'loading' ) {
			setState( 'idle' );
		}
		if ( ! value && pendingExternalSync ) {
			pendingExternalSync = false;
			window.setTimeout( externalCartUpdate, 0 );
		}
		if ( ! value ) window.setTimeout( flushQuantityChanges, 0 );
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
		var target = root().find( '.pexalvo-coupon-form [name="coupon"], .pexalvo-checkout, [data-pexalvo-close]' ).filter( ':visible:not(:disabled)' ).first();
		if ( target.length ) target.trigger( 'focus' );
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

	function replaceCartContent( html, context ) {
		var scrollState = cartScrollState();
		var input = root().find( '.pexalvo-coupon-form [name="coupon"]' )[ 0 ];
		var draft = input ? input.value : '';
		var focused = input && document.activeElement === input;
		var start = focused ? input.selectionStart : null;
		var end = focused ? input.selectionEnd : null;
		var direction = focused ? input.selectionDirection : null;
		// Clear only the code just applied successfully, not a newer draft.
		var clear = context && context.submittedCoupon === draft.trim();
		root().find( '.pexalvo-content' ).html( html );
		observeCartLayout();
		updateCartLayout( scrollState );
		var replacement = root().find( '.pexalvo-coupon-form [name="coupon"]' )[ 0 ];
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
			notice( response && response.data && response.data.message ? response.data.message : PEXALVO.i18n.error, true, Boolean( response && response.data && response.data.message ), false, context && context.noticeType );
			return false;
		}
		if ( response.data.nonce ) PEXALVO.nonce = response.data.nonce;
		if ( typeof response.data.html !== 'undefined' ) replaceCartContent( response.data.html, context );
		// A response replaces every row; retain edits still waiting to be sent.
		Object.keys( quantityChanges ).forEach( function ( cartKey ) {
			cartItem( cartKey ).find( '[data-pexalvo-qty]' ).val( quantityChanges[ cartKey ].quantity );
		} );
		if ( typeof response.data.count !== 'undefined' ) $( '.pexalvo-count' ).text( response.data.count );
		if ( typeof response.data.total !== 'undefined' ) $( '.pexalvo-launcher-total' ).html( response.data.total );
		broadcastBuilderCartState();
		notice( response.data.message || ( context && context.successMessage ) || '', false, true, false, context && context.noticeType );
		if ( refreshFragments ) refreshClassicFragments( response.data );
		return true;
	}

	function request( action, data, refreshFragments, context, continueBusy ) {
		if ( busy && ! continueBusy ) return $.Deferred().reject().promise();
		if ( ! continueBusy ) setBusy( true, context && context.control );
		data = data || {};
		data.action = action;
		data.nonce = PEXALVO.nonce;
		if ( refreshFragments && window.wc_cart_fragments_params ) data.include_fragments = '1';
		return $.post( PEXALVO.ajaxUrl, data )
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
					return $.post( PEXALVO.ajaxUrl, data );
				} );
			} )
			.done( function ( response ) {
				if ( ! applyCartResponse( response, Boolean( refreshFragments ), context ) ) {
					rollback( context );
				} else if ( context && typeof context.afterSuccess === 'function' ) {
					window.setTimeout( context.afterSuccess, 0 );
				}
			} )
			.fail( function ( xhr ) {
				var error = requestError( xhr );
				rollback( context );
				notice( error.message, true, error.allowHtml, false, context && context.noticeType );
			} )
			.always( function () { setBusy( false ); } );
	}

	function mutateCart( operation, args, fallbackAction, fallbackData, context ) {
		var adapter, mutation;
		if ( busy ) {
			rollback( context );
			return Promise.resolve( false );
		}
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

	function autoOpenEnabled() {
		return PEXALVO && ( PEXALVO.autoOpen === true || PEXALVO.autoOpen === 1 || PEXALVO.autoOpen === '1' || PEXALVO.autoOpen === 'yes' );
	}

	function externalAdd( event ) {
		// Store-backed additions already received their cart data. Share the
		// adapter's ownership window so a recommendation does not refresh twice.
		if ( event && event.type === 'wc-blocks_added_to_cart' && event.detail && event.detail.preserveCartData === true
			&& window.PEXALVOBlocksCartAdapter && typeof window.PEXALVOBlocksCartAdapter.notifyExternalChange === 'function'
			&& window.PEXALVOBlocksCartAdapter.notifyExternalChange( externalAdd ) ) return;
		var now = Date.now();
		// Coalesce notifications, but never discard a distinct cart change.
		externalCartUpdate();
		if ( now - lastExternalAdd < 500 ) return;
		lastExternalAdd = now;
		if ( autoOpenEnabled() ) openCart();
	}

	function externalCartUpdate() {
		window.clearTimeout( externalCartTimer );
		externalCartTimer = window.setTimeout( function () {
			if ( busy ) pendingExternalSync = true;
			else request( 'pexalvo_refresh', {}, false );
		}, 50 );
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
		focusable = drawer().find( 'a,button,input,select,textarea,[tabindex]:not([tabindex="-1"])' )
			.filter( ':visible:not(:disabled)' )
			.filter( function () { return $( this ).attr( 'aria-hidden' ) !== 'true' && ! $( this ).closest( '[inert]' ).length; } );
		if ( ! focusable.length ) return;
		first = focusable[ 0 ];
		last = focusable[ focusable.length - 1 ];
		if ( event.shiftKey && document.activeElement === first ) {
			event.preventDefault();
			last.focus();
		} else if ( ! event.shiftKey && document.activeElement === last ) {
			event.preventDefault();
			first.focus();
		}
	} );

	$( document.body ).on( 'added_to_cart', externalAdd );
	$( document.body ).on( 'removed_from_cart updated_wc_div updated_cart_totals', externalCartUpdate );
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

	$( document ).on( 'click', '[data-pexalvo-add]', function () {
		var productId = Number( $( this ).data( 'pexalvo-add' ) );
		mutateCart( 'addItem', [ productId, 1 ], 'pexalvo_add_recommendation', { product_id: productId }, { control: this } );
	} );

	$( document ).on( 'click', '[data-pexalvo-details]', function () {
		var button = $( this );
		var panel = $( '#' + button.attr( 'aria-controls' ) );
		var isOpen = button.attr( 'aria-expanded' ) === 'true';
		button.attr( 'aria-expanded', isOpen ? 'false' : 'true' );
		panel.prop( 'hidden', isOpen );
		updateCartLayout();
	} );

	function activateSlide( section, index ) {
		var slides = section.find( '[data-pexalvo-slide]' );
		var dots = section.find( '[data-pexalvo-dot]' );
		var total = slides.length;
		if ( ! total ) return;
		index = ( index + total ) % total;
		slides.each( function () { $( this ).prop( 'hidden', Number( $( this ).data( 'pexalvo-slide' ) ) !== index ); } );
		dots.attr( 'aria-pressed', 'false' ).filter( '[data-pexalvo-dot="' + index + '"]' ).attr( 'aria-pressed', 'true' );
		updateCartLayout();
	}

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
		activateSlide( $( this ).closest( '.pexalvo-cross-sells' ), next );
		dots.eq( next ).trigger( 'focus' );
	} );

	var swipe = { track: null, x: 0, y: 0 };
	document.addEventListener( 'touchstart', function ( event ) {
		var track = event.target.closest && event.target.closest( '.pexalvo-cross-track' );
		if ( ! track || ! event.touches.length ) return;
		swipe.track = track;
		swipe.x = event.touches[ 0 ].clientX;
		swipe.y = event.touches[ 0 ].clientY;
	}, { passive: true } );

	document.addEventListener( 'touchend', function ( event ) {
		var deltaX, deltaY, section, active;
		if ( ! swipe.track || ! event.changedTouches.length ) return;
		deltaX = event.changedTouches[ 0 ].clientX - swipe.x;
		deltaY = event.changedTouches[ 0 ].clientY - swipe.y;
		section = $( swipe.track ).closest( '.pexalvo-cross-sells' );
		swipe.track = null;
		if ( Math.abs( deltaX ) < 35 || Math.abs( deltaX ) <= Math.abs( deltaY ) ) return;
		event.preventDefault();
		active = Number( section.find( '[data-pexalvo-dot][aria-pressed="true"]' ).data( 'pexalvo-dot' ) ) || 0;
		activateSlide( section, active + ( deltaX < 0 ? 1 : -1 ) );
	}, { passive: false } );

	document.addEventListener( 'touchcancel', function () { swipe.track = null; }, { passive: true } );

	$( document ).on( 'click', '[data-pexalvo-inc],[data-pexalvo-dec]', function () {
		var item = $( this ).closest( '.pexalvo-item' );
		var input = item.find( '[data-pexalvo-qty]' );
		var value = parseFloat( input.val() ) || 0;
		var minimum = parseFloat( input.attr( 'min' ) ) || 0;
		var maximum = parseFloat( input.attr( 'max' ) ) || 9999;
		var step = parseFloat( input.attr( 'step' ) ) || 1;
		input.data( 'pexalvo-focus-selector', $( this ).is( '[data-pexalvo-inc]' ) ? '[data-pexalvo-inc]' : '[data-pexalvo-dec]' );
		input.data( 'pexalvo-quantity-delay', 75 );
		value += $( this ).is( '[data-pexalvo-inc]' ) ? step : -step;
		value = Math.max( minimum, Math.min( maximum, value ) );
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
		observeCartLayout();
		updateCartLayout();
		if ( root().length && ! isVisualBuilderCanvas() ) externalCartUpdate();
	} );
}( jQuery, window, document ) );
