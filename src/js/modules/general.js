/**
 * Popup Notices for WooCommerce - General.
 *
 * Finds the notices on the page, also the ones that come later, and shows them in a popup or as a corner message.
 *
 * @version 2.0.0
 * @since   1.0.0
 * @author  WPFactory
 */

const general = {
	messages: [],
	open: false,
	filters: {},
	actions: {},

	// Notices that got a popup or corner message. All others stay visible on the page.
	shown: [],

	// What was last read from each block notice. Blocks can change the text of a notice that is already on the page.
	blockTexts: null,
	blockTimer: null,

	init: function () {
		window.ttt_pnwc_ready = true;
		if ( ! general.isDeviceAllowed() ) {
			return;
		}
		try {
			general.start();
		} catch ( error ) {
			general.fail( error );
		}
	},

	start: function () {
		general.blockTexts = new WeakMap();
		general.open_popup_by_query_string();

		general.initializePopup();
		general.watch( ttt_pnwc_info.ajax_opt === 'yes' );

		general.checkExistingElements( '.woocommerce-NoticeGroup div.woocommerce-error' );
		general.checkExistingElements( '.woocommerce-error li' );
		general.checkExistingElements( '.woocommerce-message' );
		general.checkExistingElements( '.woocommerce-info' );
		general.eachExtraSelector( general.checkExistingElements );
		general.readBlockNotices( false );
		general.keepUnshownNotices();

		document.addEventListener( 'click', general.handle_click_inside_close, true );
		document.addEventListener( 'keydown', function ( event ) {
			if ( event.key === 'Tab' && general.open ) {
				document.getElementById( 'ttt-pnwc-notice' ).classList.add( 'is-keyboard' );
			}
		} );

		jQuery( 'body' ).trigger( {
			type: 'ttt_pnwc',
			obj: general
		} );
	},

	/**
	 * Something went wrong: show all normal notices again.
	 */
	fail: function ( error ) {
		document.documentElement.classList.remove( 'ttt-pnwc-js' );
		if ( window.console && error ) {
			console.error( error );
		}
	},

	isDeviceAllowed: function () {
		var devices = ttt_pnwc_info.devices || [];
		if ( ! devices.length ) {
			return true;
		}
		var isMobile = new RegExp( ttt_pnwc_info.mobile_regex, 'i' ).test( navigator.userAgent );
		return devices.indexOf( isMobile ? 'mobile' : 'desktop' ) !== -1;
	},

	/**
	 * Hooks used by extensions, i.e. the Pro version.
	 */
	addFilter: function ( name, callback ) {
		if ( ! general.filters[ name ] ) {
			general.filters[ name ] = [];
		}
		general.filters[ name ].push( callback );
	},
	applyFilters: function ( name, value ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		( general.filters[ name ] || [] ).forEach( function ( callback ) {
			args[ 0 ] = callback.apply( null, args );
		} );
		return args[ 0 ];
	},
	addAction: function ( name, callback ) {
		if ( ! general.actions[ name ] ) {
			general.actions[ name ] = [];
		}
		general.actions[ name ].push( callback );
	},
	doAction: function ( name ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		( general.actions[ name ] || [] ).forEach( function ( callback ) {
			callback.apply( null, args );
		} );
	},

	/**
	 * Runs a callback for each CSS selector of other plugins that the merchant added.
	 */
	eachExtraSelector: function ( callback ) {
		[ 'error', 'success', 'info' ].forEach( function ( type ) {
			var selector = ( ( ttt_pnwc_info.selectors || {} )[ type ] || {} ).extra;
			if ( ! selector ) {
				return;
			}
			try {
				document.querySelector( selector );
			} catch ( error ) {
				return; // Not a valid selector.
			}
			callback( selector, type );
		} );
	},

	/**
	 * Watches the page for new notices.
	 */
	watch: function ( showNotices ) {
		if ( ! ( 'MutationObserver' in window ) ) {
			return;
		}
		new MutationObserver( function ( mutations ) {
			var hasNewElements = false;
			try {
				mutations.forEach( function ( mutation ) {
					if ( mutation.addedNodes.length && ! general.isOwnElement( mutation.target ) ) {
						hasNewElements = true;
						if ( showNotices ) {
							general.readAddedNodes( mutation.addedNodes );
						}
					}
				} );
				if ( hasNewElements ) {
					general.readBlockNoticesSoon( showNotices );
				}
			} catch ( error ) {
				general.fail( error );
			}
		} ).observe( document.body, { childList: true, subtree: true } );
	},
	readAddedNodes: function ( nodes ) {
		general.onNodesInserted( nodes, '.woocommerce-error', 'li', general.readNotice );
		general.onNodesInserted( nodes, '.woocommerce-message', '', general.readNotice );
		general.onNodesInserted( nodes, '.woocommerce-info', '', general.readNotice );
		general.onNodesInserted( nodes, '.woocommerce-NoticeGroup', 'div.woocommerce-error', general.readNotice );
		// WooCommerce shows a wrong coupon code next to the coupon field.
		general.onNodesInserted( nodes, '.coupon-error-notice', '', general.readNotice );
		general.eachExtraSelector( function ( selector, type ) {
			general.onNodesInserted( nodes, selector, '', general.readNotice, type );
		} );
	},
	onNodesInserted: function ( nodes, selector, childSelector, callback, type ) {
		var finalSelector = childSelector === '' ? selector : selector + ' ' + childSelector;
		var elements = jQuery( nodes ).filter( selector );
		if ( childSelector !== '' ) {
			elements = elements.find( childSelector );
		}
		if ( ! elements.length ) {
			elements = jQuery( nodes ).find( finalSelector );
		}
		elements.each( function ( index ) {
			callback( jQuery( this ), index + 1, elements.length, finalSelector, true, type );
		} );
	},

	/**
	 * Is it part of the popup or the corner messages?
	 */
	isOwnElement: function ( element ) {
		return !! ( element && element.closest && element.closest( '#ttt-pnwc-notice, .ttt-pnwc-corner' ) );
	},

	/**
	 * Notices of blocks: block themes, Cart block, Checkout block, Mini-Cart.
	 *
	 * Blocks add an empty notice first and fill it right after, so they are read a moment later.
	 */
	readBlockNoticesSoon: function ( showNotices ) {
		if ( general.blockTimer ) {
			return;
		}
		general.blockTimer = setTimeout( function () {
			general.blockTimer = null;
			try {
				if ( showNotices ) {
					general.readBlockNotices( true );
				}
				general.keepUnshownNotices();
			} catch ( error ) {
				general.fail( error );
			}
		}, 60 );
	},
	readBlockNotices: function ( dynamic ) {
		[ 'error', 'success', 'info' ].forEach( function ( type ) {
			var selector = ( ( ttt_pnwc_info.selectors || {} )[ type ] || {} ).block;
			if ( ! selector ) {
				return;
			}
			var items = [];
			document.querySelectorAll( selector ).forEach( function ( notice ) {
				var content = notice.querySelector( '.wc-block-components-notice-banner__content' );
				if ( ! content || ! content.textContent.trim() || general.isOwnElement( notice ) ) {
					return;
				}
				var previous = general.blockTexts.get( notice );
				if ( previous === content.innerHTML ) {
					return;
				}
				general.blockTexts.set( notice, content.innerHTML );
				var list = content.querySelectorAll( 'ul > li' );
				( list.length ? Array.prototype.slice.call( list ) : [ content ] ).forEach( function ( item ) {
					items.push( item );
				} );
			} );
			items.forEach( function ( item, index ) {
				general.readNotice( jQuery( item ), index + 1, items.length, selector, dynamic, type );
			} );
		} );
	},

	getParameterByName: function ( name, url ) {
		if ( !url ) url = window.location.href;
		name = name.replace( /[\[\]]/g, '\\$&' );
		var regex = new RegExp( '[?&]' + name + '(=([^&#]*)|&|#|$)' ),
			results = regex.exec( url );
		if ( !results ) return null;
		if ( !results[ 2 ] ) return '';
		return decodeURIComponent( results[ 2 ].replace( /\+/g, ' ' ) );
	},
	handle_click_inside_close: function ( e ) {
		if (
			ttt_pnwc_info.click_inside_close == 'yes' &&
			e.target.matches( 'a,button' )
		) {
			var modal = e.target.closest( ".ttt-pnwc-modal" );
			if ( modal ) {
				general.closePopup();
			}
		}
	},
	open_popup_by_query_string: function ( query_parameter ) {
		query_parameter = query_parameter || 'ttt_pnwc';
		var query_string_value = general.getParameterByName( query_parameter );
		if ( query_string_value !== null && query_string_value !== '' ) {
			var texts = ttt_pnwc_info.texts;
			general.clearPopupMessages();
			[
				{ message: texts.sample_success, type: 'success' },
				{ message: texts.sample_error, type: 'error' },
				{ message: texts.sample_info, type: 'info' },
				{ message: texts.sample_link, type: 'info' }
			].forEach( function ( message ) {
				if ( general.getDisplay( message.type ) === 'corner' ) {
					general.showCornerMessage( message );
				} else {
					general.messages.push( message );
				}
			} );
			general.addMessagesToPopup();
			general.openPopup();
		}
	},
	checkExistingElements: function ( selector, type ) {
		var element = jQuery( selector );
		if ( element.length ) {
			element.each( function ( index ) {
				general.readNotice( jQuery( this ), index + 1, element.length, selector, false, type );
			} );
		}
	},
	readNotice: function ( element, index, total, selector, dynamic, type ) {
		var noticeType = type || 'success';

		if ( ! type ) {
			if ( selector.indexOf( 'error' ) > -1 ) {
				noticeType = 'error';
			} else if ( selector.indexOf( 'info' ) > -1 ) {
				noticeType = 'info';
			}
		}

		if ( ttt_pnwc_info.types[ noticeType ] === 'yes' ) {
			if ( index <= total ) {
				general.storeMessage( element, noticeType, dynamic );
			}
			if ( index == total ) {
				general.clearPopupMessages();
				general.addMessagesToPopup();
				general.openPopup( element );
			}
		}
	},
	clearPopupMessages: function () {
		jQuery( '#ttt-pnwc-notice' ).find( '.ttt-pnwc-content' ).empty();
	},
	clearMessages: function () {
		general.messages = [];
	},
	removeDuplicatedMessages: function () {
		var obj = {};
		for ( var i = 0, len = general.messages.length; i < len; i++ )
			obj[ general.messages[ i ][ 'message' ] ] = general.messages[ i ];

		general.messages = new Array();
		for ( var key in obj )
			general.messages.push( obj[ key ] );
	},
	isIgnored: function ( message ) {
		var ignored = ttt_pnwc_info.ignored_msg;
		if ( ! ignored.field ) {
			return false;
		}
		return ignored.field.some( function ( text ) {
			if ( ignored.search_method === 'full_comparison' ) {
				return text.trim() === message.trim();
			}
			if ( text.trim() === '' ) {
				return false; // An empty line is part of every message.
			}
			if ( ignored.search_method === 'regex' ) {
				try {
					return new RegExp( text, ignored.regex_flags ).test( message );
				} catch ( error ) {
					return false; // Not a valid regular expression.
				}
			}
			return ignored.search_method === 'partial_comparison' && message.indexOf( text ) !== -1;
		} );
	},
	isMessageValid: function ( message, dynamic ) {
		if ( message.trim().length == 0 || general.isIgnored( message ) ) {
			return false;
		}

		// Hook for extensions, i.e. Pro version cookie check.
		return general.applyFilters( 'isMessageValid', true, message, dynamic );
	},
	storeMessage: function ( notice, type, dynamic ) {
		var html = notice.html();
		if ( general.applyFilters( 'isMessageCovered', false, notice, type ) ) {
			general.markAsShown( notice[ 0 ] ); // The Pro version shows it in another way.
			return;
		}
		if ( general.isMessageValid( html, dynamic ) ) {
			var message = { message: html.trim(), type: type, dynamic: dynamic };
			if ( general.getDisplay( type ) === 'corner' ) {
				general.showCornerMessage( message );
			} else {
				general.messages.push( message );
				general.removeDuplicatedMessages();
			}
			general.markAsShown( notice[ 0 ] );
			general.doAction( 'afterStoreMessage', html, type, dynamic );
		} else {
			general.keepNotice( notice[ 0 ] );
		}
	},

	/**
	 * Hidden notices: the notice on the page is only hidden when the customer sees its popup or corner message.
	 */
	getHiddenNotice: function ( element ) {
		if ( ! ttt_pnwc_info.hidden_selector || ! element ) {
			return null;
		}
		try {
			return element.closest( ttt_pnwc_info.hidden_selector );
		} catch ( error ) {
			return null;
		}
	},
	markAsShown: function ( element ) {
		var notice = general.getHiddenNotice( element );
		if ( notice && general.shown.indexOf( notice ) === -1 ) {
			general.shown.push( notice );
		}
	},
	keepNotice: function ( element ) {
		var notice = general.getHiddenNotice( element );
		if ( notice ) {
			notice.classList.add( 'ttt-pnwc-keep' );
		}
	},
	keepUnshownNotices: function () {
		if ( ! ttt_pnwc_info.hidden_selector ) {
			return;
		}
		var notices;
		try {
			notices = document.querySelectorAll( ttt_pnwc_info.hidden_selector );
		} catch ( error ) {
			return general.fail();
		}
		general.shown = general.shown.filter( function ( notice ) {
			return document.contains( notice );
		} );
		notices.forEach( function ( notice ) {
			if ( general.shown.indexOf( notice ) === -1 && notice.textContent.trim() ) {
				notice.classList.add( 'ttt-pnwc-keep' );
			}
		} );
	},

	getAdditionalIconClass: function ( noticeType ) {
		var iconClass = "";
		switch ( noticeType ) {
			case "success":
				iconClass = ttt_pnwc_info.success_icon_class;
				break;
			case "error":
				iconClass = ttt_pnwc_info.error_icon_class;
				break;
			case "info":
				iconClass = ttt_pnwc_info.info_icon_class;
				break;
		}
		if ( iconClass == "" ) {
			iconClass += " " + ttt_pnwc_info.icon_default_class;
		}
		return iconClass;
	},
	addMessagesToPopup: function ( notice ) {
		jQuery.each( general.messages, function ( index, value ) {
			var additional_icon_class = general.getAdditionalIconClass( value.type );
			var dynamicClass = value.dynamic ? 'ttt-dynamic' : 'ttt-static';
			jQuery( '#ttt-pnwc-notice .ttt-pnwc-content' ).append( "<div class='ttt-pnwc-notice " + value.type + ' ' + dynamicClass + " '><i class='ttt-pnwc-notice-icon " + additional_icon_class + "' aria-hidden='true'></i><div class='ttt-pnwc-message'>" + value.message + "</div></div>" );
		} );
		general.doAction( 'afterAddMessagesToPopup', jQuery( '#ttt-pnwc-notice .ttt-pnwc-content' ) );
	},
	initializePopup: function () {
		// New messages in an open popup are read out by screen readers.
		jQuery( '#ttt-pnwc-notice .ttt-pnwc-content' ).attr( 'aria-live', 'polite' );
		MicroModal.init( {
			awaitCloseAnimation: true,
		} );
	},
	hasPopupContent: function () {
		return general.applyFilters( 'hasPopupContent', general.messages.length > 0 );
	},
	openPopup: function () {
		if ( ! general.hasPopupContent() ) {
			return;
		}
		if ( general.open ) {
			general.doAction( 'onPopupUpdate', document.getElementById( 'ttt-pnwc-notice' ) );
			return;
		}
		general.doAction( 'beforeOpenPopup' );
		general.open = true;
		MicroModal.show( 'ttt-pnwc-notice', {
			awaitCloseAnimation: true,
			onShow: function ( modal ) {
				general.doAction( 'onPopupShow', modal );
			},
			onClose: function ( modal ) {
				general.open = false;
				general.clearMessages();
				general.doAction( 'onPopupClose', modal );
			}
		} );
		setTimeout( general.checkOpenPopup, 400 );
	},
	closePopup: function () {
		if ( general.open ) {
			MicroModal.close( 'ttt-pnwc-notice' );
		}
	},

	/**
	 * The popup must really be on the screen. The end of the closing animation of a popup before it can close it.
	 */
	checkOpenPopup: function () {
		var modal = document.getElementById( 'ttt-pnwc-notice' );
		if ( ! general.open || ! modal ) {
			return;
		}
		modal.classList.add( 'is-open' );
		var content = modal.querySelector( '.ttt-pnwc-content' );
		if ( ! content || ! content.getBoundingClientRect().height ) {
			general.fail();
		}
	},

	/**
	 * Corner messages.
	 */
	getDisplay: function ( type ) {
		return ( ttt_pnwc_info.display || {} )[ type ] || 'popup';
	},
	getCorner: function () {
		var corner = document.querySelector( '.ttt-pnwc-corner' );
		if ( ! corner ) {
			corner = document.createElement( 'div' );
			corner.className = 'ttt-pnwc-corner is-' + ttt_pnwc_info.corner.position;
			corner.setAttribute( 'role', 'region' );
			corner.setAttribute( 'aria-label', ttt_pnwc_info.texts.messages );
			document.body.appendChild( corner );
		}
		return corner;
	},
	showCornerMessage: function ( message ) {
		var corner = general.getCorner();
		var isRepeated = Array.prototype.some.call( corner.children, function ( item ) {
			return item.ttt_pnwc_message === message.message && ! item.classList.contains( 'is-closing' );
		} );
		if ( isRepeated ) {
			return;
		}

		var item = document.createElement( 'div' );
		item.className = 'ttt-pnwc-corner__message ' + message.type;
		item.setAttribute( 'data-type', message.type );
		item.ttt_pnwc_message = message.message;

		var icon = document.createElement( 'i' );
		icon.className = 'ttt-pnwc-notice-icon ' + general.getAdditionalIconClass( message.type );
		icon.setAttribute( 'aria-hidden', 'true' );
		item.appendChild( icon );

		var text = document.createElement( 'div' );
		text.className = 'ttt-pnwc-corner__text';
		text.setAttribute( 'role', message.type === 'error' ? 'alert' : 'status' );
		item.appendChild( text );

		var button = document.createElement( 'button' );
		button.type = 'button';
		button.className = 'ttt-pnwc-corner__close';
		button.setAttribute( 'aria-label', ttt_pnwc_info.texts.close );
		button.addEventListener( 'click', function () {
			general.closeCornerMessage( item );
		} );
		item.appendChild( button );

		corner.appendChild( item );
		text.innerHTML = message.message; // Added last, so screen readers notice the change. It is the HTML of the notice on the page.

		if ( message.type === 'error' || ! ( ttt_pnwc_info.corner.time > 0 ) ) {
			return;
		}
		var timer;
		var startTimer = function () {
			clearTimeout( timer );
			timer = setTimeout( function () {
				general.closeCornerMessage( item );
			}, ttt_pnwc_info.corner.time * 1000 );
		};
		var stopTimer = function () {
			clearTimeout( timer );
		};
		item.addEventListener( 'mouseenter', stopTimer );
		item.addEventListener( 'focusin', stopTimer );
		item.addEventListener( 'mouseleave', startTimer );
		item.addEventListener( 'focusout', startTimer );
		startTimer();
	},
	closeCornerMessage: function ( item ) {
		item.classList.add( 'is-closing' );
		setTimeout( function () {
			if ( item.parentNode ) {
				item.parentNode.removeChild( item );
			}
		}, 200 );
	}
}

if ( typeof window !== 'undefined' ) {
	window.ttt_pnwc_general = general;
}

module.exports = general;
