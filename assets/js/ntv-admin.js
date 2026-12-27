/**
 * Nativly - Admin Dashboard Controller, Live Mockup Preview & Icon Picker
 * Author: Arsalan Jabarzare
 */

(function ($) {
  'use strict';

  const data = window.ntvAdminData || {};
  let currentTargetRow = null;
  let lastActiveColorPicker = null;

  /**
   * Helper: Hex to RGBA
   */
  function hexToRgba(hex, opacityPercent) {
    if (!hex) return 'rgba(255, 255, 255, 1)';
    let c = hex.replace('#', '');
    if (c.length === 3) {
      c = c[0] + c[0] + c[1] + c[1] + c[2] + c[2];
    }
    const num = parseInt(c, 16);
    const r = (num >> 16) & 255;
    const g = (num >> 8) & 255;
    const b = num & 255;
    const a = (parseFloat(opacityPercent) / 100).toFixed(2);
    const cleanAlpha = parseFloat(a);
    return `rgba(${r}, ${g}, ${b}, ${cleanAlpha})`;
  }

  /**
   * Helper: RGBA to Hex and Opacity
   */
  function rgbaToHexAndOpacity(rgbaStr, defaultHex, defaultOpacity) {
    const fallbackHex = defaultHex || '#FFFFFF';
    const fallbackOp = typeof defaultOpacity === 'number' ? defaultOpacity : 100;
    if (!rgbaStr) return { hex: fallbackHex, opacity: fallbackOp };

    const trimmed = String(rgbaStr).trim();
    const match = trimmed.match(/rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})(?:\s*,\s*([0-9.]+))?\s*\)/i);
    if (match) {
      const r = Math.min(255, Math.max(0, parseInt(match[1], 10)));
      const g = Math.min(255, Math.max(0, parseInt(match[2], 10)));
      const b = Math.min(255, Math.max(0, parseInt(match[3], 10)));
      const a = typeof match[4] !== 'undefined' ? parseFloat(match[4]) : 1;
      const hex = '#' + ((1 << 24) + (r << 16) + (g << 8) + b).toString(16).slice(1).toUpperCase();
      const opacity = Math.round(a * 100);
      return { hex: hex, opacity: Math.max(0, Math.min(100, opacity)) };
    }
    if (/^#([a-f0-9]{3})$/i.test(trimmed)) {
      const s = trimmed.slice(1).toUpperCase();
      return { hex: '#' + s[0] + s[0] + s[1] + s[1] + s[2] + s[2], opacity: 100 };
    }
    if (/^#([a-f0-9]{6})$/i.test(trimmed)) {
      return { hex: trimmed.toUpperCase(), opacity: 100 };
    }
    return { hex: fallbackHex, opacity: fallbackOp };
  }

  /**
   * Helper: Safely extract SVG string from localized icon catalog
   */
  function getIconSvg(iconKey) {
    if (!iconKey) return '';

    // Check in iconSvgs object
    if (data.iconSvgs && data.iconSvgs[iconKey]) {
      const item = data.iconSvgs[iconKey];
      if (typeof item === 'string') return item;
      if (item && item.svg) return item.svg;
    }

    // Check in icons object
    if (data.icons && data.icons[iconKey]) {
      const item = data.icons[iconKey];
      if (typeof item === 'string') return item;
      if (item && item.svg) return item.svg;
    }

    return '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle></svg>';
  }

  /**
   * Helper: Get localized label for an icon
   */
  function getIconLabel(iconKey) {
    if (!iconKey) return '';
    if (data.iconSvgs && data.iconSvgs[iconKey] && data.iconSvgs[iconKey].label) {
      return data.iconSvgs[iconKey].label;
    }
    if (data.icons && data.icons[iconKey] && data.icons[iconKey].label) {
      return data.icons[iconKey].label;
    }
    return iconKey;
  }

  $(document).ready(function () {
    initTabs();
    initAdminLangToggle();
    initMultilingualControls();
    initAppTopBarControls();
    initColorPickers();
    initSliders();
    initTypographyControl();
    initPresets();
    initSortableRepeater();
    initBubbleMenuRepeater();
    initNavbarWidthControl();
    initIconPicker();
    initMediaUploader();
    initAjaxPurge();
    initAjaxReset();
    initThemeHeaderHidingToggle();
    initDiagnosticsHelp();
    initFormSubmission();
    initPwaCustomStyles();

    // Initial Live Preview Build
    updateLivePreview();
  });

  /**
   * Bilingual Admin Panel UI Language Toggle (FA | EN) saved in user meta `ntv_admin_ui_lang`
   */
  function initAdminLangToggle() {
    $(document).on('click', '.ntv-admin-lang-btn', function (e) {
      e.preventDefault();
      const btn = $(this);
      const targetLang = btn.data('admin-lang');
      if (!targetLang || btn.hasClass('is-active')) {
        return;
      }

      btn.prop('disabled', true);
      $.post(data.ajaxUrl, {
        action: 'ntv_set_admin_lang',
        nonce: data.nonce,
        lang: targetLang
      }).always(function () {
        window.location.reload();
      });
    });
  }

  /**
   * Helper: Retrieve the currently visible Menu Items repeater container (single or active language tab)
   */
  function getActiveMenuItemsList() {
    const activeLangList = $('.ntv-lang-repeater-pane.is-active .ntv-lang-items-list');
    if (activeLangList.length) {
      return activeLangList.first();
    }
    return $('#ntv-menu-items-list');
  }

  /**
   * Helper: Build HTML for a single menu item row with dynamic field prefix
   */
  function buildMenuItemRowHtml(index, item, fieldPrefix) {
    const prefix = fieldPrefix || 'ntv_settings[menu_items]';
    const nameBase = `${prefix}[${index}]`;
    const iconKey = (item && item.icon) ? item.icon : 'compass';
    const iconType = (item && item.icon_type === 'custom') ? 'custom' : 'lucide';
    const customSvg = (item && item.custom_svg) ? item.custom_svg : '';
    const title = (item && item.title) ? item.title : '';
    const url = (item && item.url) ? item.url : '';
    const badgeType = (item && item.badge_type) ? item.badge_type : 'none';
    const badgeText = (item && item.badge_text) ? item.badge_text : '';
    const visibility = (item && item.visibility) ? item.visibility : 'all';
    const itemId = (item && item.id) ? item.id : `item_${Date.now()}_${index}`;
    const iconSvg = renderItemIcon(iconType, iconKey, customSvg);
    const escAttr = function (v) {
      return String(v || '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    };

    return `
      <div class="ntv-menu-item-row" data-index="${index}">
        <div class="ntv-row-drag-handle" title="جابجایی آیتم"><span class="dashicons dashicons-menu"></span></div>
        <div class="ntv-row-preview-icon">
          <button type="button" class="ntv-row-icon-trigger" title="${data.i18n && data.i18n.selectIcon ? data.i18n.selectIcon : 'انتخاب آیکون'}">
            <span class="ntv-row-current-icon">${iconSvg}</span>
          </button>
          <input type="hidden" name="${nameBase}[icon]" class="ntv-item-icon-input" value="${escAttr(iconKey)}">
          <input type="hidden" name="${nameBase}[icon_type]" class="ntv-item-icon-type-input" value="${escAttr(iconType)}">
          <input type="hidden" name="${nameBase}[custom_svg]" class="ntv-item-custom-svg-input" value="${escAttr(customSvg)}">
          <input type="hidden" name="${nameBase}[id]" value="${escAttr(itemId)}">
        </div>
        <div class="ntv-row-fields">
          <div class="ntv-row-main-inputs">
            <input type="text" name="${nameBase}[title]" class="ntv-item-title-input regular-text" value="${escAttr(title)}" placeholder="عنوان آیتم (مثلاً: فروشگاه)" required>
            <input type="url" name="${nameBase}[url]" class="ntv-item-url-input regular-text" value="${escAttr(url)}" placeholder="لینک مقصد (مثلاً: /shop)" required>
          </div>
          <div class="ntv-row-options-toggle">
            <button type="button" class="ntv-toggle-options-btn"><span class="dashicons dashicons-arrow-down-alt2"></span> گزینه‌های پیشرفته (نشان، آیکون سفارشی و دسترسی)</button>
          </div>
          <div class="ntv-row-extra-options" style="display:none;">
            <div class="ntv-grid-2">
              <div class="ntv-field-group">
                <label>نوع نشان (Badge):</label>
                <select name="${nameBase}[badge_type]" class="ntv-item-badge-type-select">
                  <option value="none" ${badgeType === 'none' ? 'selected' : ''}>بدون نشان</option>
                  <option value="wc_cart_count" ${badgeType === 'wc_cart_count' ? 'selected' : ''}>تعداد سبد خرید ووکامرس (همگام زنده)</option>
                  <option value="custom" ${badgeType === 'custom' ? 'selected' : ''}>متن یا عدد سفارشی</option>
                </select>
              </div>
              <div class="ntv-field-group ntv-custom-badge-text-wrap" style="${badgeType === 'custom' ? '' : 'display:none;'}">
                <label>متن نشان:</label>
                <input type="text" name="${nameBase}[badge_text]" class="ntv-item-badge-text-input" value="${escAttr(badgeText)}" placeholder="مثال: جدید یا 5">
              </div>
            </div>
            <div class="ntv-field-group ntv-mt-2">
              <label>کد SVG سفارشی یا آدرس آیکون تصویر:</label>
              <div style="display:flex; gap:8px; align-items:flex-start;">
                <textarea name="${nameBase}[custom_svg]" class="large-text ntv-item-custom-svg-textarea" rows="2" placeholder="<svg viewBox='0 0 24 24'>...</svg> یا https://.../icon.png">${escAttr(customSvg)}</textarea>
                <button type="button" class="button button-secondary ntv-upload-custom-icon-btn" title="آپلود / انتخاب آیکون از رسانه" style="white-space:nowrap; height:42px; display:inline-flex; align-items:center; gap:6px;">
                  <span class="dashicons dashicons-admin-media"></span>
                  انتخاب رسانه
                </button>
              </div>
            </div>
            <div class="ntv-field-group ntv-mt-2">
              <label>سطح دسترسی نمایش:</label>
              <select name="${nameBase}[visibility]" class="ntv-item-visibility-select">
                <option value="all" ${visibility === 'all' ? 'selected' : ''}>نمایش برای همه کاربران</option>
                <option value="logged_in" ${visibility === 'logged_in' ? 'selected' : ''}>فقط کاربران وارد شده</option>
                <option value="guests" ${visibility === 'guests' ? 'selected' : ''}>فقط کاربران مهمان</option>
              </select>
            </div>
          </div>
        </div>
        <div class="ntv-row-actions">
          <button type="button" class="ntv-delete-item-btn" title="حذف آیتم"><span class="dashicons dashicons-trash"></span></button>
        </div>
      </div>
    `;
  }

  /**
   * Multilingual Engine Controls: Per-Language Tabs, Auto-Sync AJAX, and Switcher Options
   */
  function initMultilingualControls() {
    // Switch between per-language menu item tabs
    $(document).on('click', '.ntv-lang-tab-btn', function () {
      const lang = $(this).data('lang');
      $('.ntv-lang-tab-btn').removeClass('is-active');
      $(this).addClass('is-active');
      $('.ntv-lang-repeater-pane').removeClass('is-active').hide();
      $(`.ntv-lang-repeater-pane[data-lang="${lang}"]`).addClass('is-active').show();
      updateLivePreview();
    });

    // Auto-Sync from Primary Language AJAX button
    $(document).on('click', '.ntv-sync-lang-items-btn', function () {
      const btn = $(this);
      const targetLang = btn.data('target-lang');
      const targetPane = btn.closest('.ntv-lang-repeater-pane');
      const targetList = targetPane.find('.ntv-lang-items-list');
      const fieldPrefix = targetList.data('field-prefix') || `ntv_settings[nav_items_by_lang][${targetLang}]`;

      // Collect primary language items directly from DOM so unsaved edits are included
      const primaryList = $('#ntv-menu-items-list');
      const sourceItems = [];
      primaryList.find('.ntv-menu-item-row').each(function () {
        const row = $(this);
        sourceItems.push({
          title: row.find('.ntv-item-title-input').val() || '',
          url: row.find('.ntv-item-url-input').val() || '',
          icon: row.find('.ntv-item-icon-input').val() || 'home',
          icon_type: row.find('.ntv-item-icon-type-input').val() || 'lucide',
          custom_svg: row.find('.ntv-item-custom-svg-input').val() || row.find('.ntv-item-custom-svg-textarea').val() || '',
          badge_type: row.find('.ntv-item-badge-type-select').val() || 'none',
          badge_text: row.find('.ntv-item-badge-text-input').val() || '',
          visibility: row.find('.ntv-item-visibility-select').val() || 'all'
        });
      });

      const origHtml = btn.html();
      btn.prop('disabled', true).text((data.i18n && data.i18n.syncingLang) ? data.i18n.syncingLang : 'در حال همگام‌سازی...');

      $.post(data.ajaxUrl, {
        action: 'ntv_sync_lang_items',
        nonce: data.nonce,
        target_lang: targetLang,
        source_items: sourceItems
      }).done(function (res) {
        if (res && res.success && res.data && Array.isArray(res.data.items)) {
          let html = '';
          res.data.items.forEach(function (it, idx) {
            html += buildMenuItemRowHtml(idx, it, fieldPrefix);
          });
          targetList.html(html);
          reindexRepeater(targetList);
          updateLivePreview();
          showAjaxNotice((data.i18n && data.i18n.syncSuccess) ? data.i18n.syncSuccess : 'همگام‌سازی با موفقیت انجام شد!', 'updated');
        } else {
          showAjaxNotice((res && res.data && res.data.message) ? res.data.message : 'خطا در همگام‌سازی.', 'error');
        }
      }).fail(function () {
        showAjaxNotice((data.i18n && data.i18n.syncError) ? data.i18n.syncError : 'خطا در ارتباط با سرور.', 'error');
      }).always(function () {
        btn.prop('disabled', false).html(origHtml);
      });
    });

    // Toggle Language Switcher options & Manual Multilingual box
    $('#ntv-lang-switcher-enable').on('change', function () {
      $('#ntv-lang-switcher-options').slideToggle(180, $(this).is(':checked'));
    });

    $('#ntv-manual-multilingual-enable').on('change', function () {
      if ($(this).is(':checked')) {
        $('#ntv-manual-multilingual-box').slideDown(180);
      } else {
        $('#ntv-manual-multilingual-box').slideUp(180);
      }
    });

    $('#ntv-lang-switcher-placement').on('change', function () {
      if ($(this).val() === 'floating') {
        $('#ntv-lang-floating-pos-wrap').slideDown(150);
      } else {
        $('#ntv-lang-floating-pos-wrap').slideUp(150);
      }
    });

    $('#ntv-lang-switcher-style').on('change', function () {
      if ($(this).val() === 'globe') {
        $('#ntv-lang-globe-icon-wrap').slideDown(150);
      } else {
        $('#ntv-lang-globe-icon-wrap').slideUp(150);
      }
    });
  }

  /**
   * Mobile App Top Bar Controls (v3.1.0): 4 Styles, 4-Corner Linked/Unlinked Radius & Dual Logo Uploader
   */
  function initAppTopBarControls() {
    $('#ntv-top-bar-enable').on('change', function () {
      if ($(this).is(':checked')) {
        $('#ntv-top-bar-settings-wrap').slideDown(180);
      } else {
        $('#ntv-top-bar-settings-wrap').slideUp(180);
      }
    });

    function syncTopBarStyleVisibility() {
      const style = $('#ntv-top-bar-style').val() || 'full_width';
      const isLogoOnly = (style === 'logo_only');
      const isMorph = (style === 'scroll_morph');

      $('#ntv-top-bar-radius-wrap').toggle(!isLogoOnly);
      $('#ntv-top-bar-bg-row').toggle(!isLogoOnly);
      $('#ntv-top-bar-blur-row').toggle(!isLogoOnly);

      $('#ntv-top-bar-morph-options').toggle(isMorph);
      $('#ntv-top-bar-scrolled-logo-wrap').toggle(isMorph);
      $('#ntv-top-bar-scrolled-bg-row').toggle(isMorph);
      $('#ntv-top-bar-scrolled-icon-row').toggle(isMorph);
      $('#ntv-top-bar-behavior-wrap').toggle(!isMorph);
    }

    $('#ntv-top-bar-style').on('change', syncTopBarStyleVisibility);
    syncTopBarStyleVisibility();

    $('#ntv-top-bar-logo-height').on('input change', function () {
      $('#ntv-top-bar-logo-height-val').text($(this).val() + 'px');
    });

    $('#ntv-top-bar-blur').on('input change', function () {
      $('#ntv-top-bar-blur-val').text($(this).val() + 'px');
    });

    // Elementor-style 4-corner border radius Link / Unlink toggle
    $('#ntv-topbar-radius-link-btn').on('click', function (e) {
      e.preventDefault();
      const btn = $(this);
      const hidden = $('#ntv-top-bar-radius-linked');
      const nextLinked = hidden.val() !== '1';
      hidden.val(nextLinked ? '1' : '0');
      btn.toggleClass('is-linked', nextLinked);
      const isEn = data.adminUiLang === 'en';
      btn.find('span:last').text(nextLinked ? (isEn ? 'Linked' : 'متصل') : (isEn ? 'Unlinked' : 'جداگانه'));
      if (nextLinked) {
        const firstVal = $('.ntv-topbar-corner-input').first().val() || '0';
        $('.ntv-topbar-corner-input').val(firstVal);
      }
    });

    $('.ntv-topbar-corner-input').on('input change', function () {
      if ($('#ntv-top-bar-radius-linked').val() === '1') {
        const val = $(this).val();
        $('.ntv-topbar-corner-input').not(this).val(val);
      }
    });

    // Media Uploader for primary & scrolled logos
    $(document).on('click', '.ntv-topbar-upload-logo-btn', function (e) {
      e.preventDefault();
      const targetSelector = $(this).data('target');
      const targetInput = targetSelector ? $(targetSelector) : null;
      if (!targetInput || !targetInput.length || typeof wp === 'undefined' || !wp.media) {
        return;
      }

      const frame = wp.media({
        title: data.adminUiLang === 'en' ? 'Select Mobile Top Bar Logo' : 'انتخاب لوگوی نوار بالای موبایل',
        button: { text: data.adminUiLang === 'en' ? 'Use This Logo' : 'انتخاب این لوگو' },
        library: { type: 'image' },
        multiple: false
      });

      frame.on('select', function () {
        const attachment = frame.state().get('selection').first().toJSON();
        if (attachment && attachment.url) {
          targetInput.val(attachment.url).trigger('change');
        }
      });

      frame.open();
    });
  }

  /**
   * Header & Sticky Save Button Form Submission Binding
   */
  function initFormSubmission() {
    $('#ntv-header-save-btn').on('click', function (e) {
      e.preventDefault();
      $('#ntv-settings-form').trigger('submit');
    });
  }

  /**
   * Tab Navigation Switcher with persistent active tab
   */
  function initTabs() {
    // Check URL param first, then localStorage
    const urlParams = new URLSearchParams(window.location.search);
    const urlTab = urlParams.get('tab');
    let initialTab = urlTab;
    if (!initialTab) {
      try {
        initialTab = localStorage.getItem('ntv_active_tab');
      } catch (e) {}
    }

    if (initialTab && $('#ntv-tab-' + initialTab).length) {
      $('.ntv-tab-btn').removeClass('is-active');
      $(`.ntv-tab-btn[data-tab="${initialTab}"]`).addClass('is-active');
      $('.ntv-tab-content').removeClass('is-active');
      $('#ntv-tab-' + initialTab).addClass('is-active');
      $('#ntv-active-tab-input').val(initialTab);
    }

    $('.ntv-tab-btn').on('click', function () {
      const tabId = $(this).data('tab');

      $('.ntv-tab-btn').removeClass('is-active');
      $(this).addClass('is-active');

      $('.ntv-tab-content').removeClass('is-active');
      $('#ntv-tab-' + tabId).addClass('is-active');

      $('#ntv-active-tab-input').val(tabId);
      try {
        localStorage.setItem('ntv_active_tab', tabId);
      } catch (e) {}
    });

    // Menu Source Radio Switcher
    $('input[name="ntv_settings[menu_source]"]').on('change', function () {
      if ($(this).val() === 'wp_menu') {
        $('#ntv-wp-menu-select-wrap').slideDown(200);
        $('#ntv-custom-repeater-wrap').slideUp(200);
      } else {
        $('#ntv-wp-menu-select-wrap').slideUp(200);
        $('#ntv-custom-repeater-wrap').slideDown(200);
      }
    });
  }

  /**
   * WordPress Color Pickers, Opacity Sliders & Palette Swatches
   */
  function initColorPickers() {
    if ($.fn.wpColorPicker) {
      // Normal color pickers
      $('.ntv-color-picker:not(.ntv-rgba-base-color)').wpColorPicker({
        change: function (event, ui) {
          if (ui && ui.color) {
            $(this).val(ui.color.toString());
          }
          updateLivePreview();
          setTimeout(updateLivePreview, 50);
        },
        clear: function () {
          updateLivePreview();
          setTimeout(updateLivePreview, 50);
        }
      });

      // Track last focused picker for swatches
      $(document).on('focus click', '.wp-color-result, .wp-picker-container', function () {
        lastActiveColorPicker = $(this).closest('.wp-picker-container').find('.ntv-color-picker');
      });

      // RGBA Color Pickers with Opacity Sliders
      $('.ntv-color-with-opacity').each(function () {
        const wrap = $(this);
        const baseColorInput = wrap.find('.ntv-rgba-base-color');
        const slider = wrap.find('.ntv-opacity-slider');
        const opacityVal = wrap.find('.ntv-opacity-val');
        const hiddenTarget = wrap.find('input[type="hidden"]');

        baseColorInput.wpColorPicker({
          change: function (event, ui) {
            const hex = ui.color.toString();
            const op = slider.val();
            const rgba = hexToRgba(hex, op);
            hiddenTarget.val(rgba);
            setTimeout(updateLivePreview, 50);
          },
          clear: function () {
            const hex = baseColorInput.data('default-color') || '#FFFFFF';
            const op = slider.val();
            const rgba = hexToRgba(hex, op);
            hiddenTarget.val(rgba);
            setTimeout(updateLivePreview, 50);
          }
        });

        slider.on('input change', function () {
          const op = $(this).val();
          opacityVal.text(op + '%');
          let hex = baseColorInput.val();
          if (!hex || !hex.startsWith('#')) {
            hex = baseColorInput.data('default-color') || '#FFFFFF';
          }
          const rgba = hexToRgba(hex, op);
          hiddenTarget.val(rgba);
          updateLivePreview();
        });
      });
    }

    // Palette Swatch Click Handler (Global & Inline)
    $(document).on('click', '.ntv-inline-swatch', function (e) {
      e.preventDefault();
      const color = $(this).data('color');
      if (!color) return;

      const row = $(this).closest('.ntv-color-row-inline');
      const targetPicker = row.find('.ntv-color-picker');

      if (targetPicker && targetPicker.length) {
        if (targetPicker.hasClass('ntv-rgba-base-color')) {
          const slider = row.find('.ntv-opacity-slider');
          const hiddenTarget = row.find('input[type="hidden"]');
          targetPicker.val(color);
          if (targetPicker.wpColorPicker) {
            targetPicker.wpColorPicker('color', color);
          }
          const op = slider.length ? slider.val() : 100;
          const rgba = hexToRgba(color, op);
          hiddenTarget.val(rgba);
        } else {
          targetPicker.val(color);
          if (targetPicker.wpColorPicker) {
            targetPicker.wpColorPicker('color', color);
          }
        }
        updateLivePreview();
        setTimeout(updateLivePreview, 50);
      }
    });

    $('.ntv-palette-swatch').on('click', function (e) {
      e.preventDefault();
      const color = $(this).data('color');
      if (!color) return;

      let targetPicker = lastActiveColorPicker;
      if (!targetPicker || !targetPicker.length || !targetPicker.is(':visible')) {
        targetPicker = $('#ntv-active-pill-bg');
      }

      if (targetPicker && targetPicker.length) {
        if (targetPicker.hasClass('ntv-rgba-base-color')) {
          const wrap = targetPicker.closest('.ntv-color-with-opacity');
          const slider = wrap.find('.ntv-opacity-slider');
          const hiddenTarget = wrap.find('input[type="hidden"]');
          targetPicker.val(color);
          if (targetPicker.wpColorPicker) {
            targetPicker.wpColorPicker('color', color);
          }
          const rgba = hexToRgba(color, slider.val());
          hiddenTarget.val(rgba);
        } else {
          targetPicker.val(color);
          if (targetPicker.wpColorPicker) {
            targetPicker.wpColorPicker('color', color);
          }
        }
        updateLivePreview();
      }
    });

    $('#ntv-active-pill-bg, #ntv-active-text-color, #ntv-inactive-icon-color, #ntv-glass-bg-color, #ntv-glass-border-color').on('input change', function () {
      updateLivePreview();
    });
  }

  /**
   * Sliders (Blur, Navbar Radius, Active Pill Radius & Bottom Offset) with Dual Unit (% | px) Switcher
   */
  function initSliders() {
    $('#ntv-glass-blur').on('input change', function () {
      const unit = $('#ntv-blur-unit').val() || '%';
      $('#ntv-blur-val').text($(this).val() + unit);
      updateLivePreview();
    });

    $('#ntv-border-radius').on('input change', function () {
      const unit = $('#ntv-radius-unit').val() || '%';
      $('#ntv-radius-val').text($(this).val() + unit);
      updateLivePreview();
    });

    $('#ntv-pill-border-radius').on('input change', function () {
      const unit = $('#ntv-pill-radius-unit').val() || '%';
      $('#ntv-pill-radius-val').text($(this).val() + unit);
      updateLivePreview();
    });

    $('#ntv-mobile-bottom-offset').on('input change', function () {
      const unit = $('#ntv-bottom-offset-unit').val() || '%';
      $('#ntv-offset-val').text($(this).val() + unit);
      updateLivePreview();
    });

    // Dual Unit (% | px) Segmented Toggle Handler
    $(document).on('click', '.ntv-unit-toggle .ntv-unit-btn', function (e) {
      e.preventDefault();
      const btn = $(this);
      const toggle = btn.closest('.ntv-unit-toggle');
      const targetUnit = btn.data('unit');
      const unitInput = $('#' + toggle.data('unit-input'));
      const currentUnit = unitInput.val() || '%';

      if (!targetUnit || targetUnit === currentUnit) {
        return;
      }

      const slider = $('#' + toggle.data('slider'));
      const badge = $('#' + toggle.data('badge'));
      const pxMax = parseInt(toggle.data('px-max'), 10) || 40;
      const pxScale = parseInt(toggle.data('px-scale'), 10) || pxMax;
      const isCapsule = String(toggle.data('capsule') || '') === '1';
      const rawOld = parseInt(slider.val(), 10);
      const oldVal = Number.isNaN(rawOld) ? 0 : rawOld;

      let newVal = 0;
      if (targetUnit === 'px') {
        if (isCapsule && oldVal >= 100) {
          newVal = pxMax;
        } else {
          newVal = Math.min(pxMax, Math.max(0, Math.round((oldVal / 100) * pxScale)));
        }
        slider.attr('max', pxMax);
      } else {
        if (isCapsule && oldVal >= pxMax) {
          newVal = 100;
        } else {
          newVal = Math.min(100, Math.max(0, Math.round((oldVal / pxScale) * 100)));
        }
        slider.attr('max', 100);
      }

      unitInput.val(targetUnit);
      toggle.find('.ntv-unit-btn').removeClass('is-active');
      btn.addClass('is-active');
      slider.val(newVal);
      badge.text(newVal + targetUnit);
      updateLivePreview();
    });
  }

  /**
   * Typography Mode & Custom Font Uploader (WOFF2 / WOFF / TTF)
   */
  function initTypographyControl() {
    let fontFileFrame = null;

    $('input[name="ntv_settings[font_mode]"]').on('change', function () {
      if ($(this).val() === 'custom') {
        $('#ntv-custom-font-row').slideDown(200);
      } else {
        $('#ntv-custom-font-row').slideUp(200);
      }
      updateLivePreview();
    });

    $('#ntv-upload-font-btn').on('click', function (e) {
      e.preventDefault();

      if (fontFileFrame) {
        fontFileFrame.open();
        return;
      }

      fontFileFrame = wp.media({
        title: (data.i18n && data.i18n.selectFontTitle) ? data.i18n.selectFontTitle : 'انتخاب یا بارگذاری فایل فونت (WOFF2 / WOFF / TTF)',
        button: {
          text: (data.i18n && data.i18n.selectFontBtn) ? data.i18n.selectFontBtn : 'انتخاب این فونت'
        },
        multiple: false
      });

      fontFileFrame.on('select', function () {
        const attachment = fontFileFrame.state().get('selection').first().toJSON();
        if (!attachment || !attachment.url) return;

        $('#ntv-custom-font-url').val(attachment.url);
        const rawName = (attachment.filename || attachment.title || 'NativlyCustomFont').toString();
        const cleanName = rawName.replace(/\.(woff2|woff|ttf|otf)$/i, '').trim() || 'NativlyCustomFont';
        $('#ntv-custom-font-name').val(cleanName);
        $('#ntv-clear-font-btn').show();
        updateLivePreview();
      });

      fontFileFrame.open();
    });

    $('#ntv-clear-font-btn').on('click', function (e) {
      e.preventDefault();
      $('#ntv-custom-font-url').val('');
      $('#ntv-custom-font-name').val('');
      $(this).hide();
      updateLivePreview();
    });

    $('#ntv-custom-font-url').on('input change', function () {
      if ($(this).val().trim()) {
        $('#ntv-clear-font-btn').show();
      } else {
        $('#ntv-clear-font-btn').hide();
      }
      updateLivePreview();
    });
  }

  /**
   * PWA Custom Styling Controls (Tab 4)
   */
  function initPwaCustomStyles() {
    $('#ntv-pwa-custom-style-enable').on('change', function () {
      if ($(this).is(':checked')) {
        $('#ntv-pwa-custom-style-box').slideDown(200);
      } else {
        $('#ntv-pwa-custom-style-box').slideUp(200);
      }
    });

    $('#ntv-pwa-blur').on('input change', function () {
      const val = $(this).val();
      $('#ntv-pwa-blur-val').text(val + '%');
    });
  }

  /**
   * 5 Iconic Design System Presets (Auto Brand, Apple Liquid Glass, Material You, Minimal Monochrome, Frosted Dark)
   */
  function initPresets() {
    function parseHexRgb(hex) {
      let c = (hex || '#0066FF').toString().replace('#', '').trim();
      if (c.length === 3) {
        c = c[0] + c[0] + c[1] + c[1] + c[2] + c[2];
      }
      if (!/^[a-fA-F0-9]{6}$/.test(c)) {
        return { r: 0, g: 102, b: 255 };
      }
      return {
        r: parseInt(c.slice(0, 2), 16),
        g: parseInt(c.slice(2, 4), 16),
        b: parseInt(c.slice(4, 6), 16)
      };
    }

    function getRelativeLuminance(hex) {
      const rgb = parseHexRgb(hex);
      const toLinear = function (channel) {
        const v = channel / 255;
        return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
      };
      return 0.2126 * toLinear(rgb.r) + 0.7152 * toLinear(rgb.g) + 0.0722 * toLinear(rgb.b);
    }

    function getHighContrastText(hex) {
      return getRelativeLuminance(hex) > 0.36 ? '#0F172A' : '#FFFFFF';
    }

    function darkenBrandToMaxLuminance(hex, maxLum) {
      const targetMax = typeof maxLum === 'number' ? maxLum : 0.28;
      let rgb = parseHexRgb(hex);
      let currentHex = '#' + ((1 << 24) + (rgb.r << 16) + (rgb.g << 8) + rgb.b).toString(16).slice(1).toUpperCase();

      if (getRelativeLuminance(currentHex) <= targetMax) {
        return currentHex;
      }

      for (let step = 0; step < 40; step++) {
        rgb = {
          r: Math.max(0, Math.round(rgb.r * 0.88)),
          g: Math.max(0, Math.round(rgb.g * 0.88)),
          b: Math.max(0, Math.round(rgb.b * 0.88))
        };
        currentHex = '#' + ((1 << 24) + (rgb.r << 16) + (rgb.g << 8) + rgb.b).toString(16).slice(1).toUpperCase();
        if (getRelativeLuminance(currentHex) <= targetMax || (rgb.r <= 15 && rgb.g <= 23 && rgb.b <= 42)) {
          break;
        }
      }
      return currentHex;
    }

    function getSiteBrandColors() {
      const themeColors = [];
      if (Array.isArray(data.sitePalette)) {
        data.sitePalette.forEach(function (item) {
          if (item && item.type === 'theme' && item.color) {
            themeColors.push(item.color);
          }
        });
      }
      if (!themeColors.length) {
        $('.ntv-inline-swatch:not(.ntv-swatch-suggested)').slice(0, 4).each(function () {
          const c = $(this).data('color');
          if (c) themeColors.push(c);
        });
      }
      return {
        primary: themeColors[0] || '#0066FF',
        secondary: themeColors[1] || '#1E293B'
      };
    }

    function getPresetDefinitions() {
      const brand = getSiteBrandColors();
      const m3DarkHex = darkenBrandToMaxLuminance(brand.primary, 0.28);
      const autoTextHex = getHighContrastText(brand.primary);

      const computed = {
        auto_brand: {
          pill_bg: hexToRgba(brand.primary, 100),
          text_color: hexToRgba(autoTextHex, 100),
          inactive_color: 'rgba(255, 255, 255, 0.88)',
          glass_bg: 'rgba(16, 18, 26, 0.88)',
          glass_border: 'rgba(255, 255, 255, 0.14)',
          blurPx: 20,
          radiusPct: 100,
          pillRadiusPct: 100
        },
        liquid_glass: {
          pill_bg: 'rgba(255, 255, 255, 0.24)',
          text_color: 'rgba(255, 255, 255, 1)',
          inactive_color: 'rgba(255, 255, 255, 0.90)',
          glass_bg: 'rgba(28, 28, 30, 0.28)',
          glass_border: 'rgba(255, 255, 255, 0.28)',
          blurPx: 20,
          radiusPct: 100,
          pillRadiusPct: 100
        },
        material_you: {
          pill_bg: hexToRgba(brand.primary, 16),
          text_color: hexToRgba(m3DarkHex, 100),
          inactive_color: 'rgba(30, 41, 59, 0.88)',
          glass_bg: 'rgba(248, 250, 252, 0.96)',
          glass_border: 'rgba(15, 23, 42, 0.10)',
          blurPx: 8,
          radiusPct: 100,
          pillRadiusPct: 100
        },
        minimal_mono: {
          pill_bg: 'rgba(255, 255, 255, 1)',
          text_color: 'rgba(11, 11, 15, 1)',
          inactive_color: 'rgba(255, 255, 255, 0.85)',
          glass_bg: 'rgba(11, 11, 15, 0.94)',
          glass_border: 'rgba(255, 255, 255, 0.16)',
          blurPx: 14,
          radiusPct: 100,
          pillRadiusPct: 100
        },
        frosted_dark: {
          pill_bg: 'rgba(0, 102, 255, 1)',
          text_color: 'rgba(255, 255, 255, 1)',
          inactive_color: 'rgba(255, 255, 255, 0.86)',
          glass_bg: 'rgba(15, 18, 26, 0.86)',
          glass_border: 'rgba(255, 255, 255, 0.14)',
          blurPx: 20,
          radiusPct: 100,
          pillRadiusPct: 100
        }
      };

      if (data.presets && typeof data.presets === 'object') {
        Object.keys(computed).forEach(function (key) {
          const srv = data.presets[key];
          if (srv && typeof srv === 'object') {
            computed[key] = {
              pill_bg: srv.active_pill_bg || computed[key].pill_bg,
              text_color: srv.active_text_color || computed[key].text_color,
              inactive_color: srv.inactive_icon_color || computed[key].inactive_color,
              glass_bg: srv.glass_bg_color || computed[key].glass_bg,
              glass_border: srv.glass_border_color || computed[key].glass_border,
              blurPx: typeof srv.blur_px === 'number' ? srv.blur_px : computed[key].blurPx,
              radiusPct: typeof srv.radius_pct === 'number' ? srv.radius_pct : computed[key].radiusPct,
              pillRadiusPct: typeof srv.pill_radius_pct === 'number' ? srv.pill_radius_pct : computed[key].pillRadiusPct
            };
          }
        });
      }

      return computed;
    }

    function applyRgbaField(fieldId, rgbaValue, defaultHex, defaultOpacity) {
      const field = $('#' + fieldId);
      const wrap = field.closest('.ntv-color-with-opacity');
      if (wrap.length) {
        const parsed = rgbaToHexAndOpacity(rgbaValue, defaultHex, defaultOpacity);
        const baseColorInput = wrap.find('.ntv-rgba-base-color');
        const slider = wrap.find('.ntv-opacity-slider');
        const valText = wrap.find('.ntv-opacity-val');
        const canonicalRgba = hexToRgba(parsed.hex, parsed.opacity);

        // Update slider BEFORE wpColorPicker('color', ...) so Iris's synchronous change() callback reads the new opacity!
        slider.val(parsed.opacity);
        valText.text(parsed.opacity + '%');
        baseColorInput.val(parsed.hex);
        if (baseColorInput.wpColorPicker) {
          baseColorInput.wpColorPicker('color', parsed.hex);
        }
        field.val(String(rgbaValue).trim().toLowerCase().startsWith('rgba(') ? rgbaValue : canonicalRgba);
      } else {
        field.val(rgbaValue);
      }
    }

    function setUnitAwareSlider(sliderId, badgeId, unitInputId, pctValue, pxValue) {
      const unit = $('#' + unitInputId).val() || '%';
      const val = unit === 'px' ? pxValue : pctValue;
      $('#' + sliderId).val(val);
      $('#' + badgeId).text(val + unit);
    }

    $('.ntv-preset-card').on('click', function () {
      const presetKey = $(this).data('preset');
      const presets = getPresetDefinitions();
      const p = presets[presetKey];
      if (!p) return;

      $('.ntv-preset-card').removeClass('is-selected');
      $(this).addClass('is-selected');
      $('#ntv-preset-style-input').val(presetKey);
      $('#ntv-active-preset-input').val(presetKey);

      // Apply color & opacity values to all 5 color rows
      applyRgbaField('ntv-active-pill-bg', p.pill_bg, '#0066FF', 100);
      applyRgbaField('ntv-active-text-color', p.text_color, '#FFFFFF', 100);
      applyRgbaField('ntv-inactive-icon-color', p.inactive_color, '#FFFFFF', 86);
      applyRgbaField('ntv-glass-bg-color', p.glass_bg, '#0F121A', 86);
      applyRgbaField('ntv-glass-border-color', p.glass_border, '#FFFFFF', 14);

      // Apply blur & radius values respecting current (% | px) slider units
      const blurPct = Math.round((p.blurPx / 40) * 100);
      setUnitAwareSlider('ntv-glass-blur', 'ntv-blur-val', 'ntv-blur-unit', blurPct, p.blurPx);
      setUnitAwareSlider('ntv-border-radius', 'ntv-radius-val', 'ntv-radius-unit', p.radiusPct, p.radiusPct >= 100 ? 50 : Math.round((p.radiusPct / 100) * 50));
      setUnitAwareSlider('ntv-pill-border-radius', 'ntv-pill-radius-val', 'ntv-pill-radius-unit', p.pillRadiusPct, p.pillRadiusPct >= 100 ? 50 : Math.round((p.pillRadiusPct / 100) * 50));

      updateLivePreview();
    });
  }

  /**
   * Sortable Drag & Drop Main Menu Repeater
   */
  function initSortableRepeater() {
    const lists = $('.ntv-lang-items-list');

    if ($.fn.sortable) {
      lists.sortable({
        handle: '.ntv-row-drag-handle',
        axis: 'y',
        opacity: 0.7,
        update: function () {
          reindexRepeater($(this));
          updateLivePreview();
        }
      });
    }

    // Toggle extra options
    lists.on('click', '.ntv-toggle-options-btn', function () {
      $(this).closest('.ntv-menu-item-row').find('.ntv-row-extra-options').slideToggle(200);
    });

    // Badge Type Toggle (show/hide custom badge text field)
    lists.on('change', '.ntv-item-badge-type-select', function () {
      const row = $(this).closest('.ntv-menu-item-row');
      const badgeWrap = row.find('.ntv-custom-badge-text-wrap');
      if ($(this).val() === 'custom') {
        badgeWrap.slideDown(150);
      } else {
        badgeWrap.slideUp(150);
      }
      updateLivePreview();
    });

    // Delete item
    lists.on('click', '.ntv-delete-item-btn', function () {
      const targetList = $(this).closest('.ntv-lang-items-list');
      if (targetList.children('.ntv-menu-item-row').length <= 1) {
        alert('حداقل وجود یک آیتم در نوبار الزامی است.');
        return;
      }
      $(this).closest('.ntv-menu-item-row').remove();
      reindexRepeater(targetList);
      updateLivePreview();
    });

    // Live update on input change
    lists.on('input change', '.ntv-item-title-input, .ntv-item-url-input, .ntv-item-custom-svg-textarea, .ntv-item-badge-type-select, .ntv-item-badge-text-input', function () {
      updateLivePreview();
    });

    // Add new item to currently active language list
    $('#ntv-add-menu-item-btn').on('click', function () {
      const activeList = getActiveMenuItemsList();
      const newIndex = activeList.children('.ntv-menu-item-row').length;
      const fieldPrefix = activeList.data('field-prefix') || 'ntv_settings[menu_items]';
      const rowHtml = buildMenuItemRowHtml(newIndex, { icon: 'compass' }, fieldPrefix);

      activeList.append(rowHtml);
      reindexRepeater(activeList);
      updateLivePreview();
    });
  }

  /**
   * Reindex Main Menu repeater array names (supports single & per-language prefixes)
   */
  function reindexRepeater(targetList) {
    const lists = targetList && targetList.length ? targetList : $('.ntv-lang-items-list');
    lists.each(function () {
      const list = $(this);
      const fieldPrefix = list.data('field-prefix') || 'ntv_settings[menu_items]';
      list.children('.ntv-menu-item-row').each(function (index) {
        $(this).attr('data-index', index);
        $(this).find('input, select, textarea').each(function () {
          const name = $(this).attr('name');
          if (name) {
            const keyMatch = name.match(/\[([a-zA-Z0-9_]+)\]$/);
            if (keyMatch && keyMatch[1]) {
              $(this).attr('name', `${fieldPrefix}[${index}][${keyMatch[1]}]`);
            }
          }
        });
      });
    });
  }

  /**
   * Glass Bubble Popover Submenu ("More" Item) Repeater
   */
  function initBubbleMenuRepeater() {
    const list = $('#ntv-bubble-menu-items-list');

    // Toggle bubble menu settings panel
    $('#ntv-enable-more-menu').on('change', function () {
      if ($(this).is(':checked')) {
        $('#ntv-more-menu-settings-wrap').slideDown(200);
      } else {
        $('#ntv-more-menu-settings-wrap').slideUp(200);
      }
      updateLivePreview();
    });

    $('#ntv-more-menu-title').on('input change', function () {
      updateLivePreview();
    });

    if ($.fn.sortable) {
      list.sortable({
        handle: '.ntv-row-drag-handle',
        axis: 'y',
        opacity: 0.7,
        update: function () {
          reindexBubbleRepeater();
          updateLivePreview();
        }
      });
    }

    // Toggle extra options
    list.on('click', '.ntv-toggle-options-btn', function () {
      $(this).closest('.ntv-bubble-item-row').find('.ntv-row-extra-options').slideToggle(200);
    });

    // Delete bubble item
    list.on('click', '.ntv-delete-item-btn', function () {
      $(this).closest('.ntv-bubble-item-row').remove();
      reindexBubbleRepeater();
      updateLivePreview();
    });

    // Live update on change
    list.on('input change', '.ntv-item-title-input, .ntv-item-url-input, .ntv-item-custom-svg-textarea', function () {
      updateLivePreview();
    });

    // Add new bubble item
    $('#ntv-add-bubble-item-btn').on('click', function () {
      const newIndex = list.children('.ntv-bubble-item-row').length;
      const defaultIcon = 'compass';
      const defaultIconSvg = getIconSvg(defaultIcon);

      const rowHtml = `
        <div class="ntv-menu-item-row ntv-bubble-item-row" data-index="${newIndex}">
          <div class="ntv-row-drag-handle" title="جابجایی آیتم"><span class="dashicons dashicons-menu"></span></div>
          <div class="ntv-row-preview-icon">
            <button type="button" class="ntv-row-icon-trigger" title="${data.i18n && data.i18n.selectIcon ? data.i18n.selectIcon : 'انتخاب آیکون'}">
              <span class="ntv-row-current-icon">${defaultIconSvg}</span>
            </button>
            <input type="hidden" name="ntv_settings[more_menu_items][${newIndex}][icon]" class="ntv-item-icon-input" value="${defaultIcon}">
            <input type="hidden" name="ntv_settings[more_menu_items][${newIndex}][icon_type]" class="ntv-item-icon-type-input" value="lucide">
            <input type="hidden" name="ntv_settings[more_menu_items][${newIndex}][custom_svg]" class="ntv-item-custom-svg-input" value="">
            <input type="hidden" name="ntv_settings[more_menu_items][${newIndex}][id]" value="bitem_${Date.now()}">
          </div>
          <div class="ntv-row-fields">
            <div class="ntv-row-main-inputs">
              <input type="text" name="ntv_settings[more_menu_items][${newIndex}][title]" class="regular-text ntv-item-title-input" value="" placeholder="عنوان آیتم (مثلاً: درباره ما)" required>
              <input type="url" name="ntv_settings[more_menu_items][${newIndex}][url]" class="regular-text ntv-item-url-input" value="" placeholder="لینک مقصد (مثلاً: /about)" required>
            </div>
            <div class="ntv-row-options-toggle">
              <button type="button" class="ntv-toggle-options-btn"><span class="dashicons dashicons-arrow-down-alt2"></span> گزینه‌های پیشرفته (آیکون سفارشی و دسترسی)</button>
            </div>
            <div class="ntv-row-extra-options" style="display:none;">
              <div class="ntv-field-group">
                <label>سطح دسترسی نمایش:</label>
                <select name="ntv_settings[more_menu_items][${newIndex}][visibility]" class="ntv-item-visibility-select">
                  <option value="all">نمایش برای همه کاربران</option>
                  <option value="logged_in">فقط کاربران وارد شده</option>
                  <option value="guests">فقط کاربران مهمان</option>
                </select>
              </div>
              <div class="ntv-field-group ntv-mt-2">
                <label>کد SVG سفارشی یا آدرس آیکون تصویر:</label>
                <div style="display:flex; gap:8px; align-items:flex-start;">
                  <textarea name="ntv_settings[more_menu_items][${newIndex}][custom_svg]" class="large-text ntv-item-custom-svg-textarea" rows="2" placeholder="<svg viewBox='0 0 24 24'>...</svg> یا https://.../icon.png"></textarea>
                  <button type="button" class="button button-secondary ntv-upload-custom-icon-btn" title="آپلود / انتخاب آیکون از رسانه" style="white-space:nowrap; height:42px; display:inline-flex; align-items:center; gap:6px;">
                    <span class="dashicons dashicons-admin-media"></span>
                    انتخاب رسانه
                  </button>
                </div>
              </div>
            </div>
          </div>
          <div class="ntv-row-actions">
            <button type="button" class="ntv-delete-item-btn" title="حذف آیتم"><span class="dashicons dashicons-trash"></span></button>
          </div>
        </div>
      `;

      list.append(rowHtml);
      reindexBubbleRepeater();
      updateLivePreview();
    });
  }

  /**
   * Reindex Bubble Menu repeater array names
   */
  function reindexBubbleRepeater() {
    $('#ntv-bubble-menu-items-list .ntv-bubble-item-row').each(function (index) {
      $(this).attr('data-index', index);
      $(this).find('input, select, textarea').each(function () {
        const name = $(this).attr('name');
        if (name) {
          const updatedName = name.replace(/\[more_menu_items\]\[\d+\]/, `[more_menu_items][${index}]`);
          $(this).attr('name', updatedName);
        }
      });
    });
  }

  /**
   * Navbar Width Control Switcher
   */
  function initNavbarWidthControl() {
    $('input[name="ntv_settings[navbar_width_mode]"]').on('change', function () {
      if ($(this).val() === 'custom') {
        $('#ntv-custom-width-wrap').slideDown(200);
      } else {
        $('#ntv-custom-width-wrap').slideUp(200);
      }
      updateLivePreview();
    });

    $('#ntv-navbar-custom-width').on('input change', function () {
      updateLivePreview();
    });
  }

  /**
   * Lucide Visual Icon Picker Modal
   */
  function initIconPicker() {
    const modal = $('#ntv-icon-picker-modal');
    const grid = $('#ntv-modal-icons-grid');
    const search = $('#ntv-icon-search-input');

    // Populate catalog safely with rendered SVGs
    let iconsHtml = '';
    const catalog = data.iconSvgs || data.icons || {};

    Object.keys(catalog).forEach(function (iconName) {
      const svgMarkup = getIconSvg(iconName);
      const iconLabel = getIconLabel(iconName);

      iconsHtml += `
        <div class="ntv-modal-icon-card" data-icon="${iconName}">
          <div class="ntv-modal-icon-svg">${svgMarkup}</div>
          <span class="ntv-modal-icon-name">${iconLabel}</span>
          <small class="ntv-modal-icon-slug">${iconName}</small>
        </div>
      `;
    });
    grid.html(iconsHtml);

    // Open Modal from Main Menu repeater row (single or per-language pane)
    $(document).on('click', '.ntv-lang-items-list .ntv-row-icon-trigger', function () {
      currentTargetRow = $(this).closest('.ntv-menu-item-row');
      search.val('').trigger('input');
      modal.fadeIn(150);
    });

    // Open Modal from Bubble Menu repeater row
    $('#ntv-bubble-menu-items-list').on('click', '.ntv-row-icon-trigger', function () {
      currentTargetRow = $(this).closest('.ntv-menu-item-row');
      search.val('').trigger('input');
      modal.fadeIn(150);
    });

    // Open Modal from More Menu trigger icon picker
    $('#ntv-more-menu-icon-trigger').on('click', function () {
      currentTargetRow = $(this);
      search.val('').trigger('input');
      modal.fadeIn(150);
    });

    // Close Modal
    $('.ntv-modal-close-btn, #ntv-icon-picker-modal').on('click', function (e) {
      if (e.target === this) {
        modal.fadeOut(150);
      }
    });

    // Search filter
    search.on('input', function () {
      const q = $(this).val().toLowerCase().trim();
      grid.find('.ntv-modal-icon-card').each(function () {
        const iconName = ($(this).data('icon') || '').toString().toLowerCase();
        const iconLabel = $(this).find('.ntv-modal-icon-name').text().toLowerCase();
        if (!q || iconName.includes(q) || iconLabel.includes(q)) {
          $(this).show();
        } else {
          $(this).hide();
        }
      });
    });

    // Select icon
    grid.on('click', '.ntv-modal-icon-card', function () {
      const selectedIcon = $(this).data('icon');
      const selectedSvg = getIconSvg(selectedIcon);

      if (currentTargetRow) {
        if (currentTargetRow.is('#ntv-more-menu-icon-trigger') || currentTargetRow.attr('id') === 'ntv-more-menu-icon-trigger') {
          $('#ntv-more-menu-icon-input').val(selectedIcon);
          $('#ntv-more-menu-icon-preview').html(selectedSvg);
        } else {
          currentTargetRow.find('.ntv-item-icon-input').val(selectedIcon);
          currentTargetRow.find('.ntv-item-icon-type-input').val('lucide');
          currentTargetRow.find('.ntv-row-current-icon').html(selectedSvg);
        }
        modal.fadeOut(150);
        updateLivePreview();
      }
    });
  }

  /**
   * WP Media Uploader for 512x512 PWA Icon & Custom Icons
   */
  function initMediaUploader() {
    let pwaFileFrame;
    let customIconFrame;

    // 512x512 PWA Icon
    $('#ntv-upload-icon-btn').on('click', function (e) {
      e.preventDefault();

      if (pwaFileFrame) {
        pwaFileFrame.open();
        return;
      }

      pwaFileFrame = wp.media({
        title: 'انتخاب آیکون PWA (حداقل 512x512 پیکسل)',
        button: { text: 'انتخاب آیکون' },
        multiple: false
      });

      pwaFileFrame.on('select', function () {
        const attachment = pwaFileFrame.state().get('selection').first().toJSON();
        $('#ntv-pwa-icon-id').val(attachment.id);
        $('#ntv-pwa-icon-512').val(attachment.url);
        $('#ntv-icon-512-preview').html(`<img src="${attachment.url}" alt="Icon Preview">`);
      });

      pwaFileFrame.open();
    });

    // Custom Icon / Media upload for repeater rows
    $(document).on('click', '.ntv-upload-custom-icon-btn', function (e) {
      e.preventDefault();
      const row = $(this).closest('.ntv-menu-item-row');

      customIconFrame = wp.media({
        title: 'انتخاب یا آپلود آیکون سفارشی / تصویر',
        button: { text: 'انتخاب این آیکون' },
        multiple: false
      });

      customIconFrame.on('select', function () {
        const attachment = customIconFrame.state().get('selection').first().toJSON();
        row.find('.ntv-item-custom-svg-input').val(attachment.url);
        row.find('.ntv-item-custom-svg-textarea').val(attachment.url);
        row.find('.ntv-item-icon-type-input').val('custom');
        row.find('.ntv-row-current-icon').html(`<img src="${attachment.url}" class="ntv-custom-icon" style="width:22px;height:22px;object-fit:contain;">`);
        updateLivePreview();
      });

      customIconFrame.open();
    });

    // Custom Icon upload from within Lucide modal
    $('#ntv-modal-upload-icon-btn').on('click', function (e) {
      e.preventDefault();
      customIconFrame = wp.media({
        title: 'انتخاب یا آپلود آیکون سفارشی / تصویر',
        button: { text: 'انتخاب این آیکون' },
        multiple: false
      });

      customIconFrame.on('select', function () {
        const attachment = customIconFrame.state().get('selection').first().toJSON();
        if (currentTargetRow) {
          if (currentTargetRow.is('#ntv-more-menu-icon-trigger') || currentTargetRow.attr('id') === 'ntv-more-menu-icon-trigger') {
            $('#ntv-more-menu-icon-input').val(attachment.url);
            $('#ntv-more-menu-icon-preview').html(`<img src="${attachment.url}" class="ntv-custom-icon" style="width:22px;height:22px;object-fit:contain;">`);
          } else {
            currentTargetRow.find('.ntv-item-custom-svg-input').val(attachment.url);
            currentTargetRow.find('.ntv-item-custom-svg-textarea').val(attachment.url);
            currentTargetRow.find('.ntv-item-icon-type-input').val('custom');
            currentTargetRow.find('.ntv-row-current-icon').html(`<img src="${attachment.url}" class="ntv-custom-icon" style="width:22px;height:22px;object-fit:contain;">`);
          }
          $('#ntv-icon-picker-modal').fadeOut(150);
          updateLivePreview();
        }
      });

      customIconFrame.open();
    });
  }

  /**
   * AJAX: Purge PWA Cache and bust client Service Workers
   */
  function initAjaxPurge() {
    $('#ntv-purge-cache-btn, #ntv-tools-purge-btn').on('click', function (e) {
      e.preventDefault();
      const btn = $(this);
      btn.prop('disabled', true).addClass('updating-message');

      $.post(data.ajaxUrl, {
        action: 'ntv_purge_cache',
        nonce: data.nonce
      }, function (res) {
        btn.prop('disabled', false).removeClass('updating-message');
        if (res.success) {
          const v = res.data && res.data.version ? res.data.version : Date.now();
          $('#ntv-cache-version-badge').text('ntv-v' + v);
          $('#ntv-tools-cache-version').text('ntv-v' + v);
          showAjaxNotice(res.data.message || (data.i18n && data.i18n.purgeSuccess ? data.i18n.purgeSuccess : 'کش با موفقیت پاک‌سازی شد.'), 'updated');
        } else {
          showAjaxNotice((res.data && res.data.message) || 'خطا در پاک‌سازی کش', 'error');
        }
      }).fail(function () {
        btn.prop('disabled', false).removeClass('updating-message');
        showAjaxNotice('خطای ارتباط با سرور', 'error');
      });
    });
  }

  /**
   * AJAX: Factory Reset
   */
  function initAjaxReset() {
    $('#ntv-reset-settings-btn').on('click', function (e) {
      e.preventDefault();
      const confirmMsg = (data.i18n && data.i18n.resetConfirm) ? data.i18n.resetConfirm : 'آیا مطمئن هستید که می‌خواهید همه تنظیمات را بازنشانی کنید؟';
      if (!confirm(confirmMsg)) {
        return;
      }

      $.post(data.ajaxUrl, {
        action: 'ntv_reset_settings',
        nonce: data.nonce
      }, function (res) {
        if (res.success) {
          window.location.reload();
        } else {
          showAjaxNotice((res.data && res.data.message) || 'خطا در بازنشانی تنظیمات', 'error');
        }
      }).fail(function () {
        showAjaxNotice('خطای ارتباط با سرور', 'error');
      });
    });
  }

  /**
   * Theme Header Hiding Preset Switcher
   */
  function initThemeHeaderHidingToggle() {
    const presetSelect = $('select[name="ntv_settings[header_hiding_preset]"]');
    const customWrap = $('#ntv-custom-selectors-wrap');

    presetSelect.on('change', function () {
      if ($(this).val() === 'custom') {
        customWrap.slideDown(200);
      } else {
        customWrap.slideUp(200);
      }
    });
  }

  /**
   * Diagnostics Copy System Info Helper
   */
  function initDiagnosticsHelp() {
    $('#ntv-copy-diagnostics-btn').on('click', function (e) {
      e.preventDefault();
      const codeBlock = $('#ntv-diagnostics-report').text();
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(codeBlock).then(function () {
          alert('گزارش عیب‌یابی با موفقیت در کلیپ‌بورد کپی شد.');
        });
      } else {
        const temp = $('<textarea>');
        $('body').append(temp);
        temp.val(codeBlock).select();
        document.execCommand('copy');
        temp.remove();
        alert('گزارش عیب‌یابی با موفقیت در کلیپ‌بورد کپی شد.');
      }
    });
  }

  /**
   * Helper: Show transient admin notice for AJAX responses
   */
  function showAjaxNotice(message, type) {
    const notice = $('#ntv-ajax-notice');
    notice.removeClass('notice-success notice-error notice-warning updated error')
      .addClass(type === 'updated' ? 'notice-success updated' : 'notice-error error')
      .find('p').text(message);

    notice.slideDown(200);
    setTimeout(function () {
      notice.slideUp(200);
    }, 4000);
  }

  /**
   * Helper: Render icon in preview (handles Lucide, custom SVG, and image URLs)
   */
  function renderItemIcon(iconType, iconKey, customSvg) {
    if (iconType === 'custom' && customSvg) {
      const trimmed = customSvg.trim();
      if (/^(https?:\/\/|\/)/i.test(trimmed)) {
        return `<img src="${trimmed}" class="ntv-custom-icon" style="width:22px;height:22px;object-fit:contain;display:block;">`;
      }
      if (trimmed.includes('<svg')) {
        return trimmed;
      }
    }
    return getIconSvg(iconKey || 'compass');
  }

  /**
   * Core Live Interactive Mobile Preview Engine
   */
  function updateLivePreview() {
    const mockupNav = $('#ntv-preview-nav-root');
    const previewList = $('#ntv-preview-nav-list');
    if (!mockupNav.length || !previewList.length) return;

    // Get current values (using Number.isNaN so 0 is never coerced to fallback)
    const pillBg = $('#ntv-active-pill-bg').val() || '#0066FF';
    const textColor = $('#ntv-active-text-color').val() || '#FFFFFF';
    const inactiveColor = $('#ntv-inactive-icon-color').val() || 'rgba(255, 255, 255, 0.72)';
    const glassBg = $('#ntv-glass-bg-color').val() || 'rgba(18, 20, 28, 0.86)';
    const glassBorder = $('#ntv-glass-border-color').val() || 'rgba(255, 255, 255, 0.12)';
    const presetStyle = $('#ntv-preset-style-input').val() || $('#ntv-active-preset-input').val() || 'frosted_dark';

    const blurUnit = $('#ntv-blur-unit').val() || '%';
    const rawBlur = parseInt($('#ntv-glass-blur').val(), 10);
    const blurVal = Number.isNaN(rawBlur) ? (blurUnit === 'px' ? 20 : 50) : rawBlur;
    const blurPx = blurUnit === 'px' ? Math.min(40, Math.max(0, blurVal)) : Math.round((Math.min(100, Math.max(0, blurVal)) / 100) * 40);

    const radiusUnit = $('#ntv-radius-unit').val() || '%';
    const rawRadius = parseInt($('#ntv-border-radius').val(), 10);
    const radiusVal = Number.isNaN(rawRadius) ? (radiusUnit === 'px' ? 50 : 100) : rawRadius;
    const radiusPx = radiusUnit === 'px'
      ? Math.min(50, Math.max(0, radiusVal))
      : (radiusVal >= 100 ? 999 : Math.round((Math.min(100, Math.max(0, radiusVal)) / 100) * 50));

    const pillRadiusUnit = $('#ntv-pill-radius-unit').val() || '%';
    const rawPillRadius = parseInt($('#ntv-pill-border-radius').val(), 10);
    const pillRadiusVal = Number.isNaN(rawPillRadius) ? (pillRadiusUnit === 'px' ? 50 : 100) : rawPillRadius;
    const pillRadiusPx = pillRadiusUnit === 'px'
      ? Math.min(50, Math.max(0, pillRadiusVal))
      : (pillRadiusVal >= 100 ? 999 : Math.round((Math.min(100, Math.max(0, pillRadiusVal)) / 100) * 50));

    const offsetUnit = $('#ntv-bottom-offset-unit').val() || '%';
    const rawOffset = parseInt($('#ntv-mobile-bottom-offset').val(), 10);
    const offsetVal = Number.isNaN(rawOffset) ? (offsetUnit === 'px' ? 12 : 25) : rawOffset;
    const offsetPx = offsetUnit === 'px'
      ? Math.min(60, Math.max(0, offsetVal))
      : Math.round((Math.min(100, Math.max(0, offsetVal)) / 100) * 48);

    const widthMode = $('input[name="ntv_settings[navbar_width_mode]"]:checked').val() || 'auto';
    const rawCustomWidth = String($('#ntv-navbar-custom-width').val() || '90%').trim();
    const customWidthCss = /^\d+$/.test(rawCustomWidth) ? rawCustomWidth + 'px' : rawCustomWidth;

    // Preset surface classes on mockup root
    mockupNav.removeClass('ntv-preset-auto_brand ntv-preset-liquid_glass ntv-preset-material_you ntv-preset-minimal_mono ntv-preset-frosted_dark ntv-preset-custom');
    mockupNav.addClass('ntv-preset-' + presetStyle);

    // Custom Font Live Preview Injection
    const fontMode = $('input[name="ntv_settings[font_mode]"]:checked').val() || 'site';
    const customFontUrl = ($('#ntv-custom-font-url').val() || '').trim();
    let previewFontStyle = document.getElementById('ntv-admin-preview-font-face');

    if (fontMode === 'custom' && customFontUrl) {
      if (!previewFontStyle) {
        previewFontStyle = document.createElement('style');
        previewFontStyle.id = 'ntv-admin-preview-font-face';
        document.head.appendChild(previewFontStyle);
      }
      const cleanUrl = customFontUrl.replace(/['"();]/g, '');
      const lowerPath = cleanUrl.split('?')[0].toLowerCase();
      let format = 'woff2';
      if (lowerPath.endsWith('.ttf')) {
        format = 'truetype';
      } else if (lowerPath.endsWith('.woff')) {
        format = 'woff';
      }
      previewFontStyle.textContent = `@font-face { font-family: 'NativlyCustomFont'; src: url('${cleanUrl}') format('${format}'); font-display: swap; }`;
      mockupNav[0].style.setProperty('--ntv-font-family', "'NativlyCustomFont', sans-serif");
      const mockupBubbleEl = document.getElementById('ntv-mockup-bubble-popover');
      if (mockupBubbleEl) {
        mockupBubbleEl.style.setProperty('--ntv-font-family', "'NativlyCustomFont', sans-serif");
      }
    } else {
      if (previewFontStyle) {
        previewFontStyle.textContent = '';
      }
      mockupNav[0].style.removeProperty('--ntv-font-family');
      const mockupBubbleEl = document.getElementById('ntv-mockup-bubble-popover');
      if (mockupBubbleEl) {
        mockupBubbleEl.style.removeProperty('--ntv-font-family');
      }
    }

    // Width classes
    mockupNav.removeClass('ntv-width-auto ntv-width-full ntv-width-custom');
    if (widthMode === 'full') {
      mockupNav.addClass('ntv-width-full');
      mockupNav[0].style.removeProperty('--ntv-custom-width');
    } else if (widthMode === 'custom') {
      mockupNav.addClass('ntv-width-custom');
      mockupNav[0].style.setProperty('--ntv-custom-width', customWidthCss);
    } else {
      mockupNav.addClass('ntv-width-auto');
      mockupNav[0].style.removeProperty('--ntv-custom-width');
    }

    mockupNav.css('bottom', offsetPx + 'px');

    // Apply CSS Variables directly to container and glass nav
    const glassNav = mockupNav.find('.ntv-glass-nav');
    [mockupNav[0], glassNav[0]].forEach(function (el) {
      if (!el) return;
      el.style.setProperty('--ntv-active-bg', pillBg);
      el.style.setProperty('--ntv-active-pill-bg', pillBg);
      el.style.setProperty('--ntv-pill-bg', pillBg);
      el.style.setProperty('--ntv-active-text', textColor);
      el.style.setProperty('--ntv-active-text-color', textColor);
      el.style.setProperty('--ntv-inactive-color', inactiveColor);
      el.style.setProperty('--ntv-inactive-icon', inactiveColor);
      el.style.setProperty('--ntv-glass-bg', glassBg);
      el.style.setProperty('--ntv-glass-border', glassBorder);
      el.style.setProperty('--ntv-blur', blurPx + 'px');
      el.style.setProperty('--ntv-glass-blur', blurPx + 'px');
      el.style.setProperty('--ntv-border-radius', radiusPx + 'px');
      el.style.setProperty('--ntv-radius', radiusPx + 'px');
      el.style.setProperty('--ntv-pill-radius', pillRadiusPx + 'px');
      el.style.setProperty('--ntv-bottom-offset', offsetPx + 'px');
    });

    let backdropVal = 'blur(' + blurPx + 'px) saturate(180%)';
    if (presetStyle === 'liquid_glass') {
      backdropVal = 'blur(' + blurPx + 'px) saturate(180%) brightness(1.06)';
    } else if (presetStyle === 'material_you') {
      backdropVal = 'blur(' + blurPx + 'px)';
    }

    glassNav[0].style.setProperty('border-radius', radiusPx + 'px', 'important');
    glassNav.css({
      'background': glassBg,
      'border-color': glassBorder,
      'backdrop-filter': backdropVal,
      '-webkit-backdrop-filter': backdropVal
    });

    // Build Preview Items from Repeater
    let itemsHtml = '';
    let currentActiveIndex = previewList.find('.ntv-nav-item.is-active').data('index');
    if (typeof currentActiveIndex === 'undefined' || currentActiveIndex === null) {
      currentActiveIndex = 0;
    }

    getActiveMenuItemsList().children('.ntv-menu-item-row').each(function (idx) {
      const title = $(this).find('.ntv-item-title-input').val() || 'تب';
      const iconKey = $(this).find('.ntv-item-icon-input').val() || 'home';
      const iconType = $(this).find('.ntv-item-icon-type-input').val() || 'lucide';
      const customSvg = $(this).find('.ntv-item-custom-svg-input').val() || $(this).find('.ntv-item-custom-svg-textarea').val() || '';
      const badgeType = $(this).find('.ntv-item-badge-type-select').val();
      const badgeText = $(this).find('.ntv-item-badge-text-input').val();
      const iconSvg = renderItemIcon(iconType, iconKey, customSvg);

      const isActive = (idx === parseInt(currentActiveIndex, 10));
      const activeClass = isActive ? 'is-active' : '';

      let badgeHtml = '';
      if (badgeType === 'wc_cart_count') {
        badgeHtml = `<span class="ntv-badge ntv-cart-badge" data-count="3">3</span>`;
      } else if (badgeType === 'custom' && badgeText) {
        badgeHtml = `<span class="ntv-badge ntv-custom-badge">${badgeText}</span>`;
      }

      itemsHtml += `
        <a href="javascript:void(0)" class="ntv-nav-item ntv-nav-link ${activeClass}" data-index="${idx}">
          <span class="ntv-icon-wrap ntv-nav-icon" aria-hidden="true">
            ${iconSvg}
            ${badgeHtml}
          </span>
          <span class="ntv-label ntv-nav-label">${title}</span>
        </a>
      `;
    });

    // Check if Glass Bubble More menu is enabled
    const enableMoreMenu = $('#ntv-enable-more-menu').is(':checked');
    if (enableMoreMenu) {
      const moreTitle = $('#ntv-more-menu-title').val() || 'بیشتر';
      const moreIcon = $('#ntv-more-menu-icon-input').val() || 'grid';
      const moreSvg = getIconSvg(moreIcon);

      itemsHtml += `
        <a href="javascript:void(0)" class="ntv-nav-item ntv-more-trigger-item" id="ntv-mockup-more-trigger" title="${moreTitle}">
          <span class="ntv-icon-wrap ntv-nav-icon" aria-hidden="true">
            ${moreSvg}
          </span>
          <span class="ntv-label ntv-nav-label">${moreTitle}</span>
        </a>
      `;

      // Build Bubble Submenu Popover Content
      let bubbleItemsHtml = '';
      $('#ntv-bubble-menu-items-list .ntv-bubble-item-row').each(function () {
        const bTitle = $(this).find('.ntv-item-title-input').val() || 'لینک';
        const bIcon = $(this).find('.ntv-item-icon-input').val() || 'compass';
        const bIconType = $(this).find('.ntv-item-icon-type-input').val() || 'lucide';
        const bCustomSvg = $(this).find('.ntv-item-custom-svg-input').val() || $(this).find('.ntv-item-custom-svg-textarea').val() || '';
        const bSvg = renderItemIcon(bIconType, bIcon, bCustomSvg);

        bubbleItemsHtml += `
          <a href="javascript:void(0)" class="ntv-bubble-item">
            <span class="ntv-bubble-item-icon">${bSvg}</span>
            <span class="ntv-bubble-item-title">${bTitle}</span>
          </a>
        `;
      });

      if (!bubbleItemsHtml) {
        bubbleItemsHtml = '<p style="color:#94a3b8; font-size:11px; margin:8px auto; text-align:center; width:100%;">آیتمی در منوی حبابی وجود ندارد.</p>';
      }
      $('#ntv-mockup-bubble-grid').html(bubbleItemsHtml);
      const mockupPopover = $('#ntv-mockup-bubble-popover, #ntv-mockup-bubble');
      mockupPopover.find('.ntv-bubble-glass-card').css({
        'background': glassBg,
        'border-color': glassBorder,
        'border-radius': '18px',
        'backdrop-filter': 'blur(' + blurPx + 'px)',
        '-webkit-backdrop-filter': 'blur(' + blurPx + 'px)'
      });
    } else {
      $('#ntv-mockup-bubble-popover, #ntv-mockup-bubble').removeClass('is-open is-visible').attr('aria-hidden', 'true').hide();
    }

    previewList.html(itemsHtml);

    const activePillShadow = presetStyle === 'liquid_glass'
      ? 'inset 0 1px 0.5px rgba(255, 255, 255, 0.50), inset 0 -1px 1px rgba(0, 0, 0, 0.15)'
      : 'none';
    const activePillBorder = presetStyle === 'liquid_glass'
      ? '1px solid rgba(255, 255, 255, 0.22)'
      : 'none';

    // Directly apply dynamic colors and pill radius to active and inactive items
    previewList.find('.ntv-nav-item').each(function () {
      this.style.setProperty('border-radius', pillRadiusPx + 'px', 'important');
    });
    previewList.find('.ntv-nav-item.is-active').css({
      'background': pillBg,
      'color': textColor,
      'box-shadow': activePillShadow,
      'border': activePillBorder
    });
    previewList.find('.ntv-nav-item.is-active .ntv-label').css({
      'color': textColor
    });
    previewList.find('.ntv-nav-item.is-active svg').css({
      'stroke': textColor,
      'color': textColor
    });
    previewList.find('.ntv-nav-item:not(.is-active)').css({
      'background': 'transparent',
      'color': inactiveColor,
      'box-shadow': 'none',
      'border': 'none'
    });
    previewList.find('.ntv-nav-item:not(.is-active) .ntv-label').css({
      'color': inactiveColor
    });
    previewList.find('.ntv-nav-item:not(.is-active) svg').css({
      'stroke': inactiveColor,
      'color': inactiveColor
    });

    // Interactive Preview: Click tab to expand pill
    previewList.find('.ntv-nav-item:not(.ntv-more-trigger-item)').off('click').on('click', function () {
      previewList.find('.ntv-nav-item').removeClass('is-active').css({
        'background': 'transparent',
        'color': inactiveColor,
        'box-shadow': 'none',
        'border': 'none'
      }).each(function () {
        this.style.setProperty('border-radius', pillRadiusPx + 'px', 'important');
      });
      previewList.find('.ntv-nav-item .ntv-label').css({ 'color': inactiveColor });
      previewList.find('.ntv-nav-item svg').css({ 'stroke': inactiveColor, 'color': inactiveColor });

      $(this).addClass('is-active').css({
        'background': pillBg,
        'color': textColor,
        'box-shadow': activePillShadow,
        'border': activePillBorder
      });
      this.style.setProperty('border-radius', pillRadiusPx + 'px', 'important');
      $(this).find('.ntv-label').css({ 'color': textColor });
      $(this).find('svg').css({ 'stroke': textColor, 'color': textColor });
      $('#ntv-mockup-bubble-popover, #ntv-mockup-bubble').removeClass('is-open is-visible').attr('aria-hidden', 'true').fadeOut(150);
      $('#ntv-mockup-more-trigger').removeClass('is-open').css({
        'background': 'transparent',
        'color': inactiveColor
      });
      $('#ntv-mockup-more-trigger').find('svg').css({ 'stroke': inactiveColor, 'color': inactiveColor });
    });

    // Interactive Preview: Click More trigger to toggle bubble
    $('#ntv-mockup-more-trigger').off('click').on('click', function (e) {
      e.stopPropagation();
      const popover = $('#ntv-mockup-bubble-popover, #ntv-mockup-bubble');
      const isVisible = popover.is(':visible') || popover.hasClass('is-open');
      if (isVisible) {
        popover.removeClass('is-open is-visible').attr('aria-hidden', 'true').fadeOut(150);
        $(this).removeClass('is-open').css({
          'background': 'transparent',
          'color': inactiveColor
        });
        this.style.setProperty('border-radius', pillRadiusPx + 'px', 'important');
        $(this).find('svg').css({ 'stroke': inactiveColor, 'color': inactiveColor });
      } else {
        popover.addClass('is-open is-visible').attr('aria-hidden', 'false').fadeIn(150);
        $(this).addClass('is-open').css({
          'background': pillBg,
          'color': textColor,
          'box-shadow': 'none'
        });
        this.style.setProperty('border-radius', pillRadiusPx + 'px', 'important');
        $(this).find('svg').css({ 'stroke': textColor, 'color': textColor });
      }
    });

    // Close mockup bubble on outside click in phone screen
    $('.ntv-phone-screen').off('click.ntvMockup').on('click.ntvMockup', function (e) {
      if (!$(e.target).closest('#ntv-mockup-bubble-popover, #ntv-mockup-bubble, #ntv-mockup-more-trigger').length) {
        $('#ntv-mockup-bubble-popover, #ntv-mockup-bubble').removeClass('is-open is-visible').attr('aria-hidden', 'true').fadeOut(150);
        $('#ntv-mockup-more-trigger').removeClass('is-open').css({
          'background': 'transparent',
          'color': inactiveColor
        });
        $('#ntv-mockup-more-trigger').find('svg').css({ 'stroke': inactiveColor, 'color': inactiveColor });
      }
    });
  }

})(jQuery);
