/**
 * Nativly - Frontend Expanding Glassmorphic Navbar, Native Navigation & WooCommerce Sync
 * Author: Arsalan Jabarzare
 */

(function () {
  'use strict';

  // Set of prefetched URLs to avoid duplicate requests
  const prefetchedUrls = new Set();

  // Active progress bar timers so they can be cleanly cancelled on BFCache pageshow
  let loaderTimers = [];

  /**
   * Clear all scheduled progress bar timers
   */
  function clearLoaderTimers() {
    while (loaderTimers.length) {
      clearTimeout(loaderTimers.pop());
    }
  }

  /**
   * Get or create the top loader progress bar element
   */
  function getOrCreateLoader() {
    let loader = document.getElementById('ntv-top-loader');
    if (!loader && document.body) {
      loader = document.createElement('div');
      loader.id = 'ntv-top-loader';
      loader.setAttribute('aria-hidden', 'true');
      document.body.appendChild(loader);
    }
    return loader;
  }

  /**
   * Immediately activate #ntv-top-loader (opacity: 1, smooth staged width 35% -> 75% -> 90%)
   */
  function startTopLoader() {
    const loader = getOrCreateLoader();
    if (!loader) return;

    clearLoaderTimers();
    loader.style.transition = 'none';
    loader.style.width = '0%';
    loader.style.opacity = '1';
    // Force reflow so 0% -> 35% transitions smoothly
    void loader.offsetWidth;
    loader.style.removeProperty('transition');
    loader.style.opacity = '1';
    loader.style.width = '35%';

    loaderTimers.push(
      setTimeout(function () {
        loader.style.width = '75%';
      }, 280)
    );

    loaderTimers.push(
      setTimeout(function () {
        loader.style.width = '90%';
      }, 950)
    );
  }

  /**
   * Reset #ntv-top-loader and remove .is-loading from all nav items (BFCache & Back button safe)
   */
  function resetNavigationLoadingState(restoreInitialActive) {
    clearLoaderTimers();

    const loader = document.getElementById('ntv-top-loader');
    if (loader) {
      loader.style.transition = 'none';
      loader.style.width = '0%';
      loader.style.opacity = '0';
      void loader.offsetWidth;
      loader.style.removeProperty('transition');
    }

    const loadingItems = document.querySelectorAll('.ntv-nav-item.is-loading, .ntv-nav-link.is-loading, .ntv-bubble-item.is-loading');
    loadingItems.forEach(function (item) {
      item.classList.remove('is-loading');
    });

    if (restoreInitialActive) {
      const root = document.getElementById('ntv-navbar-root');
      if (root) {
        const allNavItems = root.querySelectorAll('.ntv-nav-item');
        allNavItems.forEach(function (item) {
          if (item.getAttribute('data-initial-active') === '1') {
            item.classList.add('is-active');
            if (!item.classList.contains('ntv-more-trigger')) {
              item.setAttribute('aria-current', 'page');
            }
          } else {
            item.classList.remove('is-active');
            item.removeAttribute('aria-current');
          }
        });
      }
    }
  }

  // BFCache Reset (Critical for iOS Safari & Android Chrome Back/Forward navigation)
  window.addEventListener('pageshow', function (event) {
    resetNavigationLoadingState(Boolean(event && event.persisted));
  });

  /**
   * Check if a URL is eligible for prefetching
   */
  function isPrefetchEligible(urlStr) {
    if (!urlStr || urlStr === '#' || urlStr.startsWith('javascript:') || urlStr.startsWith('tel:') || urlStr.startsWith('mailto:')) {
      return false;
    }

    try {
      const url = new URL(urlStr, window.location.origin);

      // Must be same origin
      if (url.origin !== window.location.origin) {
        return false;
      }

      const path = url.pathname.toLowerCase();
      const search = url.search.toLowerCase();

      // Exclude admin, login, logout, and preview modes
      if (
        path.includes('/wp-admin') ||
        path.includes('wp-login.php') ||
        search.includes('action=logout') ||
        search.includes('elementor-preview') ||
        search.includes('preview=true') ||
        search.includes('customize_changeset_uuid')
      ) {
        return false;
      }

      // Exclude WooCommerce checkout
      if (path.includes('/checkout') || search.includes('wc-api=')) {
        return false;
      }

      // Exclude static assets / uploads / file downloads
      const fileExtensions = /\.(pdf|zip|tar|gz|rar|exe|dmg|iso|mp3|mp4|avi|mov|docx?|xlsx?|pptx?|jpe?g|png|gif|webp|svg|ico)$/i;
      if (fileExtensions.test(path)) {
        return false;
      }

      return true;
    } catch (e) {
      return false;
    }
  }

  /**
   * Prefetch a URL via <link rel="prefetch">
   */
  function prefetchUrl(urlStr) {
    if (!isPrefetchEligible(urlStr) || prefetchedUrls.has(urlStr)) {
      return;
    }
    prefetchedUrls.add(urlStr);

    const link = document.createElement('link');
    link.rel = 'prefetch';
    link.href = urlStr;
    link.as = 'document';
    document.head.appendChild(link);
  }

  /**
   * Main Navbar Initialization
   */
  function initNativlyNavbar() {
    const root = document.getElementById('ntv-navbar-root');
    if (!root) {
      return;
    }

    const navItems = root.querySelectorAll('.ntv-nav-item:not(.ntv-more-trigger)');
    const moreTrigger = document.getElementById('ntv-more-trigger');
    const bubblePopover = document.getElementById('ntv-glass-bubble-popover');

    // Snapshot initial server-rendered active tab for BFCache restoration
    root.querySelectorAll('.ntv-nav-item').forEach(function (item) {
      item.setAttribute('data-initial-active', item.classList.contains('is-active') ? '1' : '0');
    });

    // Popover helper functions
    function openBubblePopover() {
      if (!bubblePopover || !moreTrigger) return;
      bubblePopover.classList.add('is-open', 'is-visible');
      bubblePopover.style.display = 'block';
      bubblePopover.setAttribute('aria-hidden', 'false');
      moreTrigger.setAttribute('aria-expanded', 'true');
      moreTrigger.classList.add('is-open');
    }

    function closeBubblePopover() {
      if (!bubblePopover || !moreTrigger) return;
      bubblePopover.classList.remove('is-open', 'is-visible');
      bubblePopover.style.display = 'none';
      bubblePopover.setAttribute('aria-hidden', 'true');
      moreTrigger.setAttribute('aria-expanded', 'false');
      moreTrigger.classList.remove('is-open');
    }

    // Close popover when clicking any bubble item link
    const bubbleLinks = document.querySelectorAll('.ntv-bubble-item');
    bubbleLinks.forEach(function (link) {
      link.addEventListener('click', function () {
        closeBubblePopover();
      });
    });

    // Attach More popover trigger
    if (moreTrigger && bubblePopover) {
      moreTrigger.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        const isOpen =
          bubblePopover.classList.contains('is-open') ||
          bubblePopover.classList.contains('is-visible') ||
          bubblePopover.style.display === 'block';

        if (isOpen) {
          closeBubblePopover();
        } else {
          openBubblePopover();
        }
      });

      // Close on outside click
      document.addEventListener('click', function (e) {
        const isOpen =
          bubblePopover.classList.contains('is-open') ||
          bubblePopover.classList.contains('is-visible') ||
          bubblePopover.style.display === 'block';

        if (isOpen) {
          if (!bubblePopover.contains(e.target) && !moreTrigger.contains(e.target)) {
            closeBubblePopover();
          }
        }
      });

      // Close on Escape key press
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' || e.key === 'Esc') {
          const isOpen =
            bubblePopover.classList.contains('is-open') ||
            bubblePopover.classList.contains('is-visible') ||
            bubblePopover.style.display === 'block';

          if (isOpen) {
            closeBubblePopover();
            moreTrigger.focus();
          }
        }
      });
    }

    // Prefetching & Native Click Listener for all Navbar and Bubble links
    const allLinks = document.querySelectorAll('.ntv-nav-item:not(.ntv-more-trigger), .ntv-nav-link, .ntv-bubble-item');

    allLinks.forEach(function (el) {
      const href = el.getAttribute('href');
      if (!href) return;

      // Prefetch on hover or touchstart
      el.addEventListener('mouseenter', function () {
        prefetchUrl(href);
      }, { passive: true });

      el.addEventListener('touchstart', function () {
        prefetchUrl(href);
      }, { passive: true });

      // Handle Click: Instant visual feedback, top progress bar & tab loading state
      el.addEventListener('click', function (e) {
        if (e.defaultPrevented) {
          return;
        }

        // Ignore non-primary clicks or modifier key combinations (Cmd/Ctrl/Shift/Alt click)
        if ((typeof e.button === 'number' && e.button !== 0) || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
          return;
        }

        // Ignore target="_blank", downloads, empty/anchor hashes, and non-HTTP schemes
        const targetAttr = (el.getAttribute('target') || '').toLowerCase();
        if (
          targetAttr === '_blank' ||
          el.hasAttribute('download') ||
          !href ||
          href === '#' ||
          href.startsWith('#') ||
          href.startsWith('javascript:') ||
          href.startsWith('mailto:') ||
          href.startsWith('tel:')
        ) {
          return;
        }

        let targetUrl;
        try {
          targetUrl = new URL(href, window.location.origin);
        } catch (err) {
          return;
        }

        // Only trigger loading UI on internal same-origin navigations
        if (targetUrl.origin !== window.location.origin) {
          return;
        }

        // If clicking currently active page
        if (targetUrl.pathname === window.location.pathname && targetUrl.search === window.location.search) {
          if (targetUrl.hash && targetUrl.hash !== window.location.hash) {
            closeBubblePopover();
            return;
          }
          e.preventDefault();
          closeBubblePopover();
          window.scrollTo({ top: 0, behavior: 'smooth' });
          return;
        }

        closeBubblePopover();

        // Clear previous active/loading classes across all navbar items
        navItems.forEach(function (sibling) {
          sibling.classList.remove('is-active', 'is-loading');
          sibling.removeAttribute('aria-current');
        });
        if (moreTrigger) {
          moreTrigger.classList.remove('is-active', 'is-loading');
        }
        document.querySelectorAll('.ntv-bubble-item.is-loading').forEach(function (bItem) {
          bItem.classList.remove('is-loading');
        });

        // Mark clicked nav item (or More trigger when clicking a bubble submenu item) as active & loading
        if (el.classList.contains('ntv-bubble-item')) {
          el.classList.add('is-loading');
          if (moreTrigger) {
            moreTrigger.classList.add('is-active', 'is-loading');
          }
        } else {
          const activeTarget = el.closest('.ntv-nav-item') || el;
          if (activeTarget && activeTarget.classList.contains('ntv-nav-item')) {
            activeTarget.classList.add('is-active', 'is-loading');
            activeTarget.setAttribute('aria-current', 'page');
          }
        }

        // Activate top glowing progress bar (35% -> 75% -> 90%)
        startTopLoader();

        // Browser executes native navigation via regular link click
      });
    });

    // Initialize Language Switcher (2-lang instant tap & 3+-lang glass dropdown)
    initLanguageSwitcher();

    // Initialize Mobile App Top Bar (scroll_morph, smart_hide, back button)
    initAppTopBar();

    // Initialize WooCommerce cart count syncing if present
    initWooCommerceSync();
  }

  /**
   * Mobile App Top Bar Controller (v3.1.0)
   * Passive scroll listener throttled via requestAnimationFrame for 60fps morphing & smart hide.
   */
  function initAppTopBar() {
    const topBar = document.getElementById('ntv-app-top-bar');
    if (!topBar) {
      return;
    }

    // Back button action
    topBar.querySelectorAll('.ntv-topbar-back-btn').forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        e.preventDefault();
        if (window.history.length > 1) {
          window.history.back();
        } else {
          const logoLink = topBar.querySelector('.ntv-topbar-logo-link');
          if (logoLink && logoLink.href) {
            window.location.href = logoLink.href;
          }
        }
      });
    });

    const styleMode = topBar.getAttribute('data-style') || 'full_width';
    const behavior = topBar.getAttribute('data-behavior') || 'sticky';
    const threshold = parseInt(topBar.getAttribute('data-scroll-threshold') || '60', 10) || 60;

    if (styleMode !== 'scroll_morph' && behavior !== 'smart_hide') {
      return;
    }

    let lastScrollY = window.scrollY || window.pageYOffset || 0;
    let ticking = false;

    function updateTopBarOnScroll() {
      const currentY = window.scrollY || window.pageYOffset || 0;

      if (styleMode === 'scroll_morph') {
        if (currentY >= threshold) {
          topBar.classList.add('is-scrolled');
        } else {
          topBar.classList.remove('is-scrolled');
        }
      }

      if (behavior === 'smart_hide' && styleMode !== 'scroll_morph') {
        if (currentY <= 24) {
          topBar.classList.remove('is-hidden');
        } else if (currentY > 64 && currentY - lastScrollY > 8) {
          topBar.classList.add('is-hidden');
        } else if (lastScrollY - currentY > 6) {
          topBar.classList.remove('is-hidden');
        }
      }

      lastScrollY = currentY;
      ticking = false;
    }

    // Run once on load for mid-page reloads / anchor jumps
    updateTopBarOnScroll();

    window.addEventListener('scroll', function () {
      if (!ticking) {
        ticking = true;
        window.requestAnimationFrame(updateTopBarOnScroll);
      }
    }, { passive: true });
  }

  /**
   * Smart Language Switcher Controller
   * - 2 languages: instant 1-tap navigation with top loader progress bar
   * - 3+ languages: toggles sleek glass language dropdown popover
   */
  function initLanguageSwitcher() {
    const triggers = document.querySelectorAll('.ntv-lang-dropdown-trigger');
    const dropdowns = document.querySelectorAll('.ntv-lang-dropdown');

    function closeAllLangDropdowns() {
      dropdowns.forEach(function (dd) {
        dd.classList.remove('is-open');
        dd.setAttribute('aria-hidden', 'true');
      });
      triggers.forEach(function (btn) {
        btn.setAttribute('aria-expanded', 'false');
        btn.classList.remove('is-open');
      });
    }

    triggers.forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        const targetId = btn.getAttribute('aria-controls');
        const dd = targetId ? document.getElementById(targetId) : null;
        if (!dd) return;

        const wasOpen = dd.classList.contains('is-open');
        closeAllLangDropdowns();
        if (!wasOpen) {
          dd.classList.add('is-open');
          dd.setAttribute('aria-hidden', 'false');
          btn.setAttribute('aria-expanded', 'true');
          btn.classList.add('is-open');
        }
      });
    });

    if (triggers.length) {
      document.addEventListener('click', function (e) {
        let inside = false;
        triggers.forEach(function (btn) {
          if (btn.contains(e.target)) inside = true;
        });
        dropdowns.forEach(function (dd) {
          if (dd.contains(e.target)) inside = true;
        });
        if (!inside) {
          closeAllLangDropdowns();
        }
      });

      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' || e.key === 'Esc') {
          closeAllLangDropdowns();
        }
      });
    }

    // Show top loader bar on instant language switch links
    document.querySelectorAll('.ntv-lang-instant-switch, .ntv-lang-dropdown-item:not(.is-current), .ntv-lang-more-pill:not(.is-current)').forEach(function (link) {
      link.addEventListener('click', function () {
        startTopLoader();
      });
    });
  }

  /**
   * Synchronize WooCommerce cart count badges from sessionStorage and WC fragment events
   */
  function initWooCommerceSync() {
    const cartBadges = document.querySelectorAll('.ntv-cart-badge');
    if (!cartBadges.length) {
      return;
    }

    try {
      const sessionData = window.sessionStorage ? window.sessionStorage.getItem('wc_fragments') : null;
      if (sessionData) {
        const fragments = JSON.parse(sessionData);
        if (fragments && fragments['span.ntv-cart-badge']) {
          updateCartBadgesFromHtml(fragments['span.ntv-cart-badge']);
        }
      }
    } catch (err) {
      // Quiet fail
    }

    if (window.jQuery) {
      window.jQuery(document.body).on('added_to_cart removed_from_cart wc_fragments_refreshed wc_fragments_loaded', function (event, fragments) {
        if (fragments && fragments['span.ntv-cart-badge']) {
          updateCartBadgesFromHtml(fragments['span.ntv-cart-badge']);
        } else {
          refreshCartBadgeFromSession();
        }
      });
    }

    window.addEventListener('wc_fragments_refreshed', function () {
      refreshCartBadgeFromSession();
    });
  }

  function updateCartBadgesFromHtml(fragmentHtml) {
    if (!fragmentHtml) return;

    const tempDiv = document.createElement('div');
    tempDiv.innerHTML = fragmentHtml.trim();
    const newBadge = tempDiv.firstElementChild;
    if (!newBadge) return;

    const count = parseInt(newBadge.getAttribute('data-count'), 10) || 0;
    const text = newBadge.textContent || '0';

    updateBadges(count, text);
  }

  function refreshCartBadgeFromSession() {
    try {
      const sessionData = window.sessionStorage ? window.sessionStorage.getItem('wc_fragments') : null;
      if (sessionData) {
        const fragments = JSON.parse(sessionData);
        if (fragments && fragments['span.ntv-cart-badge']) {
          updateCartBadgesFromHtml(fragments['span.ntv-cart-badge']);
        }
      }
    } catch (e) {
      // Quiet fail
    }
  }

  function updateBadges(count, text) {
    const cartBadges = document.querySelectorAll('.ntv-cart-badge');
    cartBadges.forEach(function (badge) {
      badge.setAttribute('data-count', count);
      badge.textContent = text;
      if (count > 0) {
        badge.classList.remove('is-empty');
        badge.style.display = 'inline-flex';
      } else {
        badge.classList.add('is-empty');
        badge.style.display = 'none';
      }
    });
  }

  // Run on DOMContentLoaded or immediately
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initNativlyNavbar);
  } else {
    initNativlyNavbar();
  }
})();
