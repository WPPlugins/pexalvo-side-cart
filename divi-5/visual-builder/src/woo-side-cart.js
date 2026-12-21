(function (window, React) {
  'use strict';

  /**
   * Divi 5 charge ce paquet uniquement dans sa fenêtre d'application.
   * Le panier global est déjà rendu dans le canevas d'aperçu : supprimer ici
   * sa copie empêche un second bouton flottant de recouvrir le panneau latéral.
   */
  function removeAppWindowSideCart() {
    var duplicateRoot = window.document && window.document.getElementById('pexalvo-root');

    if (duplicateRoot && duplicateRoot.parentNode) {
      duplicateRoot.parentNode.removeChild(duplicateRoot);
    }
  }

  if (window.document) {
    if ('loading' === window.document.readyState) {
      window.document.addEventListener('DOMContentLoaded', removeAppWindowSideCart, { once: true });
    } else {
      removeAppWindowSideCart();
    }
  }

  var hooks = window.vendor && window.vendor.wp && window.vendor.wp.hooks;
  var divi = window.divi || {};
  if (!hooks || !divi.module || !divi.moduleLibrary || !React) return;

  var addAction = hooks.addAction;
  var addFilter = hooks.addFilter;
  var ModuleContainer = divi.module.ModuleContainer;
  var StyleContainer = divi.module.StyleContainer;
  var elementClassnames = divi.module.elementClassnames;
  var registerModule = divi.moduleLibrary.registerModule;
  var h = React.createElement;

  function getConfig() {
    var direct = window.PEXALVO_DIVI5 || {};
    var data = window.divi && window.divi.data;
    var settingsStore = data && data.select ? data.select('divi/settings') : null;
    var hydrated = settingsStore && settingsStore.getSetting
      ? settingsStore.getSetting('pexalvoWooSideCart', {})
      : {};

    // PackageBuildManager emits this data before executing the package.
    return Object.assign({}, window.PexalvoWooSideCartVisualBuilderData || {}, hydrated || {}, direct);
  }
  function tr(message) {
    var translations = getConfig().i18n || {};
    return Object.prototype.hasOwnProperty.call(translations, message) ? translations[message] : message;
  }

  // Divi supplies a separate context for each row of its native responsive editor.
  function fieldContextProps(props) {
    var context = {
      pexalvoBreakpoint: normalizeBreakpoint(props.appBreakpoint),
      pexalvoAttributeState: normalizeAttributeState(props.appState)
    };
    if (props.children && React.isValidElement(props.children)) {
      return Object.assign({}, props, { children: React.cloneElement(props.children, context) });
    }
    return Object.assign({}, props, context);
  }

  var metadata = {
    name: 'pexalvo/woo-side-cart', title: tr('Pexalvo Side Cart'), titles: tr('Pexalvo Side Cart'), category: 'module',
    moduleIcon: 'pexalvo/module-woo-side-cart', moduleClassName: 'pexalvo_divi_woo_side_cart', moduleOrderClassName: 'pexalvo_divi_woo_side_cart',
    attributes: {
      module: {
        type: 'object', selector: '{{selector}}',
        default: { meta: { adminLabel: { desktop: { value: 'Pexalvo Side Cart' } } } },
        settings: {
          meta: { adminLabel: {} },
          decoration: {
            layout: {}, background: {}, sizing: {}, spacing: {}, border: {}, boxShadow: {}, filters: {},
            transform: {}, animation: {}, overflow: {}, disabledOn: {}, transition: {}, position: {},
            zIndex: {}, scroll: {}, sticky: {}
          }
        }
      }
    },
    settings: { content: 'auto', design: 'auto', advanced: 'auto', groups: {} }
  };

  var contentGroups = [
    { slug: 'pexalvoContent', panel: 'content', priority: 5, label: 'Content', fields: [
      ['enabled', 'Enable side cart', 'toggle'],
      ['auto_open', 'Open after an AJAX add', 'toggle'],
      ['debug_enabled', 'WooCommerce diagnostic log', 'toggle']
    ] },
    { slug: 'pexalvoElements', panel: 'content', priority: 10, label: 'Elements', fields: [
      ['show_floating_button', 'Show floating button', 'toggle'],
      ['show_coupon', 'Show coupon field', 'toggle'],
      ['show_shipping_progress', 'Show progress toward free shipping', 'toggle'],
      ['show_cross_sells', 'Show cross-sells', 'toggle'],
      ['ajax_recommendations', 'AJAX add for simple cross-sells', 'toggle']
    ] },
    { slug: 'pexalvoPromotions', panel: 'content', priority: 15, label: 'Cart and promotions', fields: [
      ['cross_sell_limit', 'Number of cross-sells', 'number', { min: 0, max: 12 }],
      ['cross_sell_autoplay', 'Automatically rotate cross-sells', 'toggle']
    ] },
    { slug: 'pexalvoGift', panel: 'content', priority: 20, label: 'Automatic gift', fields: [
      ['gift_enabled', 'Enable automatic gift', 'toggle'],
      ['gift_product_id', 'Gift product ID', 'number', { min: 0 }],
      ['gift_threshold', 'Gift threshold', 'number', { min: 0, step: '0.01' }]
    ] },
    { slug: 'pexalvoTexts', panel: 'content', priority: 25, label: 'Texts and translations', fields: [
      ['title', 'Cart title', 'text'],
      ['checkout_text', 'Checkout button', 'text'],
      ['view_cart_text', 'View cart button', 'text'],
      ['empty_text', 'Empty cart message', 'text'],
      ['details_text', 'Product details link', 'text'],
      ['coupon_title', 'Coupon title', 'text'],
      ['coupon_placeholder', 'Coupon field text', 'text'],
      ['coupon_button', 'Coupon button', 'text'],
      ['recommendations_title', 'Cross-sells title', 'text'],
      ['recommendation_add', 'Cross-sell add button', 'text'],
      ['recommendation_options', 'Cross-sell options button', 'text'],
      ['shipping_label', 'Shipping label', 'text'],
      ['total_label', 'Total label', 'text'],
      ['discount_label', 'Discount label', 'text'],
      ['gift_label', 'Gift label', 'text'],
      ['free_label', 'Free label', 'text'],
      ['continue_text', 'Continue shopping link', 'text'],
      ['shipping_remaining', 'Free shipping remaining message', 'text'],
      ['shipping_unlocked', 'Free shipping unlocked message', 'text']
    ] }
  ];

  var designGroups = [
    { slug: 'pexalvoDrawer', panel: 'design', priority: 5, label: 'Side cart', fields: [
      ['position', 'Cart position', 'select', { responsive: true, options: [['right', 'Right'], ['left', 'Left']] }],
      ['width', 'Drawer width (px)', 'number', { min: 300, max: 700, responsive: true }],
      ['accent_color', 'Primary color', 'color', { responsive: true }]
    ] },
    { slug: 'pexalvoEmptyCart', panel: 'design', priority: 7, label: 'Empty cart', fields: [
      ['empty_icon_color', 'Icon color', 'color', { responsive: true }],
      ['empty_icon_bg', 'Circle background', 'color', { responsive: true }]
    ] },
    { slug: 'pexalvoLauncher', panel: 'design', priority: 10, label: 'Launcher', fields: [
      ['launcher_background', 'Background', 'color', { responsive: true, hoverKey: 'launcher_hover' }],
      ['launcher_foreground', 'Icon and price color', 'color', { responsive: true }],
      ['launcher_icon', 'Launcher icon', 'select', { responsive: true, options: [['cart', 'Cart'], ['bag', 'Bag'], ['basket', 'Basket']] }],
      ['launcher_width', 'Width (px)', 'number', { min: 44, max: 320, responsive: true, breakpointKeys: { tablet: 'launcher_width_tablet', phone: 'launcher_width_mobile' } }],
      ['launcher_height', 'Height (px)', 'number', { min: 36, max: 180, responsive: true, breakpointKeys: { tablet: 'launcher_height_tablet', phone: 'launcher_height_mobile' } }],
      ['launcher_font_desktop', 'Price size (px)', 'number', { min: 8, max: 72, responsive: true, breakpointKeys: { tablet: 'launcher_font_tablet', phone: 'launcher_font_mobile' } }]
    ] },
    { slug: 'pexalvoCounter', panel: 'design', priority: 15, label: 'Counter', fields: [
      ['launcher_badge_bg', 'Counter background', 'color', { responsive: true }],
      ['launcher_badge_text', 'Counter text', 'color', { responsive: true }]
    ] },
    { slug: 'pexalvoFloating', panel: 'design', priority: 20, label: 'Floating button', fields: [
      ['floating_background', 'Background', 'color', { responsive: true, hoverKey: 'floating_hover' }],
      ['floating_foreground', 'Icon color', 'color', { responsive: true }],
      ['floating_badge_bg', 'Counter background', 'color', { responsive: true }],
      ['floating_badge_text', 'Counter text', 'color', { responsive: true }],
      ['floating_icon_size', 'Icon size (px)', 'number', { min: 12, max: 100, responsive: true }],
      ['floating_size', 'Button size (px)', 'number', { min: 48, max: 140, responsive: true }]
    ] },
    { slug: 'pexalvoCrossSells', panel: 'design', priority: 25, label: 'Cross-sells', fields: [
      ['cross_sell_animation', 'Animate cross-sells in manual mode', 'toggle'],
      ['cross_border_color', 'Border color', 'color', { responsive: true }],
      ['cross_dot_color', 'Dots color', 'color', { responsive: true }],
      ['cross_dot_active_color', 'Active dot color', 'color', { responsive: true }]
    ] },
    { slug: 'pexalvoCouponNotices', panel: 'design', priority: 30, label: 'Coupon notifications', fields: [
      ['coupon_notice_font', 'Font', 'font'],
      ['coupon_notice_font_size', 'Text size (px)', 'number', { min: 8, max: 72, responsive: true }],
      ['coupon_notice_success_bg', 'Success background', 'color', { responsive: true }],
      ['coupon_notice_success_text', 'Success text', 'color', { responsive: true }],
      ['coupon_notice_error_bg', 'Error background', 'color', { responsive: true }],
      ['coupon_notice_error_text', 'Error text', 'color', { responsive: true }]
    ] }
  ];

  function ajaxUrl() {
    var config = getConfig();
    if (config.ajaxUrl) return config.ajaxUrl;
    if (window.ajaxurl) return window.ajaxurl;
    return '';
  }

  function post(action, settings, nonce) {
    var endpoint = ajaxUrl();
    if (!endpoint) {
      return Promise.reject(new Error(tr('AJAX configuration is unavailable. Reload the Builder and try again.')));
    }
    var body = new URLSearchParams();
    body.append('action', action);
    if (nonce) body.append('nonce', nonce);
    if (settings) Object.keys(settings).forEach(function (key) {
      body.append('settings[' + key + ']', settings[key] == null ? '' : String(settings[key]));
    });
    return window.fetch(endpoint, {
      method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body: body.toString()
    }).then(function (response) { return response.json(); });
  }

  var allGroups = contentGroups.concat(designGroups);
  var allFields = [];
  var globalSettings = Object.assign({}, getConfig().settings || {});
  var confirmedSettings = Object.assign({}, globalSettings);
  var settingsDiscardRevision = 0;
  var settingsReady = Object.keys(globalSettings).length > 0 && !!getConfig().nonce;
  var settingsRequest = null;
  var settingsEpoch = 0;
  var listeners = {};
  var allListeners = [];
  var pendingSettings = {};
  var saveRequest = null;
  var saveStatus = '';
  var saveStatusListeners = [];

  function setSaveStatus(status) {
    saveStatus = status;
    saveStatusListeners.slice().forEach(function (listener) { listener(status); });
  }

  allGroups.forEach(function (group) {
    metadata.settings.groups[group.slug] = {
      groupName: group.slug, panel: group.panel, priority: group.priority, multiElements: false,
      component: { name: 'divi/composite', props: { groupLabel: tr(group.label) } }
    };
    group.fields.forEach(function (item, index) {
      var key = item[0];
      var componentName = 'pexalvo/woo-side-cart-' + key.replace(/_/g, '-');
      allFields.push({ item: item, componentName: componentName });
      metadata.attributes['pexalvo_' + key] = {
        type: 'object',
        settings: { innerContent: { groupType: 'group-item', item: {
          attrName: 'pexalvo_' + key + '.innerContent', label: tr(item[1]), groupSlug: group.slug,
          priority: (index + 1) * 10, render: true,
          filterComponentProps: fieldContextProps,
          features: { hover: !!(item[3] && item[3].hoverKey), sticky: false, responsive: !!(item[3] && item[3].responsive), dynamicContent: false },
          component: { name: componentName, type: 'field' }
        } } }
      };
    });
  });

  function notify(key) {
    (listeners[key] || []).slice().forEach(function (listener) { listener(globalSettings[key]); });
    allListeners.slice().forEach(function (listener) { listener(globalSettings); });
  }

  function loadGlobalSettings(force) {
    if (!force && settingsReady) return Promise.resolve(globalSettings);
    if (saveRequest) return saveRequest;
    if (settingsRequest) return settingsRequest;
    var epoch = settingsEpoch;
    settingsRequest = post('pexalvo_divi_get_settings', null, getConfig().nonce).then(function (response) {
      if (!response || !response.success) throw new Error(response && response.data && response.data.message || tr('Unable to load settings.'));
      // A read begun before a local save must not roll that save back.
      if (epoch !== settingsEpoch) return globalSettings;
      var config = getConfig();
      confirmedSettings = Object.assign({}, response.data.settings || {});
      globalSettings = Object.assign({}, confirmedSettings, pendingSettings);
      settingsReady = true;
      window.PEXALVO_DIVI5 = Object.assign({}, config, response.data, { settings: globalSettings });
      Object.keys(globalSettings).forEach(notify);
      syncBuilderPreviewStyles(globalSettings, readCurrentBreakpoint());
      syncResponsiveStructure(globalSettings, readCurrentBreakpoint());
      return globalSettings;
    }).catch(function (error) {
      window.console && window.console.warn('Pexalvo Side Cart:', error.message || error);
      return globalSettings;
    }).then(function (settings) {
      settingsRequest = null;
      return settings;
    });
    return settingsRequest;
  }

  function flushSettings() {
    // A single drain owns the network request, including edits made while saving.
    if (saveRequest) return saveRequest;
    if (!Object.keys(pendingSettings).length) return Promise.resolve(globalSettings);
    setSaveStatus(tr('Saving…'));

    function drain() {
      var changes = pendingSettings;
      var config = getConfig();
      pendingSettings = {};
      settingsEpoch += 1;
      return post('pexalvo_divi_save_settings', changes, config.nonce).then(function (response) {
        if (!response || !response.success) throw new Error(response && response.data && response.data.message || tr('Unable to save settings.'));
        // The server's sanitized values take priority over the submitted batch.
        confirmedSettings = Object.assign({}, confirmedSettings, changes, response.data.settings || {});
        globalSettings = Object.assign({}, confirmedSettings, pendingSettings);
        window.PEXALVO_DIVI5 = Object.assign({}, config, response.data, { settings: globalSettings });
        Object.keys(globalSettings).forEach(notify);
        syncBuilderPreviewStyles(globalSettings, readCurrentBreakpoint());
        syncResponsiveStructure(globalSettings, readCurrentBreakpoint());
      }).catch(function (error) {
        // A newer local edit always wins over the failed batch when retrying.
        pendingSettings = Object.assign({}, changes, pendingSettings);
        throw error;
      }).then(function () {
        return Object.keys(pendingSettings).length ? drain() : globalSettings;
      });
    }

    saveRequest = drain().then(function () {
      saveRequest = null;
      setSaveStatus(tr('Settings saved.'));
      return globalSettings;
    }).catch(function (error) {
      saveRequest = null;
      setSaveStatus(tr('Unable to save settings.'));
      throw error;
    });
    return saveRequest;
  }

  function setGlobalSetting(key, value) {
    globalSettings[key] = value;
    pendingSettings[key] = value;
    notify(key);
    syncBuilderPreviewStyles(globalSettings, readCurrentBreakpoint());
    syncResponsiveStructure(globalSettings, readCurrentBreakpoint());
  }

  function refreshGlobalSettings() {
    if (!getConfig().canEdit || (window.document && window.document.visibilityState === 'hidden')) return;
    loadGlobalSettings(true);
  }

  window.addEventListener('focus', refreshGlobalSettings);
  if (window.document) window.document.addEventListener('visibilitychange', refreshGlobalSettings);

  function discardGlobalSettings() {
    if (saveRequest) return;
    settingsDiscardRevision += 1;
    globalSettings = Object.assign({}, confirmedSettings);
    pendingSettings = {};
    Object.keys(globalSettings).forEach(notify);
    syncBuilderPreviewStyles(globalSettings, readCurrentBreakpoint());
    syncResponsiveStructure(globalSettings, readCurrentBreakpoint());
    setSaveStatus('');
  }

  addAction('divi.rest.syncToServer.content.change', 'pexalvo.wooSideCartSave', function () {
    // This action does not await promises: report our failure independently of
    // the page-save result, through the existing native Divi settings modal.
    return flushSettings().catch(function () {
      openWooSideCartSettings();
    });
  });

  function useGlobalSetting(key) {
    var state = React.useState(globalSettings[key] == null ? '' : String(globalSettings[key]));
    React.useEffect(function () {
      var listener = function (value) { state[1](value == null ? '' : String(value)); };
      listeners[key] = listeners[key] || [];
      listeners[key].push(listener);
      state[1](globalSettings[key] == null ? '' : String(globalSettings[key]));
      loadGlobalSettings();
      return function () { listeners[key] = (listeners[key] || []).filter(function (current) { return current !== listener; }); };
    }, [key]);
    return state;
  }

  function useGlobalSettingsSnapshot() {
    var state = React.useState(Object.assign({}, globalSettings));
    React.useEffect(function () {
      var listener = function (settings) { state[1](Object.assign({}, settings)); };
      allListeners.push(listener);
      loadGlobalSettings();
      return function () { allListeners = allListeners.filter(function (current) { return current !== listener; }); };
    }, []);
    return state[0];
  }

  function normalizeBreakpoint(breakpoint) {
    var value = breakpoint;

    if (value && typeof value === 'object') {
      value = value.name || value.value || value.breakpoint || value.id || '';
    }
    value = String(value || '').toLowerCase().replace(/[-_\s]/g, '');
    var devices = {
      phone: 'phone', mobile: 'phone', phonewide: 'phoneWide',
      tablet: 'tablet', tabletwide: 'tabletWide',
      widescreen: 'widescreen', ultrawide: 'ultraWide'
    };
    return Object.prototype.hasOwnProperty.call(devices, value) ? devices[value] : 'desktop';
  }

  function normalizeAttributeState(attributeState) {
    var value = attributeState;

    if (value && typeof value === 'object') {
      value = value.name || value.value || value.attributeState || value.id || '';
    }
    return String(value || '').toLowerCase().indexOf('hover') !== -1 ? 'hover' : 'normal';
  }

  function getAppUiStore() {
    var diviData = divi.data || {};
    var wpData = window.vendor && window.vendor.wp && window.vendor.wp.data || {};

    if (diviData.selectStore) return diviData.selectStore('divi/app-ui');
    if (wpData.select) return wpData.select('divi/app-ui');
    return null;
  }

  function readCurrentBreakpoint() {
    var store = getAppUiStore();
    return normalizeBreakpoint(store && store.getBreakpoint ? store.getBreakpoint() : 'desktop');
  }

  function readCurrentAttributeState() {
    var store = getAppUiStore();
    return normalizeAttributeState(store && store.getAttributeState ? store.getAttributeState() : 'normal');
  }

  function useCurrentBreakpoint() {
    var diviData = divi.data || {};
    var wpData = window.vendor && window.vendor.wp && window.vendor.wp.data || {};
    var useSelect = diviData.useSelect || wpData.useSelect;

    if (!useSelect) return 'desktop';

    return useSelect(function (select) {
      var store = null;

      if (diviData.selectStore) {
        store = diviData.selectStore('divi/app-ui');
      } else if (typeof select === 'function') {
        store = select('divi/app-ui');
      }

      return normalizeBreakpoint(store && store.getBreakpoint ? store.getBreakpoint() : 'desktop');
    }, []);
  }

  function useCurrentAttributeState() {
    var diviData = divi.data || {};
    var wpData = window.vendor && window.vendor.wp && window.vendor.wp.data || {};
    var useSelect = diviData.useSelect || wpData.useSelect;

    if (!useSelect) return 'normal';

    return useSelect(function (select) {
      var store = null;

      if (diviData.selectStore) {
        store = diviData.selectStore('divi/app-ui');
      } else if (typeof select === 'function') {
        store = select('divi/app-ui');
      }

      return normalizeAttributeState(store && store.getAttributeState ? store.getAttributeState() : 'normal');
    }, []);
  }

  function AttributeStateControl() {
    var modal = window.divi && window.divi.modal || {};
    var fieldLibrary = window.divi && window.divi.fieldLibrary || {};
    var attributeState = useCurrentAttributeState();
    var SelectComponent = fieldLibrary.Select;

    if (!modal.FieldWrapper || !SelectComponent) return null;

    function changeState(params) {
      var next = params && typeof params === 'object' && Object.prototype.hasOwnProperty.call(params, 'inputValue')
        ? params.inputValue
        : (params && typeof params === 'object' && Object.prototype.hasOwnProperty.call(params, 'value') ? params.value : params);
      next = next === 'hover' ? 'hover' : 'value';
      var data = window.divi && window.divi.data;
      var dispatch = data && data.dispatch ? data.dispatch('divi/app-ui') : null;
      if (dispatch && dispatch.setAttributeState) dispatch.setAttributeState(next);
    }

    return h(modal.FieldWrapper, { id: 'pexalvo-attribute-state', label: tr('State') },
      h(SelectComponent, {
        name: 'pexalvo-attribute-state',
        value: attributeState === 'hover' ? 'hover' : 'value',
        defaultValue: 'value',
        options: {
          value: { label: tr('Normal') },
          hover: { label: tr('Hover') }
        },
        searchable: false,
        displayCheckMark: true,
        onChange: changeState
      })
    );
  }

  function responsiveSettingKey(key, options, breakpoint) {
    breakpoint = normalizeBreakpoint(breakpoint);
    if (!options.responsive || breakpoint === 'desktop') return key;
    if (options.breakpointKeys && options.breakpointKeys[breakpoint]) return options.breakpointKeys[breakpoint];
    var suffix = breakpoint === 'phone' ? 'mobile' : breakpoint.replace(/[A-Z]/g, function (character) {
      return '_' + character.toLowerCase();
    });
    return (key === 'launcher_font_desktop' ? 'launcher_font' : key) + '_' + suffix;
  }

  function enabledResponsiveBreakpoints(select) {
    var data = window.divi && window.divi.data || {};
    var getStore = data.selectStore || select || data.select;
    var store = typeof getStore === 'function' ? getStore('divi/settings') : null;
    var enabled = store && store.getEnabledBreakpointNames ? store.getEnabledBreakpointNames() : null;
    return Array.isArray(enabled) ? enabled : ['desktop', 'tablet', 'phone'];
  }

  function useResponsiveBreakpointSignature() {
    var data = window.divi && window.divi.data || {};
    var wpData = window.vendor && window.vendor.wp && window.vendor.wp.data || {};
    var useSelect = data.useSelect || wpData.useSelect;
    return useSelect ? useSelect(function (select) {
      return enabledResponsiveBreakpoints(select).join(',');
    }, []) : enabledResponsiveBreakpoints().join(',');
  }

  function responsiveSettingValue(settings, key, options, breakpoint, enabled) {
    breakpoint = normalizeBreakpoint(breakpoint);
    if (!options.responsive || breakpoint === 'desktop') return settings[key];

    var cascade = breakpoint === 'widescreen' || breakpoint === 'ultraWide'
      ? ['ultraWide', 'widescreen']
      : ['phone', 'phoneWide', 'tablet', 'tabletWide'];
    enabled = enabled || enabledResponsiveBreakpoints();
    for (var i = cascade.indexOf(breakpoint); i < cascade.length; i++) {
      var device = cascade[i];
      if (device !== breakpoint && enabled.indexOf(device) === -1) continue;
      var value = settings[responsiveSettingKey(key, options, device)];
      if (value != null && value !== '') return value;
    }
    return settings[key];
  }

  function useResponsiveGlobalSetting(key, settingKey, options, breakpoint) {
    var responsiveState = useGlobalSetting(settingKey);
    var settings = useGlobalSettingsSnapshot();
    var enabled = useResponsiveBreakpointSignature();
    if (settingKey !== key && (responsiveState[0] == null || responsiveState[0] === '')) {
      var inherited = responsiveSettingValue(settings, key, options, breakpoint, enabled.split(','));
      return [inherited == null ? '' : String(inherited), responsiveState[1]];
    }
    return responsiveState;
  }

  function unavailableDiviControl() {
    var Description = window.divi && window.divi.modal && window.divi.modal.DescriptionText;
    return h(Description || 'p', { role: 'alert' }, tr('This control requires a compatible Divi 5 version. Update Divi and reload the Builder. Your saved value is unchanged.'));
  }

  function makeGlobalField(definition) {
    var item = definition.item;
    var key = item[0];
    var type = item[2];
    var options = item[3] || {};
    var fieldName = definition.componentName;

    function GlobalNumberField(props) {
      var breakpoint = useCurrentBreakpoint();
      breakpoint = props.pexalvoBreakpoint || breakpoint;
      var settingKey = responsiveSettingKey(key, options, breakpoint);
      var state = useResponsiveGlobalSetting(key, settingKey, options, breakpoint);
      var savedValue = state[0];
      var draftState = React.useState(savedValue);
      var draftValue = draftState[0];
      var draftRef = React.useRef(savedValue);
      var draftSettingKeyRef = React.useRef(settingKey);
      var editingRef = React.useRef(false);
      var discardRevisionRef = React.useRef(settingsDiscardRevision);
      var commitTimerRef = React.useRef(null);
      var fieldLibrary = window.divi && window.divi.fieldLibrary || {};

      React.useEffect(function () {
        if (discardRevisionRef.current !== settingsDiscardRevision) {
          discardRevisionRef.current = settingsDiscardRevision;
          if (commitTimerRef.current) window.clearTimeout(commitTimerRef.current);
          editingRef.current = false;
        }
        if (!editingRef.current) {
          draftRef.current = savedValue;
          draftSettingKeyRef.current = settingKey;
          draftState[1](savedValue);
        }
      }, [savedValue, settingKey, settingsDiscardRevision]);

      React.useEffect(function () {
        return function () {
          if (commitTimerRef.current) window.clearTimeout(commitTimerRef.current);
        };
      }, []);

      function commit(next, revision) {
        if (revision !== settingsDiscardRevision) return;
        var liveSettingKey = draftSettingKeyRef.current || responsiveSettingKey(key, options, props.pexalvoBreakpoint || readCurrentBreakpoint());
        if (commitTimerRef.current) window.clearTimeout(commitTimerRef.current);
        commitTimerRef.current = null;
        editingRef.current = false;
        setGlobalSetting(liveSettingKey, next == null ? '' : String(next));
      }

      function changeNumber(valueNew) {
        var candidate = valueNew && typeof valueNew === 'object' && Object.prototype.hasOwnProperty.call(valueNew, 'inputValue')
          ? valueNew.inputValue
          : valueNew;
        var next = candidate == null ? '' : String(candidate);
        var liveSettingKey = responsiveSettingKey(key, options, props.pexalvoBreakpoint || readCurrentBreakpoint());
        editingRef.current = true;
        draftRef.current = next;
        draftSettingKeyRef.current = liveSettingKey;
        draftState[1](next);
        setGlobalSetting(liveSettingKey, next);
        if (commitTimerRef.current) window.clearTimeout(commitTimerRef.current);
        var revision = settingsDiscardRevision;
        commitTimerRef.current = window.setTimeout(function () { commit(next, revision); }, 600);
      }

      if (fieldLibrary.NumericInput) {
        return h(fieldLibrary.NumericInput, Object.assign({}, props, {
          name: 'pexalvo-' + settingKey,
          value: draftValue,
          defaultValue: savedValue,
          allowedUnits: [''],
          defaultUnit: '',
          hasIncrementor: true,
          min: options.min,
          max: options.max,
          step: Number(options.step || 1),
          onChange: changeNumber
        }));
      }

      return unavailableDiviControl();
    }

    function GlobalField(props) {
      if (type === 'number') return h(GlobalNumberField, props);
      var breakpoint = useCurrentBreakpoint();
      var attributeState = useCurrentAttributeState();
      breakpoint = props.pexalvoBreakpoint || breakpoint;
      attributeState = props.pexalvoAttributeState || attributeState;
      var activeKey = options.hoverKey && attributeState === 'hover' ? options.hoverKey : key;
      var settingKey = responsiveSettingKey(activeKey, options, breakpoint);
      var state = useResponsiveGlobalSetting(activeKey, settingKey, options, breakpoint);
      var value = state[0];
      var fieldLibrary = window.divi && window.divi.fieldLibrary || {};
      function update(next) {
        var normalized = next == null ? '' : String(next);
        state[1](normalized);
        setGlobalSetting(settingKey, normalized);
      }
      function fieldValue(params) {
        var candidate = params;
        var depth = 0;

        while (candidate && typeof candidate === 'object' && depth < 4) {
          if (Object.prototype.hasOwnProperty.call(candidate, 'inputValue')) {
            candidate = candidate.inputValue;
          } else if (Object.prototype.hasOwnProperty.call(candidate, 'value')) {
            candidate = candidate.value;
          } else if (Object.prototype.hasOwnProperty.call(candidate, 'color')) {
            candidate = candidate.color;
          } else if (Object.prototype.hasOwnProperty.call(candidate, 'hex')) {
            candidate = candidate.hex;
          } else {
            return null;
          }
          depth += 1;
        }

        return typeof candidate === 'string' || typeof candidate === 'number'
          ? String(candidate)
          : null;
      }
      function changeFromParams(params) {
        var next = fieldValue(params);
        if (next !== null) update(next);
      }
      function normalizeHexColor(color) {
        var normalized = color == null ? '' : String(color).trim();
        if (/^[0-9a-f]{3,8}$/i.test(normalized)) normalized = '#' + normalized;
        return normalized;
      }
      function colorWithOpacity(color, opacity) {
        var normalized = normalizeHexColor(color);
        if (opacity == null || opacity === '') return normalized;

        var alpha = Number(opacity);
        if (!isFinite(alpha)) return normalized;
        if (alpha > 1) alpha = alpha / 100;
        alpha = Math.max(0, Math.min(1, alpha));

        var hexMatch = normalized.match(/^#([0-9a-f]{3}|[0-9a-f]{6})$/i);
        if (hexMatch) {
          var hex = hexMatch[1];
          if (hex.length === 3) hex = hex.replace(/(.)/g, '$1$1');
          return 'rgba(' + parseInt(hex.slice(0, 2), 16) + ','
            + parseInt(hex.slice(2, 4), 16) + ','
            + parseInt(hex.slice(4, 6), 16) + ',' + alpha + ')';
        }

        var rgbMatch = normalized.match(/^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})(?:\s*,\s*[\d.]+)?\s*\)$/i);
        if (rgbMatch) {
          return 'rgba(' + rgbMatch[1] + ',' + rgbMatch[2] + ',' + rgbMatch[3] + ',' + alpha + ')';
        }
        return normalized;
      }
      function colorFieldValue(params, secondary) {
        if (params && params.target && typeof params.target.value !== 'undefined') {
          return normalizeHexColor(params.target.value);
        }

        if (typeof params === 'string' || typeof params === 'number') {
          if (String(params).indexOf('pexalvo-') === 0 && typeof secondary !== 'undefined') {
            return colorFieldValue(secondary);
          }
          return colorWithOpacity(params, typeof secondary === 'number' ? secondary : null);
        }

        if (!params || typeof params !== 'object') return null;

        var opacity = Object.prototype.hasOwnProperty.call(params, 'opacity') ? params.opacity
          : (Object.prototype.hasOwnProperty.call(params, 'alpha') ? params.alpha
            : (Object.prototype.hasOwnProperty.call(params, 'a') ? params.a : null));
        var candidate = Object.prototype.hasOwnProperty.call(params, 'inputValue') ? params.inputValue
          : (Object.prototype.hasOwnProperty.call(params, 'value') ? params.value
            : (Object.prototype.hasOwnProperty.call(params, 'color') ? params.color
              : (Object.prototype.hasOwnProperty.call(params, 'hex') ? params.hex : null)));

        if (candidate && typeof candidate === 'object') {
          var nested = colorFieldValue(candidate);
          return nested === null ? null : colorWithOpacity(nested, opacity);
        }
        if (candidate !== null && typeof candidate !== 'undefined') {
          return colorWithOpacity(candidate, opacity);
        }

        var liveBreakpoint = readCurrentBreakpoint();
        if (Object.prototype.hasOwnProperty.call(params, liveBreakpoint)) {
          return colorFieldValue(params[liveBreakpoint]);
        }
        if (Object.prototype.hasOwnProperty.call(params, 'desktop')) {
          return colorFieldValue(params.desktop);
        }

        if (Array.isArray(params) && params.length) {
          return colorWithOpacity(params[0], params.length > 1 ? params[1] : null);
        }
        return null;
      }
      function changeColor(params, secondary) {
        var next = colorFieldValue(params, secondary);
        if (next !== null) update(next);
      }
      var baseProps = Object.assign({}, props, {
        name: 'pexalvo-' + settingKey, value: value, defaultValue: value
      });
      if (type === 'toggle') {
        var toggleComponent = fieldLibrary.getFieldComponent ? fieldLibrary.getFieldComponent('divi/toggle') : null;
        toggleComponent = toggleComponent || fieldLibrary.ToggleContainer || fieldLibrary.Toggle;
        if (toggleComponent) {
          var diviToggleValue = value === 'yes' ? 'on' : 'off';
          return h(toggleComponent, Object.assign({}, props, {
            name: 'pexalvo-' + settingKey,
            value: diviToggleValue,
            defaultValue: diviToggleValue,
            options: { off: 'off', on: 'on' },
            onChange: function (params) {
              if (params && typeof params === 'object' && Object.prototype.hasOwnProperty.call(params, 'inputValue')) {
                setGlobalSetting(settingKey, params.inputValue === 'on' ? 'yes' : 'no');
              }
            }
          }));
        }
      }
      if (type === 'select' && fieldLibrary.Select) {
        var selectOptions = {};
        (options.options || []).forEach(function (choice) { selectOptions[choice[0]] = { label: tr(choice[1]) }; });
        return h(fieldLibrary.Select, Object.assign({}, baseProps, {
          options: selectOptions, searchable: false, displayCheckMark: true, onChange: changeFromParams
        }));
      }
      if (type === 'font' && fieldLibrary.SelectFontContainer) {
        return h(fieldLibrary.SelectFontContainer, Object.assign({}, baseProps, {
          defaultValue: value || 'Default', value: value || 'Default', onChange: changeFromParams
        }));
      }
      if (type === 'color') {
        var standardColorComponent = fieldLibrary.getFieldComponent
          ? fieldLibrary.getFieldComponent('divi/color-picker')
          : null;
        if (standardColorComponent) {
          return h(standardColorComponent, Object.assign({}, props, {
            name: 'pexalvo-' + settingKey,
            value: value,
            defaultValue: value,
            currentWindow: window,
            onChange: changeColor,
            onChangeCallback: changeColor
          }));
        }
        if (fieldLibrary.ColorPicker) {
          return h(fieldLibrary.ColorPicker, Object.assign({}, baseProps, {
            currentWindow: window,
            onChange: changeColor
          }));
        }
      }
      if (type === 'text' && fieldLibrary.Text) return h(fieldLibrary.Text, Object.assign({}, baseProps, { onChange: changeFromParams }));
      return unavailableDiviControl();
    }
    GlobalField.fieldName = fieldName;
    return GlobalField;
  }

  var settingsModalName = 'pexalvo/woo-side-cart-settings';
  var settingsModalActiveTab = 'content';

  function WooSideCartSettingsModal(props) {
    var modal = window.divi && window.divi.modal || {};
    var useSelect = window.divi && window.divi.data && window.divi.data.useSelect;
    var modalGroup = useSelect ? useSelect(function (select) {
      var current = select('divi/modal-library').getModal(settingsModalName);
      return current && current.group ? current.group : {};
    }, []) : {};
    var activeTabState = React.useState(settingsModalActiveTab);
    var activeTab = activeTabState[0];
    var saveStatusState = React.useState(saveStatus);
    var currentSaveStatus = saveStatusState[0];
    React.useEffect(function () {
      saveStatusListeners.push(saveStatusState[1]);
      saveStatusState[1](saveStatus);
      return function () {
        saveStatusListeners = saveStatusListeners.filter(function (listener) { return listener !== saveStatusState[1]; });
      };
    }, []);
    var settings = useGlobalSettingsSnapshot();
    var breakpoint = useCurrentBreakpoint();
    var responsiveBreakpoints = useResponsiveBreakpointSignature();
    var attributeState = useCurrentAttributeState();
    var globalColors = useActiveGlobalColors();
    React.useEffect(function () {
      syncBuilderPreviewStyles(settings, breakpoint, globalColors);
      syncResponsiveStructure(settings, breakpoint);
    }, [settings, breakpoint, responsiveBreakpoints, attributeState, globalColors]);
    var config = getConfig();
    var canEdit = config.canEdit !== false;

    function discardChanges() {
      discardGlobalSettings();
    }

    function saveChanges() {
      return flushSettings().then(function () {
        setSaveStatus(tr('Settings saved.'));
      }).catch(function () {
        // flushSettings preserves the pending values and publishes the error.
      });
    }

    var footerButtons = canEdit ? [
      { name: 'pexalvo-discard', label: tr('Discard changes'), onClick: discardChanges },
      { name: 'pexalvo-save', label: tr('Save changes'), buttonColor: 'primary', onClick: saveChanges }
    ] : [];

    return h(modal.WrapperContainer, {
      dimension: null,
      offset: null,
      snappable: true,
      expandable: true,
      draggable: true,
      resizable: true,
      centered: false,
      modalName: settingsModalName,
      modalActiveTab: 'pexalvo-settings-panel',
      modalGroup: modalGroup,
      bodySiblingHeight: props.bodySiblingHeight
    },
      h(modal.Header, { name: tr('Pexalvo Side Cart') }),
      h(modal.Tabs, null,
        h(modal.Tab, { active: activeTab === 'content', onClick: function () { settingsModalActiveTab = 'content'; activeTabState[1]('content'); } }, tr('Content')),
        h(modal.Tab, { active: activeTab === 'design', onClick: function () { settingsModalActiveTab = 'design'; activeTabState[1]('design'); } }, tr('Design'))
      ),
      h(modal.BodyContainer, null,
        h(modal.PanelContainer, { id: 'pexalvo-settings-panel', opened: true },
          !canEdit && modal.DescriptionText ? h(modal.DescriptionText, null, tr('You cannot modify these settings.')) : null,
          currentSaveStatus && modal.DescriptionText ? h(modal.DescriptionText, { role: 'status', 'aria-live': 'polite' }, currentSaveStatus) : null,
          activeTab === 'design' ? h(AttributeStateControl) : null,
          allGroups.filter(function (group) { return group.panel === activeTab; }).map(function (group) {
            return h(modal.GroupContainer, { id: group.slug, title: tr(group.label), key: group.slug },
              group.fields.map(function (item) {
                var definition = allFields.filter(function (candidate) { return candidate.item === item; })[0];
                var FieldComponent = definition && definition.component;
                var ModuleFieldContainer = window.divi && window.divi.module && window.divi.module.FieldContainer;
                var fieldOptions = item[3] || {};
                if (!FieldComponent) return null;
                if (ModuleFieldContainer) {
                  return h(ModuleFieldContainer, {
                    id: 'pexalvo-' + item[0],
                    key: item[0],
                    attrName: 'pexalvo_' + item[0] + '.innerContent',
                    label: tr(item[1]),
                    filterComponentProps: fieldContextProps,
                    visible: true,
                    features: {
                      responsive: !!fieldOptions.responsive,
                      hover: !!fieldOptions.hoverKey,
                      sticky: false,
                      dynamicContent: false
                    },
                    component: { name: definition.componentName, props: { name: 'pexalvo-' + item[0] } }
                  });
                }
                return h(modal.FieldWrapper, { label: tr(item[1]), key: item[0] },
                  h(FieldComponent, { name: 'pexalvo-' + item[0] })
                );
              })
            );
          })
        )
      ),
      canEdit && modal.Footer ? h(modal.Footer, { buttons: footerButtons }) : null
    );
  }

  addFilter('divi.modalLibrary.modalMapping', 'pexalvo.wooSideCartSettingsModal', function (modals) {
    modals.PEXALVOWooSideCartSettings = {
      name: settingsModalName,
      label: tr('Pexalvo Side Cart'),
      type: 'multiInstanceModal',
      component: WooSideCartSettingsModal
    };
    return modals;
  });

  addAction('divi.moduleLibrary.registerModuleLibraryStore.after', 'pexalvo.wooSideCartFields', function () {
    var fieldLibrary = window.divi && window.divi.fieldLibrary;
    var registerFieldComponent = fieldLibrary && fieldLibrary.registerFieldComponent;
    if (!registerFieldComponent) return;
    allFields.forEach(function (definition) {
      definition.component = definition.component || makeGlobalField(definition);
      registerFieldComponent({ name: definition.componentName, component: definition.component });
    });
  }, 5);

  var cartIcon = {
    name: 'pexalvo/module-woo-side-cart', viewBox: '0 0 16 16',
    component: function () { return h('path', { d: 'M3 3.25a.75.75 0 0 1 .75-.75h.62c.36 0 .67.25.74.6l.13.65h7.51a.75.75 0 0 1 .72.96l-1.25 4.25a.75.75 0 0 1-.72.54H6.35l.15.75h5.25a.75.75 0 0 1 0 1.5H5.88a.75.75 0 0 1-.74-.6L3.76 4H3.75A.75.75 0 0 1 3 3.25Zm3.25 9.25a1 1 0 1 0 0 2 1 1 0 0 0 0-2Zm5 0a1 1 0 1 0 0 2 1 1 0 0 0 0-2Z' }); }
  };

  addFilter('divi.iconLibrary.icon.map', 'pexalvo.wooSideCartIcon', function (icons) {
    var next = Object.assign({}, icons); next[cartIcon.name] = cartIcon; return next;
  });

  function ModuleStyles(props) {
    return h(StyleContainer, { mode: props.mode, state: props.state, noStyleTag: props.noStyleTag },
      props.elements.style({ attrName: 'module', styleProps: { disabledOn: { disabledModuleVisibility: props.settings && props.settings.disabledModuleVisibility } } })
    );
  }
  function ModuleScriptData(props) { return h(React.Fragment, null, props.elements.scriptData({ attrName: 'module' })); }
  function moduleClassnames(props) { props.classnamesInstance.add(elementClassnames({ attrs: (props.attrs.module && props.attrs.module.decoration) || {} })); }

  function previewDocuments() {
    var documents = [];
    var visited = [];
    var rootWindow = window;

    try {
      while (rootWindow.parent && rootWindow.parent !== rootWindow && rootWindow.parent.document) {
        rootWindow = rootWindow.parent;
      }
    } catch (error) {
      rootWindow = window;
    }

    function visit(currentWindow) {
      if (!currentWindow || visited.indexOf(currentWindow) !== -1) return;
      visited.push(currentWindow);
      try {
        if (currentWindow.document) {
          documents.push(currentWindow.document);
          Array.prototype.forEach.call(currentWindow.document.querySelectorAll('iframe'), function (frame) {
            try { visit(frame.contentWindow); } catch (error) { /* Same-origin frames only. */ }
          });
        }
      } catch (error) { /* Same-origin documents only. */ }
    }

    visit(rootWindow);
    return documents;
  }

  var floatingSettingsBridgeDocuments = [];
  var currentBuilderCartState = { count: '', total: '' };
  var builderCartStateListeners = [];

  function visibleModuleSettingsTarget() {
    var fallback = null;

    previewDocuments().some(function (document) {
      var modules = document.querySelectorAll('.pexalvo_divi_woo_side_cart');

      return Array.prototype.some.call(modules, function (module) {
        if (!fallback) fallback = module;
        if (!module.getClientRects || module.getClientRects().length) {
          fallback = module;
          return true;
        }
        return false;
      });
    });

    return fallback;
  }

  function openVisibleModuleSettings() {
    var module = visibleModuleSettingsTarget();
    var data = window.divi && window.divi.data;
    var moduleId = module && module.getAttribute('data-id');
    if (!moduleId || !data || !data.select || !data.dispatch) return false;
    var editStore = data.select('divi/edit-post');
    var settingsStore = data.select('divi/settings');
    var modalStore = data.dispatch('divi/modal-library');
    if (!editStore || !editStore.getModuleName || editStore.getModuleName(moduleId) !== 'pexalvo/woo-side-cart') return false;
    if (editStore.isModuleLocked && editStore.isModuleLocked(moduleId)) return false;
    if (settingsStore && settingsStore.checkRolePermission &&
        (!settingsStore.checkRolePermission('edit_module') || !settingsStore.checkRolePermission('edit_content') || !settingsStore.checkRolePermission('general_settings'))) return false;
    if (!modalStore || !modalStore.open) return false;
    refreshGlobalSettings();
    modalStore.open({ name: 'divi/module', owner: moduleId });
    return true;
  }

  function openWooSideCartSettings() {
    var data = window.divi && window.divi.data;
    var modalStore = data && data.dispatch ? data.dispatch('divi/modal-library') : null;
    if (!modalStore || !modalStore.open) return false;
    refreshGlobalSettings();
    var appWindow = window.parent || window;
    var width = Math.min(400, Math.max(280, appWindow.innerWidth - 32));
    modalStore.open({
      name: settingsModalName,
      dimension: { width: width, height: Math.min(680, appWindow.innerHeight - 96) },
      offset: { left: Math.max(16, appWindow.innerWidth - width - 32), top: 64 }
    });
    return true;
  }

  function applyBuilderCartState(state) {
    if (!state) return;
    // A partial message is not an empty cart. Preserve the last valid fields.
    var hasCount = state.count != null && String(state.count).trim() !== '';
    var hasTotal = state.total != null && String(state.total).trim() !== '';
    if (!hasCount && !hasTotal) return;
    currentBuilderCartState = {
      count: hasCount ? String(state.count) : currentBuilderCartState.count,
      total: hasTotal ? String(state.total) : currentBuilderCartState.total
    };
    previewDocuments().forEach(function (document) {
      if (hasCount) Array.prototype.forEach.call(document.querySelectorAll('.pexalvo-count'), function (element) {
        element.textContent = currentBuilderCartState.count;
      });
      if (hasTotal) Array.prototype.forEach.call(document.querySelectorAll('.pexalvo-launcher-total'), function (element) {
        element.innerHTML = currentBuilderCartState.total;
      });
    });
    builderCartStateListeners.slice().forEach(function (listener) {
      listener(currentBuilderCartState);
    });
  }

  function requestBuilderCartState() {
    try {
      window.top.postMessage({ type: 'pexalvo:request-cart-state' }, window.location.origin);
    } catch (error) { /* Same-origin Divi top window only. */ }
  }

  function useBuilderCartState() {
    var state = React.useState(currentBuilderCartState);
    React.useEffect(function () {
      function listener(next) { state[1](Object.assign({}, next)); }
      builderCartStateListeners.push(listener);
      requestBuilderCartState();
      return function () {
        builderCartStateListeners = builderCartStateListeners.filter(function (current) { return current !== listener; });
      };
    }, []);
    return state[0];
  }

  function syncBuilderCartFromCanvas() {
    var documents = previewDocuments();
    var canvas = documents.filter(function (document) {
      return document.defaultView === document.defaultView.top;
    })[0];
    var count = canvas && canvas.querySelector('#pexalvo-root .pexalvo-count');
    var total = canvas && canvas.querySelector('#pexalvo-root .pexalvo-launcher-total');

    if (count || total) applyBuilderCartState({
      count: count ? count.textContent : '',
      total: total ? total.innerHTML : ''
    });
  }

  function openModuleSettingsFromFloatingButton(event) {
    var source = event.target && event.target.closest ? event.target.closest('.pexalvo-floating') : null;
    if (!source) return;

    var module = visibleModuleSettingsTarget();
    if (module && module.contains(source)) return;

    event.preventDefault();
    event.stopPropagation();
    if (event.stopImmediatePropagation) event.stopImmediatePropagation();

    if (!openVisibleModuleSettings()) openWooSideCartSettings();
  }

  window.addEventListener('message', function (event) {
    if (event.origin !== window.location.origin || !event.data) return;

    var knownPreview = previewDocuments().some(function (document) {
      return document.defaultView === event.source;
    });
    if (!knownPreview) return;
    if (event.data.type === 'pexalvo:open-module-settings' && !openVisibleModuleSettings()) openWooSideCartSettings();
    if (event.data.type === 'pexalvo:sync-cart') applyBuilderCartState(event.data);
  });

  window.setTimeout(syncBuilderCartFromCanvas, 0);
  window.setTimeout(requestBuilderCartState, 0);

  function bindFloatingSettingsBridge() {
    previewDocuments().forEach(function (document) {
      if (floatingSettingsBridgeDocuments.indexOf(document) !== -1) return;
      document.addEventListener('click', openModuleSettingsFromFloatingButton, true);
      floatingSettingsBridgeDocuments.push(document);
    });
  }

  function builderFontFamily(value) {
    var family = String(value || '').split('|')[0].trim();
    if (!family || family === 'Default') return 'inherit';
    return '"' + family.replace(/["\\]/g, '') + '"';
  }

  function readActiveGlobalColors(select) {
    var data = window.divi && window.divi.data || {};
    var wpData = window.vendor && window.vendor.wp && window.vendor.wp.data || {};
    var store = typeof select === 'function' ? select('divi/global-data')
      : (data.selectStore ? data.selectStore('divi/global-data')
        : (data.select ? data.select('divi/global-data')
          : (wpData.select ? wpData.select('divi/global-data') : null)));
    return store && store.getActiveGlobalColorsMap ? store.getActiveGlobalColorsMap() : null;
  }

  function useActiveGlobalColors() {
    var data = window.divi && window.divi.data || {};
    var wpData = window.vendor && window.vendor.wp && window.vendor.wp.data || {};
    var useSelect = data.useSelect || wpData.useSelect;
    return useSelect ? useSelect(function (select) { return readActiveGlobalColors(select); }, []) : readActiveGlobalColors();
  }

  function resolveBuilderColor(value, fallback, globalColors) {
    var color = value == null || value === '' ? fallback : String(value);
    var resolver = window.divi && window.divi.globalData && window.divi.globalData.resolveGlobalColorVariable;
    if (resolver) {
      try {
        color = resolver(color, globalColors || readActiveGlobalColors() || {});
      } catch (error) {
        return fallback;
      }
    }
    // An unresolved Divi reference is data, not a CSS color. Keep it in settings only.
    if (!color || color.indexOf('$variable(') !== -1 || /^gcid-/.test(color)) return fallback;
    if (window.CSS && window.CSS.supports && !window.CSS.supports('color', color)) return fallback;
    return color;
  }

  function syncBuilderPreviewStyles(settings, breakpoint, globalColors) {
    globalColors = globalColors || readActiveGlobalColors();
    function color(key, fallback) {
      return resolveBuilderColor(responsiveSettingValue(settings, key, { responsive: true }, breakpoint), fallback, globalColors);
    }
    var isHoverPreview = readCurrentAttributeState() === 'hover';
    var width = responsiveSettingValue(settings, 'width', { responsive: true }, breakpoint) || '620';
    var accent = color('accent_color', '#111111');
    var launcherBackground = color('launcher_background', '#e50914');
    var launcherHover = color('launcher_hover', '#c90812');
    var launcherForeground = color('launcher_foreground', '#ffffff');
    var launcherBadgeBackground = color('launcher_badge_bg', '#ffffff');
    var launcherBadgeText = color('launcher_badge_text', '#e50914');
    var launcherWidth = responsiveSettingValue(settings, 'launcher_width', { responsive: true, breakpointKeys: { tablet: 'launcher_width_tablet', phone: 'launcher_width_mobile' } }, breakpoint) || '158';
    var launcherHeight = responsiveSettingValue(settings, 'launcher_height', { responsive: true, breakpointKeys: { tablet: 'launcher_height_tablet', phone: 'launcher_height_mobile' } }, breakpoint) || '95';
    var launcherFont = responsiveSettingValue(settings, 'launcher_font_desktop', { responsive: true, breakpointKeys: { tablet: 'launcher_font_tablet', phone: 'launcher_font_mobile' } }, breakpoint) || '16';
    var floatingBackground = color('floating_background', '#000000');
    var floatingHover = color('floating_hover', '#1a1a1a');
    var floatingForeground = color('floating_foreground', '#ffffff');
    var floatingBadgeBackground = color('floating_badge_bg', '#ffffff');
    var floatingBadgeText = color('floating_badge_text', '#111111');
    var floatingSize = responsiveSettingValue(settings, 'floating_size', { responsive: true }, breakpoint) || '74';
    var floatingIconSize = responsiveSettingValue(settings, 'floating_icon_size', { responsive: true }, breakpoint) || '25';
    var crossBorder = color('cross_border_color', '#111111');
    var crossDot = color('cross_dot_color', '#d1d5db');
    var crossDotActive = color('cross_dot_active_color', '#111111');
    var couponSuccessBackground = color('coupon_notice_success_bg', '#effaf2');
    var couponSuccessText = color('coupon_notice_success_text', '#166534');
    var couponErrorBackground = color('coupon_notice_error_bg', '#fff0f0');
    var couponErrorText = color('coupon_notice_error_text', '#991b1b');
    var couponFontSize = responsiveSettingValue(settings, 'coupon_notice_font_size', { responsive: true }, breakpoint) || '16';
    var variables = {
      '--pexalvo-width': width + 'px',
      '--pexalvo-accent': accent,
      '--pexalvo-empty-icon-bg': color('empty_icon_bg', '#f5f5f5'),
      '--pexalvo-empty-icon-color': color('empty_icon_color', '#111111'),
      '--pexalvo-launcher-bg': isHoverPreview ? launcherHover : launcherBackground,
      '--pexalvo-launcher-hover': launcherHover,
      '--pexalvo-launcher-fg': launcherForeground,
      '--pexalvo-badge-bg': launcherBadgeBackground,
      '--pexalvo-badge-text': launcherBadgeText,
      '--pexalvo-launcher-width': launcherWidth + 'px',
      '--pexalvo-launcher-height': launcherHeight + 'px',
      '--pexalvo-launcher-font': launcherFont + 'px',
      '--pexalvo-floating-bg': isHoverPreview ? floatingHover : floatingBackground,
      '--pexalvo-floating-hover': floatingHover,
      '--pexalvo-floating-fg': floatingForeground,
      '--pexalvo-floating-badge-bg': floatingBadgeBackground,
      '--pexalvo-floating-badge-text': floatingBadgeText,
      '--pexalvo-floating-size': floatingSize + 'px',
      '--pexalvo-floating-icon-size': floatingIconSize + 'px',
      '--pexalvo-cross-border': crossBorder,
      '--pexalvo-cross-dot': crossDot,
      '--pexalvo-cross-dot-active': crossDotActive,
      '--pexalvo-coupon-success-bg': couponSuccessBackground,
      '--pexalvo-coupon-success-text': couponSuccessText,
      '--pexalvo-coupon-error-bg': couponErrorBackground,
      '--pexalvo-coupon-error-text': couponErrorText,
      '--pexalvo-coupon-font-family': builderFontFamily(settings.coupon_notice_font),
      '--pexalvo-coupon-font-size': couponFontSize + 'px'
    };

    previewDocuments().forEach(function (document) {
      if (!document.documentElement || !document.documentElement.style) return;
      Object.keys(variables).forEach(function (name) {
        document.documentElement.style.setProperty(name, variables[name]);
      });
    });
  }

  function iconPath(icon) {
    var paths = {
      cart: 'M2.5 4.5h4l2.6 15.2h15.2l3.2-10.4H8.1M12 26a2 2 0 1 1-4 0 2 2 0 0 1 4 0Zm14 0a2 2 0 1 1-4 0 2 2 0 0 1 4 0Z',
      bag: 'M7 11h18l-1.4 17H8.4L7 11Zm5 1V8a4 4 0 0 1 8 0v4',
      basket: 'M4 13h24l-3 15H7L4 13Zm7-8-4 9m14-9 4 9M10 18v5m6-5v5m6-5v5'
    };
    return paths[icon] || paths.cart;
  }

  function syncPreviewIcons(document, selector, device, icon) {
    Array.prototype.forEach.call(document.querySelectorAll(selector), function (container) {
      var active = container.querySelector('.pexalvo-device-icon-' + device) || container.querySelector('.pexalvo-device-icon-desktop');
      Array.prototype.forEach.call(container.querySelectorAll('.pexalvo-device-icon'), function (wrapper) {
        wrapper.toggleAttribute('data-pexalvo-preview-active', wrapper === active);
        var path = wrapper.querySelector('path');
        if (path) path.setAttribute('d', iconPath(icon));
      });
    });
  }

  function syncResponsiveStructure(settings, breakpoint) {
    var position = responsiveSettingValue(settings, 'position', { responsive: true }, breakpoint) || 'right';
    var device = normalizeBreakpoint(breakpoint);
    var deviceClass = device === 'phone' ? 'mobile' : device.replace(/[A-Z]/g, function (character) {
      return '-' + character.toLowerCase();
    });
    var icon = responsiveSettingValue(settings, 'launcher_icon', { responsive: true }, breakpoint);

    previewDocuments().forEach(function (document) {
      if (document.documentElement) document.documentElement.setAttribute('data-pexalvo-preview-device', deviceClass);
      syncPreviewIcons(document, '.pexalvo-shortcode-launcher .pexalvo-launcher-icon, .pexalvo-floating-icon, .pexalvo-header .pexalvo-bag, .pexalvo-empty-icon', deviceClass, icon);
      Array.prototype.forEach.call(document.querySelectorAll('#pexalvo-root'), function (root) {
        root.classList.toggle('pexalvo-left', settings.position === 'left');
        root.classList.toggle('pexalvo-right', settings.position !== 'left');
        root.setAttribute('data-pexalvo-preview-position', position);
        ['tablet', 'phone'].forEach(function (device) {
          root.setAttribute('data-pexalvo-position-' + (device === 'phone' ? 'mobile' : device),
            responsiveSettingValue(settings, 'position', { responsive: true }, device) || 'right');
        });
      });
    });
  }

  function WooSideCartEdit(props) {
    var settings = useGlobalSettingsSnapshot();
    var cartState = useBuilderCartState();
    var breakpoint = useCurrentBreakpoint();
    var responsiveBreakpoints = useResponsiveBreakpointSignature();
    var attributeState = useCurrentAttributeState();
    var globalColors = useActiveGlobalColors();
    function color(key, fallback) {
      return resolveBuilderColor(responsiveSettingValue(settings, key, { responsive: true }, breakpoint), fallback, globalColors);
    }
    var launcherBackground = color('launcher_background', '#e50914');
    var launcherHover = color('launcher_hover', '#c90812');
    var launcherForeground = color('launcher_foreground', '#ffffff');
    var launcherBadgeBackground = color('launcher_badge_bg', '#ffffff');
    var launcherBadgeText = color('launcher_badge_text', '#e50914');
    var launcherWidth = responsiveSettingValue(settings, 'launcher_width', { responsive: true, breakpointKeys: { tablet: 'launcher_width_tablet', phone: 'launcher_width_mobile' } }, breakpoint) || '158';
    var launcherHeight = responsiveSettingValue(settings, 'launcher_height', { responsive: true, breakpointKeys: { tablet: 'launcher_height_tablet', phone: 'launcher_height_mobile' } }, breakpoint) || '95';
    var launcherFont = responsiveSettingValue(settings, 'launcher_font_desktop', { responsive: true, breakpointKeys: { tablet: 'launcher_font_tablet', phone: 'launcher_font_mobile' } }, breakpoint) || '16';
    var launcherIcon = responsiveSettingValue(settings, 'launcher_icon', { responsive: true }, breakpoint) || 'cart';
    React.useEffect(function () {
      bindFloatingSettingsBridge();
      syncBuilderPreviewStyles(settings, breakpoint, globalColors);
      syncResponsiveStructure(settings, breakpoint);
    }, [settings, breakpoint, responsiveBreakpoints, attributeState, globalColors]);
    var buttonStyle = {
      '--pexalvo-launcher-bg': attributeState === 'hover' ? launcherHover : launcherBackground,
      '--pexalvo-launcher-hover': launcherHover,
      '--pexalvo-launcher-fg': launcherForeground,
      '--pexalvo-badge-bg': launcherBadgeBackground,
      '--pexalvo-badge-text': launcherBadgeText,
      '--pexalvo-launcher-width': launcherWidth + 'px',
      '--pexalvo-launcher-height': launcherHeight + 'px',
      '--pexalvo-launcher-font': launcherFont + 'px'
    };
    return h(ModuleContainer, {
      attrs: props.attrs, elements: props.elements, id: props.id, moduleClassName: 'pexalvo_divi_woo_side_cart', name: props.name,
      scriptDataComponent: ModuleScriptData, stylesComponent: ModuleStyles, classnamesFunction: moduleClassnames
    }, props.elements.styleComponents({ attrName: 'module' }),
    h('div', { className: 'et_pb_module_inner' },
      h('button', { type: 'button', className: 'pexalvo-shortcode-launcher', style: buttonStyle, 'aria-label': 'Pexalvo Side Cart' },
        h('span', { className: 'pexalvo-launcher-icon' },
          h('svg', { viewBox: '0 0 32 32', 'aria-hidden': 'true' }, h('path', { d: iconPath(launcherIcon) })),
          h('span', { className: 'pexalvo-count' }, cartState.count || '0')
        ), h('span', { className: 'pexalvo-launcher-total', dangerouslySetInnerHTML: { __html: cartState.total || '0.00' } })
      )
    ));
  }

  var wooSideCart = {
    metadata: metadata,
    renderers: { edit: WooSideCartEdit },
    placeholderContent: { module: { meta: { adminLabel: { desktop: { value: 'Pexalvo Side Cart' } } } } }
  };

  addAction('divi.moduleLibrary.registerModuleLibraryStore.after', 'pexalvo.wooSideCart', function () {
    // Settings may hydrate after the script is evaluated but before registration.
    allGroups.forEach(function (group) {
      metadata.settings.groups[group.slug].component.props.groupLabel = tr(group.label);
      group.fields.forEach(function (item) {
        metadata.attributes['pexalvo_' + item[0]].settings.innerContent.item.label = tr(item[1]);
      });
    });
    registerModule(wooSideCart.metadata, wooSideCart);
  });
}(window, (window.vendor && window.vendor.React) || window.React));
