/******/ (() => { // webpackBootstrap
/******/ 	var __webpack_modules__ = ({

/***/ "./src/js/modules/general.js"
/*!***********************************!*\
  !*** ./src/js/modules/general.js ***!
  \***********************************/
(module) {

/**
 * Popup Notices for WooCommerce - General.
 *
 * Finds the notices on the page, also the ones that come later, and shows them in a popup or as a corner message.
 *
 * @version 2.0.0
 * @since   1.0.0
 * @author  WPFactory
 */

var general = {
  messages: [],
  open: false,
  filters: {},
  actions: {},
  // Notices that got a popup or corner message. All others stay visible on the page.
  shown: [],
  // What was last read from each block notice. Blocks can change the text of a notice that is already on the page.
  blockTexts: null,
  blockTimer: null,
  init: function init() {
    window.ttt_pnwc_ready = true;
    if (!general.isDeviceAllowed()) {
      return;
    }
    try {
      general.start();
    } catch (error) {
      general.fail(error);
    }
  },
  start: function start() {
    general.blockTexts = new WeakMap();
    general.open_popup_by_query_string();
    general.initializePopup();
    general.watch(ttt_pnwc_info.ajax_opt === 'yes');
    general.checkExistingElements('.woocommerce-NoticeGroup div.woocommerce-error');
    general.checkExistingElements('.woocommerce-error li');
    general.checkExistingElements('.woocommerce-message');
    general.checkExistingElements('.woocommerce-info');
    general.eachExtraSelector(general.checkExistingElements);
    general.readBlockNotices(false);
    general.keepUnshownNotices();
    document.addEventListener('click', general.handle_click_inside_close, true);
    document.addEventListener('keydown', function (event) {
      if (event.key === 'Tab' && general.open) {
        document.getElementById('ttt-pnwc-notice').classList.add('is-keyboard');
      }
    });
    jQuery('body').trigger({
      type: 'ttt_pnwc',
      obj: general
    });
  },
  /**
   * Something went wrong: show all normal notices again.
   */
  fail: function fail(error) {
    document.documentElement.classList.remove('ttt-pnwc-js');
    if (window.console && error) {
      console.error(error);
    }
  },
  isDeviceAllowed: function isDeviceAllowed() {
    var devices = ttt_pnwc_info.devices || [];
    if (!devices.length) {
      return true;
    }
    var isMobile = new RegExp(ttt_pnwc_info.mobile_regex, 'i').test(navigator.userAgent);
    return devices.indexOf(isMobile ? 'mobile' : 'desktop') !== -1;
  },
  /**
   * Hooks used by extensions, i.e. the Pro version.
   */
  addFilter: function addFilter(name, callback) {
    if (!general.filters[name]) {
      general.filters[name] = [];
    }
    general.filters[name].push(callback);
  },
  applyFilters: function applyFilters(name, value) {
    var args = Array.prototype.slice.call(arguments, 1);
    (general.filters[name] || []).forEach(function (callback) {
      args[0] = callback.apply(null, args);
    });
    return args[0];
  },
  addAction: function addAction(name, callback) {
    if (!general.actions[name]) {
      general.actions[name] = [];
    }
    general.actions[name].push(callback);
  },
  doAction: function doAction(name) {
    var args = Array.prototype.slice.call(arguments, 1);
    (general.actions[name] || []).forEach(function (callback) {
      callback.apply(null, args);
    });
  },
  /**
   * Runs a callback for each CSS selector of other plugins that the merchant added.
   */
  eachExtraSelector: function eachExtraSelector(callback) {
    ['error', 'success', 'info'].forEach(function (type) {
      var selector = ((ttt_pnwc_info.selectors || {})[type] || {}).extra;
      if (!selector) {
        return;
      }
      try {
        document.querySelector(selector);
      } catch (error) {
        return; // Not a valid selector.
      }
      callback(selector, type);
    });
  },
  /**
   * Watches the page for new notices.
   */
  watch: function watch(showNotices) {
    if (!('MutationObserver' in window)) {
      return;
    }
    new MutationObserver(function (mutations) {
      var hasNewElements = false;
      try {
        mutations.forEach(function (mutation) {
          if (mutation.addedNodes.length && !general.isOwnElement(mutation.target)) {
            hasNewElements = true;
            if (showNotices) {
              general.readAddedNodes(mutation.addedNodes);
            }
          }
        });
        if (hasNewElements) {
          general.readBlockNoticesSoon(showNotices);
        }
      } catch (error) {
        general.fail(error);
      }
    }).observe(document.body, {
      childList: true,
      subtree: true
    });
  },
  readAddedNodes: function readAddedNodes(nodes) {
    general.onNodesInserted(nodes, '.woocommerce-error', 'li', general.readNotice);
    general.onNodesInserted(nodes, '.woocommerce-message', '', general.readNotice);
    general.onNodesInserted(nodes, '.woocommerce-info', '', general.readNotice);
    general.onNodesInserted(nodes, '.woocommerce-NoticeGroup', 'div.woocommerce-error', general.readNotice);
    // WooCommerce shows a wrong coupon code next to the coupon field.
    general.onNodesInserted(nodes, '.coupon-error-notice', '', general.readNotice);
    general.eachExtraSelector(function (selector, type) {
      general.onNodesInserted(nodes, selector, '', general.readNotice, type);
    });
  },
  onNodesInserted: function onNodesInserted(nodes, selector, childSelector, callback, type) {
    var finalSelector = childSelector === '' ? selector : selector + ' ' + childSelector;
    var elements = jQuery(nodes).filter(selector);
    if (childSelector !== '') {
      elements = elements.find(childSelector);
    }
    if (!elements.length) {
      elements = jQuery(nodes).find(finalSelector);
    }
    elements.each(function (index) {
      callback(jQuery(this), index + 1, elements.length, finalSelector, true, type);
    });
  },
  /**
   * Is it part of the popup or the corner messages?
   */
  isOwnElement: function isOwnElement(element) {
    return !!(element && element.closest && element.closest('#ttt-pnwc-notice, .ttt-pnwc-corner'));
  },
  /**
   * Notices of blocks: block themes, Cart block, Checkout block, Mini-Cart.
   *
   * Blocks add an empty notice first and fill it right after, so they are read a moment later.
   */
  readBlockNoticesSoon: function readBlockNoticesSoon(showNotices) {
    if (general.blockTimer) {
      return;
    }
    general.blockTimer = setTimeout(function () {
      general.blockTimer = null;
      try {
        if (showNotices) {
          general.readBlockNotices(true);
        }
        general.keepUnshownNotices();
      } catch (error) {
        general.fail(error);
      }
    }, 60);
  },
  readBlockNotices: function readBlockNotices(dynamic) {
    ['error', 'success', 'info'].forEach(function (type) {
      var selector = ((ttt_pnwc_info.selectors || {})[type] || {}).block;
      if (!selector) {
        return;
      }
      var items = [];
      document.querySelectorAll(selector).forEach(function (notice) {
        var content = notice.querySelector('.wc-block-components-notice-banner__content');
        if (!content || !content.textContent.trim() || general.isOwnElement(notice)) {
          return;
        }
        var previous = general.blockTexts.get(notice);
        if (previous === content.innerHTML) {
          return;
        }
        general.blockTexts.set(notice, content.innerHTML);
        var list = content.querySelectorAll('ul > li');
        (list.length ? Array.prototype.slice.call(list) : [content]).forEach(function (item) {
          items.push(item);
        });
      });
      items.forEach(function (item, index) {
        general.readNotice(jQuery(item), index + 1, items.length, selector, dynamic, type);
      });
    });
  },
  getParameterByName: function getParameterByName(name, url) {
    if (!url) url = window.location.href;
    name = name.replace(/[\[\]]/g, '\\$&');
    var regex = new RegExp('[?&]' + name + '(=([^&#]*)|&|#|$)'),
      results = regex.exec(url);
    if (!results) return null;
    if (!results[2]) return '';
    return decodeURIComponent(results[2].replace(/\+/g, ' '));
  },
  handle_click_inside_close: function handle_click_inside_close(e) {
    if (ttt_pnwc_info.click_inside_close == 'yes' && e.target.matches('a,button')) {
      var modal = e.target.closest(".ttt-pnwc-modal");
      if (modal) {
        general.closePopup();
      }
    }
  },
  open_popup_by_query_string: function open_popup_by_query_string(query_parameter) {
    query_parameter = query_parameter || 'ttt_pnwc';
    var query_string_value = general.getParameterByName(query_parameter);
    if (query_string_value !== null && query_string_value !== '') {
      var texts = ttt_pnwc_info.texts;
      general.clearPopupMessages();
      [{
        message: texts.sample_success,
        type: 'success'
      }, {
        message: texts.sample_error,
        type: 'error'
      }, {
        message: texts.sample_info,
        type: 'info'
      }, {
        message: texts.sample_link,
        type: 'info'
      }].forEach(function (message) {
        if (general.getDisplay(message.type) === 'corner') {
          general.showCornerMessage(message);
        } else {
          general.messages.push(message);
        }
      });
      general.addMessagesToPopup();
      general.openPopup();
    }
  },
  checkExistingElements: function checkExistingElements(selector, type) {
    var element = jQuery(selector);
    if (element.length) {
      element.each(function (index) {
        general.readNotice(jQuery(this), index + 1, element.length, selector, false, type);
      });
    }
  },
  readNotice: function readNotice(element, index, total, selector, dynamic, type) {
    var noticeType = type || 'success';
    if (!type) {
      if (selector.indexOf('error') > -1) {
        noticeType = 'error';
      } else if (selector.indexOf('info') > -1) {
        noticeType = 'info';
      }
    }
    if (ttt_pnwc_info.types[noticeType] === 'yes') {
      if (index <= total) {
        general.storeMessage(element, noticeType, dynamic);
      }
      if (index == total) {
        general.clearPopupMessages();
        general.addMessagesToPopup();
        general.openPopup(element);
      }
    }
  },
  clearPopupMessages: function clearPopupMessages() {
    jQuery('#ttt-pnwc-notice').find('.ttt-pnwc-content').empty();
  },
  clearMessages: function clearMessages() {
    general.messages = [];
  },
  removeDuplicatedMessages: function removeDuplicatedMessages() {
    var obj = {};
    for (var i = 0, len = general.messages.length; i < len; i++) obj[general.messages[i]['message']] = general.messages[i];
    general.messages = new Array();
    for (var key in obj) general.messages.push(obj[key]);
  },
  isIgnored: function isIgnored(message) {
    var ignored = ttt_pnwc_info.ignored_msg;
    if (!ignored.field) {
      return false;
    }
    return ignored.field.some(function (text) {
      if (ignored.search_method === 'full_comparison') {
        return text.trim() === message.trim();
      }
      if (text.trim() === '') {
        return false; // An empty line is part of every message.
      }
      if (ignored.search_method === 'regex') {
        try {
          return new RegExp(text, ignored.regex_flags).test(message);
        } catch (error) {
          return false; // Not a valid regular expression.
        }
      }
      return ignored.search_method === 'partial_comparison' && message.indexOf(text) !== -1;
    });
  },
  isMessageValid: function isMessageValid(message, dynamic) {
    if (message.trim().length == 0 || general.isIgnored(message)) {
      return false;
    }

    // Hook for extensions, i.e. Pro version cookie check.
    return general.applyFilters('isMessageValid', true, message, dynamic);
  },
  storeMessage: function storeMessage(notice, type, dynamic) {
    var html = notice.html();
    if (general.applyFilters('isMessageCovered', false, notice, type)) {
      general.markAsShown(notice[0]); // The Pro version shows it in another way.
      return;
    }
    if (general.isMessageValid(html, dynamic)) {
      var message = {
        message: html.trim(),
        type: type,
        dynamic: dynamic
      };
      if (general.getDisplay(type) === 'corner') {
        general.showCornerMessage(message);
      } else {
        general.messages.push(message);
        general.removeDuplicatedMessages();
      }
      general.markAsShown(notice[0]);
      general.doAction('afterStoreMessage', html, type, dynamic);
    } else {
      general.keepNotice(notice[0]);
    }
  },
  /**
   * Hidden notices: the notice on the page is only hidden when the customer sees its popup or corner message.
   */
  getHiddenNotice: function getHiddenNotice(element) {
    if (!ttt_pnwc_info.hidden_selector || !element) {
      return null;
    }
    try {
      return element.closest(ttt_pnwc_info.hidden_selector);
    } catch (error) {
      return null;
    }
  },
  markAsShown: function markAsShown(element) {
    var notice = general.getHiddenNotice(element);
    if (notice && general.shown.indexOf(notice) === -1) {
      general.shown.push(notice);
    }
  },
  keepNotice: function keepNotice(element) {
    var notice = general.getHiddenNotice(element);
    if (notice) {
      notice.classList.add('ttt-pnwc-keep');
    }
  },
  keepUnshownNotices: function keepUnshownNotices() {
    if (!ttt_pnwc_info.hidden_selector) {
      return;
    }
    var notices;
    try {
      notices = document.querySelectorAll(ttt_pnwc_info.hidden_selector);
    } catch (error) {
      return general.fail();
    }
    general.shown = general.shown.filter(function (notice) {
      return document.contains(notice);
    });
    notices.forEach(function (notice) {
      if (general.shown.indexOf(notice) === -1 && notice.textContent.trim()) {
        notice.classList.add('ttt-pnwc-keep');
      }
    });
  },
  getAdditionalIconClass: function getAdditionalIconClass(noticeType) {
    var iconClass = "";
    switch (noticeType) {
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
    if (iconClass == "") {
      iconClass += " " + ttt_pnwc_info.icon_default_class;
    }
    return iconClass;
  },
  addMessagesToPopup: function addMessagesToPopup(notice) {
    jQuery.each(general.messages, function (index, value) {
      var additional_icon_class = general.getAdditionalIconClass(value.type);
      var dynamicClass = value.dynamic ? 'ttt-dynamic' : 'ttt-static';
      jQuery('#ttt-pnwc-notice .ttt-pnwc-content').append("<div class='ttt-pnwc-notice " + value.type + ' ' + dynamicClass + " '><i class='ttt-pnwc-notice-icon " + additional_icon_class + "' aria-hidden='true'></i><div class='ttt-pnwc-message'>" + value.message + "</div></div>");
    });
    general.doAction('afterAddMessagesToPopup', jQuery('#ttt-pnwc-notice .ttt-pnwc-content'));
  },
  initializePopup: function initializePopup() {
    // New messages in an open popup are read out by screen readers.
    jQuery('#ttt-pnwc-notice .ttt-pnwc-content').attr('aria-live', 'polite');
    MicroModal.init({
      awaitCloseAnimation: true
    });
  },
  hasPopupContent: function hasPopupContent() {
    return general.applyFilters('hasPopupContent', general.messages.length > 0);
  },
  openPopup: function openPopup() {
    if (!general.hasPopupContent()) {
      return;
    }
    if (general.open) {
      general.doAction('onPopupUpdate', document.getElementById('ttt-pnwc-notice'));
      return;
    }
    general.doAction('beforeOpenPopup');
    general.open = true;
    MicroModal.show('ttt-pnwc-notice', {
      awaitCloseAnimation: true,
      onShow: function onShow(modal) {
        general.doAction('onPopupShow', modal);
      },
      onClose: function onClose(modal) {
        general.open = false;
        general.clearMessages();
        general.doAction('onPopupClose', modal);
      }
    });
    setTimeout(general.checkOpenPopup, 400);
  },
  closePopup: function closePopup() {
    if (general.open) {
      MicroModal.close('ttt-pnwc-notice');
    }
  },
  /**
   * The popup must really be on the screen. The end of the closing animation of a popup before it can close it.
   */
  checkOpenPopup: function checkOpenPopup() {
    var modal = document.getElementById('ttt-pnwc-notice');
    if (!general.open || !modal) {
      return;
    }
    modal.classList.add('is-open');
    var content = modal.querySelector('.ttt-pnwc-content');
    if (!content || !content.getBoundingClientRect().height) {
      general.fail();
    }
  },
  /**
   * Corner messages.
   */
  getDisplay: function getDisplay(type) {
    return (ttt_pnwc_info.display || {})[type] || 'popup';
  },
  getCorner: function getCorner() {
    var corner = document.querySelector('.ttt-pnwc-corner');
    if (!corner) {
      corner = document.createElement('div');
      corner.className = 'ttt-pnwc-corner is-' + ttt_pnwc_info.corner.position;
      corner.setAttribute('role', 'region');
      corner.setAttribute('aria-label', ttt_pnwc_info.texts.messages);
      document.body.appendChild(corner);
    }
    return corner;
  },
  showCornerMessage: function showCornerMessage(message) {
    var corner = general.getCorner();
    var isRepeated = Array.prototype.some.call(corner.children, function (item) {
      return item.ttt_pnwc_message === message.message && !item.classList.contains('is-closing');
    });
    if (isRepeated) {
      return;
    }
    var item = document.createElement('div');
    item.className = 'ttt-pnwc-corner__message ' + message.type;
    item.setAttribute('data-type', message.type);
    item.ttt_pnwc_message = message.message;
    var icon = document.createElement('i');
    icon.className = 'ttt-pnwc-notice-icon ' + general.getAdditionalIconClass(message.type);
    icon.setAttribute('aria-hidden', 'true');
    item.appendChild(icon);
    var text = document.createElement('div');
    text.className = 'ttt-pnwc-corner__text';
    text.setAttribute('role', message.type === 'error' ? 'alert' : 'status');
    item.appendChild(text);
    var button = document.createElement('button');
    button.type = 'button';
    button.className = 'ttt-pnwc-corner__close';
    button.setAttribute('aria-label', ttt_pnwc_info.texts.close);
    button.addEventListener('click', function () {
      general.closeCornerMessage(item);
    });
    item.appendChild(button);
    corner.appendChild(item);
    text.innerHTML = message.message; // Added last, so screen readers notice the change. It is the HTML of the notice on the page.

    if (message.type === 'error' || !(ttt_pnwc_info.corner.time > 0)) {
      return;
    }
    var timer;
    var startTimer = function startTimer() {
      clearTimeout(timer);
      timer = setTimeout(function () {
        general.closeCornerMessage(item);
      }, ttt_pnwc_info.corner.time * 1000);
    };
    var stopTimer = function stopTimer() {
      clearTimeout(timer);
    };
    item.addEventListener('mouseenter', stopTimer);
    item.addEventListener('focusin', stopTimer);
    item.addEventListener('mouseleave', startTimer);
    item.addEventListener('focusout', startTimer);
    startTimer();
  },
  closeCornerMessage: function closeCornerMessage(item) {
    item.classList.add('is-closing');
    setTimeout(function () {
      if (item.parentNode) {
        item.parentNode.removeChild(item);
      }
    }, 200);
  }
};
if (typeof window !== 'undefined') {
  window.ttt_pnwc_general = general;
}
module.exports = general;

/***/ },

/***/ "./src/js/modules lazy recursive ^\\.\\/.*$ referencedExports: init(), init()"
/*!******************************************************************************************!*\
  !*** ./src/js/modules/ lazy ^\.\/.*$ referencedExports: init(), init() namespace object ***!
  \******************************************************************************************/
(module, __unused_webpack_exports, __webpack_require__) {

const map = {
	"./general": "./src/js/modules/general.js",
	"./general.js": "./src/js/modules/general.js"
};

function webpackAsyncContext(req) {
	return Promise.resolve().then(() => {
	if(!__webpack_require__.o(map, req)) {
		const e = new Error("Cannot find module '" + req + "'");
		e.code = 'MODULE_NOT_FOUND';
		throw e;
	}
	const id = map[req];
	return __webpack_require__.t(id, 7 | 16);
});
}
webpackAsyncContext.keys = () => (Object.keys(map));
webpackAsyncContext.id = "./src/js/modules lazy recursive ^\\.\\/.*$ referencedExports: init(), init()";
module.exports = webpackAsyncContext;

/***/ }

/******/ 	});
/************************************************************************/
/******/ 	// The module cache
/******/ 	var __webpack_module_cache__ = {};
/******/ 	
/******/ 	// The require function
/******/ 	function __webpack_require__(moduleId) {
/******/ 		// Check if module is in cache
/******/ 		var cachedModule = __webpack_module_cache__[moduleId];
/******/ 		if (cachedModule !== undefined) {
/******/ 			return cachedModule.exports;
/******/ 		}
/******/ 		// Create a new module (and put it into the cache)
/******/ 		var module = __webpack_module_cache__[moduleId] = {
/******/ 			// no module.id needed
/******/ 			// no module.loaded needed
/******/ 			exports: {}
/******/ 		};
/******/ 	
/******/ 		// Execute the module function
/******/ 		if (!(moduleId in __webpack_modules__)) {
/******/ 			delete __webpack_module_cache__[moduleId];
/******/ 			var e = new Error("Cannot find module '" + moduleId + "'");
/******/ 			e.code = 'MODULE_NOT_FOUND';
/******/ 			throw e;
/******/ 		}
/******/ 		__webpack_modules__[moduleId](module, module.exports, __webpack_require__);
/******/ 	
/******/ 		// Return the exports of the module
/******/ 		return module.exports;
/******/ 	}
/******/ 	
/************************************************************************/
/******/ 	/* webpack/runtime/compat get default export */
/******/ 	// getDefaultExport function for compatibility with non-harmony modules
/******/ 	__webpack_require__.n = (module) => {
/******/ 		var getter = module && module.__esModule ?
/******/ 			() => (module['default']) :
/******/ 			() => (module);
/******/ 		__webpack_require__.d(getter, { a: getter });
/******/ 		return getter;
/******/ 	};
/******/ 	
/******/ 	/* webpack/runtime/create fake namespace object */
/******/ 	(() => {
/******/ 		var getProto = Object.getPrototypeOf;
/******/ 		var leafPrototypes;
/******/ 		// create a fake namespace object
/******/ 		// mode & 1: value is a module id, require it
/******/ 		// mode & 2: merge all properties of value into the ns
/******/ 		// mode & 4: return value when already ns object
/******/ 		// mode & 16: return value when it's Promise-like
/******/ 		// mode & 8|1: behave like require
/******/ 		__webpack_require__.t = function(value, mode) {
/******/ 			if(mode & 1) value = this(value);
/******/ 			if(mode & 8) return value;
/******/ 			if(typeof value === 'object' && value) {
/******/ 				if((mode & 4) && value.__esModule) return value;
/******/ 				if((mode & 16) && typeof value.then === 'function') return value;
/******/ 			}
/******/ 			var ns = Object.create(null);
/******/ 			__webpack_require__.r(ns);
/******/ 			var def = Object.create(null);
/******/ 			leafPrototypes = leafPrototypes || [null, getProto({}), getProto([]), getProto(getProto)];
/******/ 			for(var current = mode & 2 && value; (typeof current == 'object' || typeof current == 'function') && !~leafPrototypes.indexOf(current); current = getProto(current)) {
/******/ 				Object.getOwnPropertyNames(current).forEach((key) => (def[key] = () => (value[key])));
/******/ 			}
/******/ 			def['default'] = () => (value);
/******/ 			__webpack_require__.d(ns, def);
/******/ 			return ns;
/******/ 		};
/******/ 	})();
/******/ 	
/******/ 	/* webpack/runtime/define property getters */
/******/ 	// define getter/value functions for harmony exports
/******/ 	__webpack_require__.d = (exports, definition) => {
/******/ 		for(var key in definition) {
/******/ 			if(__webpack_require__.o(definition, key) && !__webpack_require__.o(exports, key)) {
/******/ 				Object.defineProperty(exports, key, { enumerable: true, get: definition[key] });
/******/ 			}
/******/ 		}
/******/ 	};
/******/ 	
/******/ 	/* webpack/runtime/hasOwnProperty shorthand */
/******/ 	__webpack_require__.o = (obj, prop) => (Object.prototype.hasOwnProperty.call(obj, prop));
/******/ 	
/******/ 	/* webpack/runtime/make namespace object */
/******/ 	// define __esModule on exports
/******/ 	__webpack_require__.r = (exports) => (Object.defineProperties(exports, { [Symbol.toStringTag]: { value: 'Module' }, __esModule: { value: true } }));
/******/ 	
/************************************************************************/
let __webpack_exports__ = {};
// This entry needs to be wrapped in an IIFE because it needs to be in strict mode.
(() => {
"use strict";
let __webpack_exports__ = {};
/*!********************************!*\
  !*** ./src/scss/frontend.scss ***!
  \********************************/
__webpack_require__.r(__webpack_exports__);
// extracted by mini-css-extract-plugin

})();

// This entry needs to be wrapped in an IIFE because it needs to be in strict mode.
(() => {
"use strict";
/*!****************************!*\
  !*** ./src/js/frontend.js ***!
  \****************************/
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _modules_general_js__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__(/*! ./modules/general.js */ "./src/js/modules/general.js");
/* harmony import */ var _modules_general_js__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_modules_general_js__WEBPACK_IMPORTED_MODULE_0__);
/**
 * Popup Notices for WooCommerce.
 *
 * @version 1.0.0
 * @since   1.0.0
 * @author  WPFactory
 */

// Loads modules dynamically and asynchronously
__webpack_require__.p = ttt_pnwc_info.pluginURL + "/assets/";
var modules = ttt_pnwc_info.modulesRequired;
if (modules && modules.length) {
  modules.forEach(function (module) {
    __webpack_require__("./src/js/modules lazy recursive ^\\.\\/.*$ referencedExports: init(), init()")("./".concat(module)).then(function (component) {
      if (document.readyState !== 'loading') {
        component.init();
      } else {
        document.addEventListener('DOMContentLoaded', function () {
          component.init();
        });
      }
    });
  });
}

// Loads modules manually and synchronously

document.addEventListener('DOMContentLoaded', function () {
  _modules_general_js__WEBPACK_IMPORTED_MODULE_0___default().init();
});
})();

/******/ })()
;
//# sourceMappingURL=pnwc-frontend.js.map