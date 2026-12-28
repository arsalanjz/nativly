<?php
/**
 * Frontend Expanding Pill Glassmorphic Navbar Component
 *
 * @package Nativly
 * @author  Arsalan Jabarzare
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class NTV_Navbar
 *
 * Handles frontend rendering, dynamic inline styling, smart active tab detection,
 * script loader optimization bypassing, and visibility rules for the expanding glassmorphic navigation bar.
 */
class NTV_Navbar {

	/**
	 * Singleton instance.
	 *
	 * @var NTV_Navbar|null
	 */
	private static $instance = null;

	/**
	 * Retrieve singleton instance.
	 *
	 * @return NTV_Navbar
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->init_hooks();
	}

	/**
	 * Initialize WordPress actions and filters.
	 *
	 * @return void
	 */
	private function init_hooks() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_body_open', array( $this, 'render_navbar' ), 5 );
		add_action( 'wp_footer', array( $this, 'render_navbar' ), 90 );
		add_filter( 'script_loader_tag', array( $this, 'add_no_optimize_attributes' ), 10, 2 );
		add_filter( 'body_class', array( $this, 'add_body_classes' ) );
	}

	/**
	 * Reliable check for whether Elementor is active.
	 *
	 * @return bool
	 */
	public static function is_elementor_active() {
		return defined( 'ELEMENTOR_VERSION' ) || did_action( 'elementor/loaded' ) || class_exists( '\Elementor\Plugin' );
	}

	/**
	 * Reliable check for whether Elementor Pro is active.
	 *
	 * @return bool
	 */
	public static function is_elementor_pro_active() {
		return defined( 'ELEMENTOR_PRO_VERSION' ) || did_action( 'elementor_pro/init' ) || class_exists( '\ElementorPro\Plugin' );
	}

	/**
	 * Add Nativly helper classes to frontend body tag when active.
	 *
	 * @param array<int,string> $classes Existing body classes.
	 * @return array<int,string> Modified body classes.
	 */
	public function add_body_classes( $classes ) {
		if ( ! is_array( $classes ) || ! $this->should_display() ) {
			return $classes;
		}

		$settings = NTV_Core::get_settings();
		if ( ! empty( $settings['hide_theme_header'] ) || ! empty( $settings['hide_mobile_header'] ) ) {
			$classes[] = 'ntv-hide-mobile-header';
		}

		return array_values( array_unique( $classes ) );
	}

	/**
	 * Build sanitized CSS selector list for hiding Elementor, Elementor Pro, EHF, and theme mobile headers.
	 *
	 * @param array<string,mixed> $settings Plugin settings array.
	 * @return string Sanitized comma-separated CSS selectors.
	 */
	public static function get_mobile_header_selectors( array $settings = array() ) {
		if ( empty( $settings ) ) {
			$settings = NTV_Core::get_settings();
		}

		$selectors = array(
			'header.elementor-location-header',
			'[data-elementor-type="header"]',
			'.elementor-location-header',
			'.ehf-header #masthead',
			'.ehf-header header',
			'.elementor-sticky--active[data-elementor-type="header"]',
			'[data-elementor-type="header"] + .elementor-sticky__spacer',
			'header.site-header',
			'#masthead',
			'#site-header',
			'.site-header',
			'.kadence-header',
			'.kadence-sticky-header',
			'#mobile-header',
			'.ast-mobile-header-wrap',
			'.main-header-bar',
			'.woodmart-header-wrapper',
			'.whb-header',
		);

		$custom_raw = isset( $settings['custom_header_selector'] ) ? trim( (string) $settings['custom_header_selector'] ) : '';
		if ( '' !== $custom_raw ) {
			$custom_clean = wp_strip_all_tags( $custom_raw );
			$custom_clean = str_replace( array( '<', '{', '}', ';', '@', '\\', '`', "\0", "\r", "\n" ), '', $custom_clean );
			$custom_clean = trim( $custom_clean, " \t\n\r\0\x0B," );
			if ( '' !== $custom_clean ) {
				$selectors[] = $custom_clean;
			}
		}

		return implode( ', ', array_unique( $selectors ) );
	}

	/**
	 * Mark Nativly frontend scripts with cache-plugin bypass attributes.
	 *
	 * Prevents delay/defer optimization by WP Rocket, LiteSpeed, Autoptimize, etc.,
	 * ensuring the navbar renders instantly without popping in seconds later.
	 *
	 * @param string $tag    HTML script tag.
	 * @param string $handle Script handle.
	 * @return string Modified script tag.
	 */
	public function add_no_optimize_attributes( $tag, $handle ) {
		if ( in_array( $handle, array( 'ntv-frontend', 'ntv-install-prompt' ), true ) ) {
			if ( false === strpos( $tag, 'data-no-optimize' ) ) {
				$tag = str_replace( '<script ', '<script data-no-optimize="1" data-no-defer="1" data-cfasync="false" ', $tag );
			}
		}
		return $tag;
	}

	/**
	 * Check if navbar should be displayed on current page and for current user.
	 *
	 * @return bool True if navbar is allowed to display.
	 */
	public function should_display() {
		// 1. Strictly bypass in administrative areas, customizer, and page builders.
		if ( NTV_Core::is_editor_or_preview() ) {
			return false;
		}

		$settings = NTV_Core::get_settings();

		// 2. User Authentication & Role Visibility Rules.
		$user_visibility = isset( $settings['user_visibility'] ) ? $settings['user_visibility'] : 'all';
		$is_logged_in    = is_user_logged_in();

		if ( 'logged_in' === $user_visibility && ! $is_logged_in ) {
			return false;
		}

		if ( 'guests' === $user_visibility && $is_logged_in ) {
			return false;
		}

		if ( 'roles' === $user_visibility ) {
			if ( ! $is_logged_in ) {
				return false;
			}
			$allowed_roles = isset( $settings['allowed_roles'] ) && is_array( $settings['allowed_roles'] ) ? $settings['allowed_roles'] : array();
			$current_user  = wp_get_current_user();
			$user_roles    = (array) $current_user->roles;
			$has_role      = (bool) array_intersect( $user_roles, $allowed_roles );
			if ( ! $has_role ) {
				return false;
			}
		}

		// 3. Page Targeting Rules.
		$current_id     = (int) get_queried_object_id();
		$targeting_mode = isset( $settings['page_targeting_mode'] ) ? $settings['page_targeting_mode'] : 'global';

		if ( 'specific' === $targeting_mode ) {
			$specific_ids = isset( $settings['specific_page_ids'] ) && is_array( $settings['specific_page_ids'] ) ? array_map( 'intval', $settings['specific_page_ids'] ) : array();
			if ( ! in_array( $current_id, $specific_ids, true ) ) {
				return false;
			}
		} else {
			// Global mode: check exclusions.
			$excluded_ids = isset( $settings['excluded_page_ids'] ) && is_array( $settings['excluded_page_ids'] ) ? array_map( 'intval', $settings['excluded_page_ids'] ) : array();
			if ( in_array( $current_id, $excluded_ids, true ) ) {
				return false;
			}
		}

		// 4. WooCommerce Cart & Checkout Exclusions.
		if ( function_exists( 'is_cart' ) && ! empty( $settings['exclude_on_cart'] ) && is_cart() ) {
			return false;
		}
		if ( function_exists( 'is_checkout' ) && ! empty( $settings['exclude_on_checkout'] ) && is_checkout() ) {
			return false;
		}

		// 5. Custom URL / Path Exclusions (supports wildcards, e.g. /landing-*, /campaign, https://example.com/promo/).
		if ( ! empty( $settings['excluded_urls'] ) ) {
			$raw_patterns = explode( "\n", str_replace( "\r", '', (string) $settings['excluded_urls'] ) );
			$current_url  = self::get_current_request_url();
			$current_path = (string) wp_parse_url( $current_url, PHP_URL_PATH );
			$current_path = '/' . ltrim( $current_path, '/' );

			foreach ( $raw_patterns as $pattern ) {
				$pattern = trim( $pattern );
				if ( empty( $pattern ) ) {
					continue;
				}

				// If pattern is a full URL.
				if ( 0 === strpos( $pattern, 'http://' ) || 0 === strpos( $pattern, 'https://' ) ) {
					if ( fnmatch( $pattern, $current_url, FNM_CASEFOLD ) || fnmatch( trailingslashit( $pattern ), trailingslashit( $current_url ), FNM_CASEFOLD ) ) {
						return false;
					}
				} else {
					// Relative path pattern.
					$normalized_pattern = '/' . ltrim( $pattern, '/' );
					if ( fnmatch( $normalized_pattern, $current_path, FNM_CASEFOLD ) || fnmatch( trailingslashit( $normalized_pattern ), trailingslashit( $current_path ), FNM_CASEFOLD ) ) {
						return false;
					}
					// Also test wildcard matching on raw pattern.
					if ( fnmatch( $pattern, $current_path, FNM_CASEFOLD ) ) {
						return false;
					}
				}
			}
		}

		/**
		 * Filter whether Nativly navbar should display on frontend.
		 *
		 * @param bool $should_display Whether to show navbar.
		 */
		return (bool) apply_filters( 'ntv_navbar_should_display', true );
	}

	/**
	 * Enqueue frontend styles, scripts, and inject dynamic CSS variables.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		if ( ! $this->should_display() ) {
			return;
		}

		$cache_version = (string) get_option( 'ntv_cache_version', NTV_VERSION );

		// Enqueue Frontend CSS.
		wp_enqueue_style(
			'ntv-frontend',
			NTV_URL . 'assets/css/ntv-frontend.css',
			array(),
			$cache_version
		);

		// Dynamic CSS Custom Properties.
		$custom_css = $this->generate_dynamic_css();
		if ( ! empty( $custom_css ) ) {
			wp_add_inline_style( 'ntv-frontend', $custom_css );
		}

		// Enqueue Frontend JS.
		wp_enqueue_script(
			'ntv-frontend',
			NTV_URL . 'assets/js/ntv-frontend.js',
			array(),
			$cache_version,
			true
		);

		// Localize script data.
		wp_localize_script(
			'ntv-frontend',
			'ntvFrontendData',
			array(
				'isRTL'          => is_rtl(),
				'hasWooCommerce' => class_exists( 'WooCommerce' ),
				'cartCount'      => class_exists( 'NTV_WooCommerce' ) ? NTV_WooCommerce::get_cart_count() : 0,
			)
		);
	}

	/**
	 * Generate dynamic CSS custom properties based on plugin settings.
	 *
	 * @return string Minified CSS variables string.
	 */
	private function generate_dynamic_css() {
		$settings = NTV_Core::get_settings();

		$preset_style        = ! empty( $settings['preset_style'] )
			? (string) $settings['preset_style']
			: ( ! empty( $settings['active_preset'] ) ? (string) $settings['active_preset'] : 'frosted_dark' );

		$active_pill_bg      = ! empty( $settings['active_pill_bg'] ) ? $settings['active_pill_bg'] : '#0066FF';
		$active_text_color   = ! empty( $settings['active_text_color'] ) ? $settings['active_text_color'] : '#FFFFFF';
		$inactive_icon_color = ! empty( $settings['inactive_icon_color'] ) ? $settings['inactive_icon_color'] : 'rgba(255, 255, 255, 0.86)';
		$glass_bg_color      = ! empty( $settings['glass_bg_color'] ) ? $settings['glass_bg_color'] : 'rgba(15, 18, 26, 0.86)';
		$glass_border_color  = ! empty( $settings['glass_border_color'] ) ? $settings['glass_border_color'] : 'rgba(255, 255, 255, 0.14)';

		// Heal stale opaque/navy DB values when Apple Liquid Glass preset is active.
		if ( 'liquid_glass' === $preset_style ) {
			if ( preg_match( '/rgba\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)\s*,\s*([0-9.]+)\s*\)/i', $glass_bg_color, $m ) ) {
				$r_c = (int) $m[1];
				$b_c = (int) $m[3];
				$a_c = (float) $m[4];
				if ( $a_c > 0.50 || ( $b_c - $r_c ) > 20 ) {
					$glass_bg_color = 'rgba(28, 28, 30, 0.28)';
				}
			} elseif ( 0 === strpos( trim( $glass_bg_color ), '#' ) ) {
				$glass_bg_color = 'rgba(28, 28, 30, 0.28)';
			}
		}
		// Dual Unit (% | px) computations for Blur, Navbar Radius, Active Pill Radius, and Bottom Offset.
		$blur_unit = ( isset( $settings['blur_unit'] ) && 'px' === $settings['blur_unit'] ) ? 'px' : '%';
		$blur_raw  = isset( $settings['glass_blur'] ) ? (int) $settings['glass_blur'] : 50;
		if ( 'px' === $blur_unit ) {
			$glass_blur = min( 40, max( 0, $blur_raw ) );
		} else {
			$blur_percent = min( 100, max( 0, $blur_raw ) );
			$glass_blur   = (int) round( ( $blur_percent / 100 ) * 40 );
		}

		$radius_unit = ( isset( $settings['radius_unit'] ) && 'px' === $settings['radius_unit'] ) ? 'px' : '%';
		$radius_raw  = isset( $settings['border_radius'] ) ? (int) $settings['border_radius'] : 100;
		if ( 'px' === $radius_unit ) {
			$border_radius = min( 50, max( 0, $radius_raw ) );
		} elseif ( $radius_raw >= 100 ) {
			$border_radius = 999;
		} else {
			$border_radius = (int) round( ( min( 100, max( 0, $radius_raw ) ) / 100 ) * 50 );
		}

		$pill_radius_unit = ( isset( $settings['pill_radius_unit'] ) && 'px' === $settings['pill_radius_unit'] ) ? 'px' : '%';
		$pill_radius_raw  = isset( $settings['pill_border_radius'] ) ? (int) $settings['pill_border_radius'] : 100;
		if ( 'px' === $pill_radius_unit ) {
			$pill_border_radius = min( 50, max( 0, $pill_radius_raw ) );
		} elseif ( $pill_radius_raw >= 100 ) {
			$pill_border_radius = 999;
		} else {
			$pill_border_radius = (int) round( ( min( 100, max( 0, $pill_radius_raw ) ) / 100 ) * 50 );
		}

		$offset_unit = ( isset( $settings['bottom_offset_unit'] ) && 'px' === $settings['bottom_offset_unit'] ) ? 'px' : '%';
		$offset_raw  = isset( $settings['mobile_bottom_offset'] ) ? (int) $settings['mobile_bottom_offset'] : ( isset( $settings['bottom_offset'] ) ? (int) $settings['bottom_offset'] : 25 );
		if ( 'px' === $offset_unit ) {
			$bottom_offset = min( 60, max( 0, $offset_raw ) );
		} else {
			$offset_percent = min( 100, max( 0, $offset_raw ) );
			$bottom_offset  = (int) round( ( $offset_percent / 100 ) * 48 );
		}

		$body_bottom_padding = isset( $settings['body_bottom_padding'] ) ? (int) $settings['body_bottom_padding'] : 85;
		$custom_width        = ! empty( $settings['navbar_custom_width'] ) ? $settings['navbar_custom_width'] : '90%';

		// Custom Font @font-face injection when font_mode === 'custom'.
		$font_mode       = isset( $settings['font_mode'] ) ? (string) $settings['font_mode'] : 'site';
		$custom_font_url = ! empty( $settings['custom_font_url'] ) ? esc_url_raw( trim( (string) $settings['custom_font_url'] ) ) : '';
		$has_custom_font = ( 'custom' === $font_mode && '' !== $custom_font_url );

		$css = '';
		if ( $has_custom_font ) {
			$font_path   = strtolower( (string) wp_parse_url( $custom_font_url, PHP_URL_PATH ) );
			$font_format = 'woff2';
			if ( '.ttf' === substr( $font_path, -4 ) ) {
				$font_format = 'truetype';
			} elseif ( '.woff' === substr( $font_path, -5 ) ) {
				$font_format = 'woff';
			}
			$safe_font_url = str_replace( array( "'", '"', ')', '(', ';', "\r", "\n" ), '', $custom_font_url );
			$css          .= "@font-face {\n";
			$css          .= "\tfont-family: 'NativlyCustomFont';\n";
			$css          .= "\tsrc: url('" . esc_url( $safe_font_url ) . "') format('" . esc_attr( $font_format ) . "');\n";
			$css          .= "\tfont-display: swap;\n";
			$css          .= "}\n";
		}

		$css .= ":root {\n";
		if ( $has_custom_font ) {
			$css .= "\t--ntv-font-family: 'NativlyCustomFont', sans-serif;\n";
		}
		$css .= "\t--ntv-active-bg: " . esc_attr( $active_pill_bg ) . ";\n";
		$css .= "\t--ntv-active-pill-bg: " . esc_attr( $active_pill_bg ) . ";\n";
		$css .= "\t--ntv-active-text: " . esc_attr( $active_text_color ) . ";\n";
		$css .= "\t--ntv-inactive-color: " . esc_attr( $inactive_icon_color ) . ";\n";
		$css .= "\t--ntv-inactive-icon: " . esc_attr( $inactive_icon_color ) . ";\n";
		$css .= "\t--ntv-glass-bg: " . esc_attr( $glass_bg_color ) . ";\n";
		$css .= "\t--ntv-glass-border: " . esc_attr( $glass_border_color ) . ";\n";
		$css .= "\t--ntv-glass-blur: " . esc_attr( (string) $glass_blur ) . "px;\n";
		$css .= "\t--ntv-blur: " . esc_attr( (string) $glass_blur ) . "px;\n";
		$css .= "\t--ntv-radius: " . esc_attr( (string) $border_radius ) . "px;\n";
		$css .= "\t--ntv-border-radius: " . esc_attr( (string) $border_radius ) . "px;\n";
		$css .= "\t--ntv-pill-radius: " . esc_attr( (string) $pill_border_radius ) . "px;\n";
		$css .= "\t--ntv-bottom-offset: " . esc_attr( (string) $bottom_offset ) . "px;\n";
		$css .= "\t--ntv-body-padding: " . esc_attr( (string) $body_bottom_padding ) . "px;\n";
		$css .= "\t--ntv-custom-width: " . esc_attr( $custom_width ) . ";\n";
		$css .= "\t--ntv-badge-bg: #EF4444;\n";
		$css .= "\t--ntv-badge-text: #FFFFFF;\n";

		// PWA Custom Styling CSS Variables.
		if ( ! empty( $settings['pwa_custom_style_enable'] ) ) {
			$pwa_blur_raw = isset( $settings['pwa_blur'] ) ? (int) $settings['pwa_blur'] : 50;
			$pwa_blur_px  = (int) round( ( min( 100, max( 0, $pwa_blur_raw ) ) / 100 ) * 40 );
			$pwa_bg       = ! empty( $settings['pwa_bg_color'] ) ? $settings['pwa_bg_color'] : 'rgba(18, 20, 28, 0.95)';
			$pwa_text     = ! empty( $settings['pwa_text_color'] ) ? $settings['pwa_text_color'] : '#ffffff';
			$pwa_btn_bg   = ! empty( $settings['pwa_btn_bg'] ) ? $settings['pwa_btn_bg'] : '#00a8e8';
			$pwa_btn_text = ! empty( $settings['pwa_btn_text'] ) ? $settings['pwa_btn_text'] : '#ffffff';
		} else {
			$pwa_blur_px  = $glass_blur;
			$pwa_bg       = $glass_bg_color;
			$pwa_text     = '#ffffff';
			$pwa_btn_bg   = $active_pill_bg;
			$pwa_btn_text = $active_text_color;
		}

		$css .= "\t--ntv-pwa-bg: " . esc_attr( $pwa_bg ) . ";\n";
		$css .= "\t--ntv-pwa-text: " . esc_attr( $pwa_text ) . ";\n";
		$css .= "\t--ntv-pwa-btn-bg: " . esc_attr( $pwa_btn_bg ) . ";\n";
		$css .= "\t--ntv-pwa-btn-text: " . esc_attr( $pwa_btn_text ) . ";\n";
		$css .= "\t--ntv-pwa-blur: " . esc_attr( (string) $pwa_blur_px ) . "px;\n";

		// Mobile App Top Bar CSS Custom Properties (v3.1.0).
		$tb_bg           = ! empty( $settings['top_bar_bg_color'] ) ? (string) $settings['top_bar_bg_color'] : 'rgba(255, 255, 255, 0.88)';
		$tb_scrolled_bg  = ! empty( $settings['top_bar_scrolled_bg_color'] ) ? (string) $settings['top_bar_scrolled_bg_color'] : 'rgba(255, 255, 255, 0.96)';
		$tb_icon         = ! empty( $settings['top_bar_icon_color'] ) ? (string) $settings['top_bar_icon_color'] : '#111827';
		$tb_scrolled_ico = ! empty( $settings['top_bar_scrolled_icon_color'] ) ? (string) $settings['top_bar_scrolled_icon_color'] : '#111827';
		$tb_blur         = isset( $settings['top_bar_blur'] ) ? min( 30, max( 0, (int) $settings['top_bar_blur'] ) ) : 16;
		$tb_logo_h       = isset( $settings['top_bar_logo_height'] ) ? min( 48, max( 20, (int) $settings['top_bar_logo_height'] ) ) : 32;
		$tb_r_tl         = isset( $settings['top_bar_radius_tl'] ) ? max( 0, (int) $settings['top_bar_radius_tl'] ) : 0;
		$tb_r_tr         = isset( $settings['top_bar_radius_tr'] ) ? max( 0, (int) $settings['top_bar_radius_tr'] ) : 0;
		$tb_r_br         = isset( $settings['top_bar_radius_br'] ) ? max( 0, (int) $settings['top_bar_radius_br'] ) : 20;
		$tb_r_bl         = isset( $settings['top_bar_radius_bl'] ) ? max( 0, (int) $settings['top_bar_radius_bl'] ) : 20;

		$css .= "\t--ntv-topbar-bg: " . esc_attr( $tb_bg ) . ";\n";
		$css .= "\t--ntv-topbar-scrolled-bg: " . esc_attr( $tb_scrolled_bg ) . ";\n";
		$css .= "\t--ntv-topbar-icon: " . esc_attr( $tb_icon ) . ";\n";
		$css .= "\t--ntv-topbar-scrolled-icon: " . esc_attr( $tb_scrolled_ico ) . ";\n";
		$css .= "\t--ntv-topbar-blur: " . esc_attr( (string) $tb_blur ) . "px;\n";
		$css .= "\t--ntv-topbar-logo-h: " . esc_attr( (string) $tb_logo_h ) . "px;\n";
		$css .= "\t--ntv-topbar-radius: " . esc_attr( "{$tb_r_tl}px {$tb_r_tr}px {$tb_r_br}px {$tb_r_bl}px" ) . ";\n";
		$css .= "}\n";

		// Full Inline Critical CSS (Perfmatters / LiteSpeed RUCSS instant rendering).
		$desktop_position = isset( $settings['desktop_position'] ) ? $settings['desktop_position'] : 'hidden';

		if ( 'hidden' === $desktop_position ) {
			$css .= "@media (max-width: 768px) { body { padding-bottom: var(--ntv-body-padding, 85px) !important; } }\n";
		} else {
			$css .= "body { padding-bottom: var(--ntv-body-padding, 85px) !important; }\n";
		}
		$css .= ".ntv-glass-nav-container { position: fixed !important; bottom: var(--ntv-bottom-offset, 16px) !important; left: 50% !important; transform: translateX(-50%) !important; z-index: 2147483647 !important; display: flex !important; justify-content: center !important; align-items: center !important; opacity: 1 !important; visibility: visible !important; box-sizing: border-box !important; pointer-events: none !important; width: auto; max-width: 100%; }\n";
		$css .= ".ntv-glass-nav-container.ntv-desktop-hidden { display: none !important; }\n";
		$css .= "@media (max-width: 768px) { .ntv-glass-nav-container.ntv-desktop-hidden { display: flex !important; } }\n";

		// Desktop Display & Protection (min-width: 769px)
		if ( 'hidden' === $desktop_position ) {
			$css .= "@media (min-width: 769px) {\n";
			$css .= "\t.ntv-glass-nav-container, #ntv-glass-navbar, #ntv-glass-bubble-popover, .ntv-glass-bubble-popover, .ntv-bubble-popover, #ntv-lang-floating-switcher, .ntv-lang-floating-switcher, #ntv-install-prompt-banner, .ntv-install-prompt-banner, #ntv-install-card, .ntv-glass-install-card, #ntv-ios-guide-modal, #ntv-ios-modal-backdrop, .ntv-ios-backdrop, .ntv-pwa-container, #ntv-pwa-toast-container {\n";
			$css .= "\t\tdisplay: none !important;\n";
			$css .= "\t\tvisibility: hidden !important;\n";
			$css .= "\t\topacity: 0 !important;\n";
			$css .= "\t\tpointer-events: none !important;\n";
			$css .= "\t}\n";
			$css .= "}\n";
		} else {
			$css .= "@media (min-width: 769px) { .ntv-glass-nav-container.ntv-desktop-top { top: var(--ntv-bottom-offset, 16px) !important; bottom: auto !important; } .ntv-glass-nav-container.ntv-desktop-bottom { bottom: var(--ntv-bottom-offset, 16px) !important; top: auto !important; } }\n";
			$css .= "@media (min-width: 769px) { #ntv-install-prompt-banner, .ntv-install-prompt-banner, #ntv-install-card, .ntv-glass-install-card, #ntv-ios-guide-modal, #ntv-ios-modal-backdrop, .ntv-ios-backdrop, .ntv-pwa-container, #ntv-pwa-toast-container { display: none !important; visibility: hidden !important; opacity: 0 !important; pointer-events: none !important; } }\n";
		}
		$css .= ".ntv-glass-nav-container.ntv-width-auto { width: auto; max-width: calc(100vw - 32px); }\n";
		$css .= ".ntv-glass-nav-container.ntv-width-full { width: calc(100% - 24px) !important; max-width: 600px; }\n";
		$css .= ".ntv-glass-nav-container.ntv-width-full .ntv-glass-nav { width: 100% !important; }\n";
		$css .= ".ntv-glass-nav-container.ntv-width-full .ntv-nav-list { width: 100% !important; justify-content: space-around !important; }\n";
		$css .= ".ntv-glass-nav-container.ntv-width-custom { width: var(--ntv-custom-width, 90%) !important; max-width: 600px; }\n";
		$css .= ".ntv-glass-nav-container.ntv-width-custom .ntv-glass-nav { width: 100% !important; }\n";
		$css .= ".ntv-glass-nav-container.ntv-width-custom .ntv-nav-list { width: 100% !important; justify-content: space-around !important; }\n";
		$css .= "#ntv-navbar-root, #ntv-glass-navbar, .ntv-nav-item, .ntv-nav-link, .ntv-nav-label, .ntv-label, .ntv-more-trigger, .ntv-bubble-item, .ntv-bubble-item-title, #ntv-pwa-toast-container, #ntv-install-prompt-banner, #ntv-install-prompt-banner button, .ntv-install-title, .ntv-install-desc, #ntv-ios-guide-modal, #ntv-ios-guide-modal button, .ntv-ios-title, .ntv-ios-subtitle, .ntv-ios-step, .ntv-glass-toast, .ntv-toast-text, .ntv-toast-action { font-family: var(--ntv-font-family, inherit) !important; }\n";
		$css .= "#ntv-navbar-root #ntv-glass-navbar, .ntv-glass-nav { position: relative !important; display: inline-flex !important; align-items: center !important; justify-content: center !important; pointer-events: auto !important; background: var(--ntv-glass-bg) !important; border: 1px solid var(--ntv-glass-border, rgba(255, 255, 255, 0.14)) !important; border-radius: var(--ntv-radius, 999px) !important; padding: 6px !important; box-shadow: 0 12px 36px rgba(0, 0, 0, 0.35), 0 2px 8px rgba(0, 0, 0, 0.15) !important; -webkit-backdrop-filter: blur(var(--ntv-glass-blur, 20px)) saturate(180%) !important; backdrop-filter: blur(var(--ntv-glass-blur, 20px)) saturate(180%) !important; box-sizing: border-box !important; font-family: var(--ntv-font-family, inherit) !important; overflow: visible !important; }\n";
		$css .= "#ntv-navbar-root.ntv-preset-liquid_glass #ntv-glass-navbar, .ntv-preset-liquid_glass .ntv-glass-nav, .ntv-preset-liquid_glass .ntv-glass-bubble-popover, #ntv-lang-floating-switcher.ntv-preset-liquid_glass .ntv-lang-floating-btn, .ntv-preset-liquid_glass .ntv-lang-floating { background: rgba(28, 28, 30, 0.28) !important; border: 1px solid var(--ntv-glass-border, rgba(255, 255, 255, 0.28)) !important; -webkit-backdrop-filter: blur(var(--ntv-glass-blur, 20px)) saturate(180%) brightness(1.06) !important; backdrop-filter: blur(var(--ntv-glass-blur, 20px)) saturate(180%) brightness(1.06) !important; box-shadow: inset 0 1.5px 1px rgba(255, 255, 255, 0.52), inset 0 -1px 1px rgba(255, 255, 255, 0.14), 0 14px 36px rgba(0, 0, 0, 0.34) !important; }\n";
		$css .= ".ntv-preset-liquid_glass .ntv-glass-nav::before { content: '' !important; position: absolute !important; inset: 0 !important; border-radius: inherit !important; pointer-events: none !important; background: linear-gradient(135deg, rgba(255,255,255,0.28) 0%, rgba(255,255,255,0.04) 38%, rgba(255,255,255,0) 62%, rgba(255,255,255,0.14) 100%) !important; z-index: 0 !important; }\n";
		$css .= ".ntv-preset-liquid_glass .ntv-nav-list { position: relative !important; z-index: 1 !important; background: transparent !important; }\n";
		$css .= ".ntv-preset-material_you .ntv-glass-nav { -webkit-backdrop-filter: blur(var(--ntv-glass-blur, 8px)) !important; backdrop-filter: blur(var(--ntv-glass-blur, 8px)) !important; box-shadow: 0 6px 20px rgba(15, 23, 42, 0.10), 0 1px 4px rgba(15, 23, 42, 0.06) !important; }\n";
		$css .= ".ntv-preset-minimal_mono .ntv-glass-nav { box-shadow: 0 12px 32px rgba(0, 0, 0, 0.48) !important; }\n";
		$css .= ".ntv-nav-list { display: flex !important; flex-direction: row !important; align-items: center !important; justify-content: space-around !important; list-style: none !important; margin: 0 !important; padding: 0 !important; gap: 4px !important; box-sizing: border-box !important; background: transparent !important; }\n";
		$css .= ".ntv-nav-item { list-style: none !important; margin: 0 !important; padding: 0 12px !important; display: inline-flex !important; align-items: center !important; justify-content: center !important; gap: 7px !important; line-height: 1 !important; height: 44px !important; min-width: 44px !important; border-radius: var(--ntv-pill-radius, 999px) !important; color: var(--ntv-inactive-icon, rgba(255, 255, 255, 0.86)) !important; text-decoration: none !important; font-family: var(--ntv-font-family, inherit) !important; font-size: 13.5px !important; font-weight: 600 !important; white-space: nowrap !important; cursor: pointer !important; background: transparent !important; border: none !important; outline: none !important; box-sizing: border-box !important; position: relative !important; }\n";
		$css .= ".ntv-nav-link { display: inline-flex !important; align-items: center !important; justify-content: center !important; gap: 7px !important; line-height: 1 !important; text-decoration: none !important; border-radius: var(--ntv-pill-radius, 999px) !important; white-space: nowrap !important; font-family: var(--ntv-font-family, inherit) !important; }\n";
		$css .= "#ntv-glass-navbar a.ntv-nav-item:not(.is-active), .ntv-nav-item:not(.is-active), .ntv-nav-item:not(.is-active).ntv-nav-link, .ntv-nav-item:not(.is-active) .ntv-nav-link { color: var(--ntv-inactive-icon) !important; }\n";
		$css .= ".ntv-nav-item:not(.is-active) .ntv-nav-icon, .ntv-nav-item:not(.is-active) .ntv-icon-wrap, .ntv-nav-item:not(.is-active) .ntv-nav-icon svg, .ntv-nav-item:not(.is-active) .ntv-icon-wrap svg { color: var(--ntv-inactive-icon) !important; stroke: var(--ntv-inactive-icon) !important; }\n";
		$css .= ".ntv-nav-item:not(.is-active) .ntv-nav-label, .ntv-nav-item:not(.is-active) .ntv-label { display: none !important; max-width: 0 !important; opacity: 0 !important; overflow: hidden !important; }\n";
		$css .= "#ntv-glass-navbar a.ntv-nav-item.is-active, .ntv-nav-item.is-active, .ntv-nav-item.is-active .ntv-nav-link { background: var(--ntv-active-bg, #0066FF) !important; color: var(--ntv-active-text, #FFFFFF) !important; border-radius: var(--ntv-pill-radius, 999px) !important; box-shadow: none !important; }\n";
		$css .= ".ntv-nav-item.is-active .ntv-nav-icon, .ntv-nav-item.is-active .ntv-icon-wrap, .ntv-nav-item.is-active .ntv-nav-icon svg, .ntv-nav-item.is-active .ntv-icon-wrap svg { color: var(--ntv-active-text, #FFFFFF) !important; stroke: var(--ntv-active-text, #FFFFFF) !important; }\n";
		$css .= ".ntv-preset-liquid_glass #ntv-glass-navbar a.ntv-nav-item.is-active, .ntv-preset-liquid_glass .ntv-nav-item.is-active, .ntv-preset-liquid_glass .ntv-nav-item.is-active .ntv-nav-link { box-shadow: inset 0 1px 0.5px rgba(255, 255, 255, 0.50), inset 0 -1px 1px rgba(0, 0, 0, 0.15) !important; border: 1px solid rgba(255, 255, 255, 0.22) !important; }\n";
		$css .= ".ntv-nav-item.is-active { padding: 0 18px !important; }\n";
		$css .= ".ntv-nav-label, .ntv-label { display: inline-flex !important; align-items: center !important; height: 22px !important; line-height: 1 !important; margin: 0 !important; padding: 2px 0 0 0 !important; vertical-align: middle !important; font-size: 13px !important; font-weight: 600 !important; }\n";
		$css .= ".ntv-nav-item.is-active .ntv-nav-label, .ntv-nav-item.is-active .ntv-label { display: inline-flex !important; align-items: center !important; height: 22px !important; line-height: 1 !important; margin: 0 !important; padding: 2px 0 0 0 !important; vertical-align: middle !important; font-size: 13px !important; font-weight: 600 !important; color: var(--ntv-active-text, #FFFFFF) !important; opacity: 1 !important; max-width: 140px !important; }\n";
		$css .= ".ntv-nav-icon, .ntv-icon-wrap { position: relative !important; display: inline-flex !important; align-items: center !important; justify-content: center !important; width: 22px !important; height: 22px !important; line-height: 0 !important; flex-shrink: 0 !important; color: inherit !important; overflow: visible !important; }\n";
		$css .= ".ntv-nav-icon svg, .ntv-icon-wrap svg { display: block !important; width: 20px !important; height: 20px !important; margin: 0 !important; stroke: currentColor !important; fill: none !important; stroke-width: 2.2 !important; }\n";
		$css .= ".ntv-cart-badge, .ntv-badge { position: absolute !important; top: -7px !important; right: -9px !important; left: auto !important; min-width: 16px !important; height: 16px !important; padding: 0 4px !important; border-radius: 999px !important; font-size: 10px !important; font-weight: 700 !important; line-height: 16px !important; text-align: center !important; background: #ef4444 !important; color: #ffffff !important; border: 1.5px solid rgba(18, 18, 24, 0.9) !important; box-sizing: border-box !important; z-index: 5 !important; pointer-events: none !important; display: inline-flex !important; align-items: center !important; justify-content: center !important; }\n";
		$css .= "[dir='rtl'] .ntv-cart-badge, .rtl .ntv-cart-badge { right: auto !important; left: -9px !important; }\n";
		$css .= ".ntv-cart-badge.is-empty, .ntv-badge.is-empty { display: none !important; }\n";
		$css .= "@keyframes ntvSpin { to { transform: rotate(360deg); } }\n";
		$css .= "@keyframes ntvLoadingPulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.78; } }\n";
		$css .= "#ntv-top-loader { position: fixed !important; top: 0 !important; left: 0 !important; height: 3px !important; width: 0%; background: var(--ntv-active-pill-bg, #0066ff) !important; box-shadow: 0 0 10px var(--ntv-active-pill-bg, #0066ff) !important; z-index: 2147483647 !important; opacity: 0; pointer-events: none !important; transition: width 0.35s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.2s ease !important; }\n";
		$css .= ".ntv-nav-item.is-loading { animation: ntvLoadingPulse 0.9s ease-in-out infinite !important; }\n";
		$css .= ".ntv-nav-item.is-loading::after { content: '' !important; display: inline-block !important; width: 12px !important; height: 12px !important; margin-inline-start: 6px !important; border: 2px solid transparent !important; border-top-color: currentColor !important; border-inline-end-color: currentColor !important; border-radius: 50% !important; flex-shrink: 0 !important; box-sizing: border-box !important; animation: ntvSpin 0.65s linear infinite !important; }\n";
		$css .= ".ntv-glass-bubble-popover, .ntv-bubble-popover { position: fixed !important; bottom: calc(var(--ntv-bottom-offset, 16px) + 74px + env(safe-area-inset-bottom, 0px)) !important; left: 50% !important; transform: translateX(-50%) translateY(12px) scale(0.95) !important; z-index: 2147483647 !important; width: max-content !important; min-width: 200px !important; max-width: calc(100vw - 32px) !important; padding: 12px !important; border-radius: 22px !important; background: var(--ntv-glass-bg, rgba(18, 18, 24, 0.88)) !important; backdrop-filter: blur(var(--ntv-glass-blur, 20px)) !important; -webkit-backdrop-filter: blur(var(--ntv-glass-blur, 20px)) !important; border: 1px solid var(--ntv-glass-border, rgba(255, 255, 255, 0.14)) !important; box-shadow: 0 16px 40px rgba(0, 0, 0, 0.35) !important; opacity: 0 !important; visibility: hidden !important; pointer-events: none !important; transition: opacity 0.25s ease, transform 0.28s cubic-bezier(0.22, 1, 0.36, 1), visibility 0.25s !important; }\n";
		$css .= ".ntv-glass-bubble-popover.is-open, .ntv-glass-bubble-popover.is-visible, .ntv-bubble-popover.is-open, .ntv-bubble-popover.is-visible { display: block !important; opacity: 1 !important; visibility: visible !important; pointer-events: auto !important; transform: translateX(-50%) translateY(0) scale(1) !important; }\n";
		// PWA Install Prompt & iOS Guide Critical Rules
		$css .= ".ntv-ios-guide-modal[aria-hidden='true'], .ntv-ios-guide-modal:not(.is-visible), .ntv-ios-backdrop:not(.is-visible), #ntv-ios-guide-modal:not(.is-visible), #ntv-ios-modal-backdrop:not(.is-visible), .ntv-install-prompt-banner[aria-hidden='true'], .ntv-install-prompt-banner:not(.is-visible) { display: none !important; opacity: 0 !important; visibility: hidden !important; pointer-events: none !important; }\n";
		$css .= "#ntv-ios-guide-modal.is-visible, #ntv-ios-guide-modal.ntv-ios-guide-modal.is-visible, #ntv-ios-modal-backdrop.is-visible, .ntv-ios-guide-modal.is-visible, .ntv-ios-backdrop.is-visible { position: fixed !important; inset: 0 !important; top: 0 !important; left: 0 !important; right: 0 !important; bottom: 0 !important; width: 100vw !important; height: 100vh !important; z-index: 2147483647 !important; display: flex !important; align-items: center !important; justify-content: center !important; background: rgba(10, 10, 18, 0.78) !important; backdrop-filter: blur(10px) !important; -webkit-backdrop-filter: blur(10px) !important; padding: 20px !important; box-sizing: border-box !important; opacity: 1 !important; visibility: visible !important; pointer-events: auto !important; }\n";
		$css .= ".ntv-ios-modal-card { background: var(--ntv-pwa-bg, rgba(18, 20, 28, 0.96)) !important; color: var(--ntv-pwa-text, #ffffff) !important; border: 1px solid rgba(255, 255, 255, 0.16) !important; border-radius: 24px !important; padding: 24px 20px !important; width: 100% !important; max-width: 350px !important; margin: auto !important; box-shadow: 0 24px 60px rgba(0, 0, 0, 0.6) !important; position: relative !important; transform: none !important; text-align: center !important; box-sizing: border-box !important; -webkit-backdrop-filter: blur(var(--ntv-pwa-blur, 20px)) saturate(180%) !important; backdrop-filter: blur(var(--ntv-pwa-blur, 20px)) saturate(180%) !important; }\n";
		$css .= ".ntv-install-card { background: var(--ntv-pwa-bg, rgba(18, 20, 28, 0.96)) !important; color: var(--ntv-pwa-text, #ffffff) !important; border: 1px solid rgba(255, 255, 255, 0.16) !important; border-radius: 24px !important; padding: 24px 20px !important; width: calc(100vw - 32px) !important; max-width: 360px !important; margin: auto !important; box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5) !important; position: relative !important; box-sizing: border-box !important; text-align: start !important; -webkit-backdrop-filter: blur(var(--ntv-pwa-blur, 20px)) saturate(180%) !important; backdrop-filter: blur(var(--ntv-pwa-blur, 20px)) saturate(180%) !important; }\n";
		$css .= ".ntv-ios-steps { display: flex !important; flex-direction: column !important; gap: 12px !important; margin: 16px 0 20px 0 !important; padding: 0 !important; text-align: start !important; }\n";
		$css .= ".ntv-ios-step { display: flex !important; align-items: center !important; gap: 12px !important; background: rgba(255, 255, 255, 0.06) !important; border: 1px solid rgba(255, 255, 255, 0.08) !important; padding: 12px 14px !important; border-radius: 14px !important; margin: 0 !important; text-align: start !important; color: var(--ntv-pwa-text, #ffffff) !important; font-size: 13px !important; line-height: 1.4 !important; box-sizing: border-box !important; }\n";
		$css .= ".ntv-step-num { width: 24px !important; height: 24px !important; border-radius: 50% !important; background: var(--ntv-pwa-btn-bg, var(--ntv-active-bg, #0047FF)) !important; color: var(--ntv-pwa-btn-text, #FFFFFF) !important; display: inline-flex !important; align-items: center !important; justify-content: center !important; font-weight: 700 !important; font-size: 12px !important; flex-shrink: 0 !important; }\n";
		$css .= ".ntv-ios-got-it, .ntv-ios-got-it-btn { width: 100% !important; display: block !important; padding: 12px 20px !important; background: var(--ntv-pwa-btn-bg, var(--ntv-active-bg, #0047FF)) !important; color: var(--ntv-pwa-btn-text, #ffffff) !important; border: none !important; border-radius: 12px !important; font-size: 14px !important; font-weight: 700 !important; cursor: pointer !important; box-shadow: none !important; text-align: center !important; }\n";
		$css .= ".ntv-modal-close, .ntv-install-close-x { position: absolute !important; top: 12px !important; left: 14px !important; right: auto !important; background: transparent !important; border: none !important; color: rgba(255, 255, 255, 0.65) !important; font-size: 22px !important; line-height: 1 !important; cursor: pointer !important; padding: 4px !important; border-radius: 50% !important; z-index: 10 !important; }\n";
		$css .= "[dir='ltr'] .ntv-modal-close, [dir='ltr'] .ntv-install-close-x, .ntv-install-card[dir='ltr'] .ntv-install-close-x, .ntv-ios-modal-card[dir='ltr'] .ntv-modal-close { left: auto !important; right: 14px !important; }\n";
		$css .= ".ntv-install-header { display: flex !important; flex-direction: row !important; align-items: center !important; justify-content: flex-start !important; gap: 14px !important; text-align: start !important; padding-inline-end: 24px !important; margin-bottom: 12px !important; }\n";
		$css .= ".ntv-install-text, .ntv-install-info { flex: 1 !important; text-align: start !important; }\n";
		$css .= ".ntv-install-title, .ntv-ios-title { color: var(--ntv-pwa-text, #ffffff) !important; font-size: 15px !important; font-weight: 700 !important; margin: 0 0 4px 0 !important; text-align: start !important; display: block !important; }\n";
		$css .= ".ntv-install-desc, .ntv-ios-subtitle { color: var(--ntv-pwa-text, #ffffff) !important; font-size: 12.5px !important; line-height: 1.6 !important; margin: 0 !important; text-align: start !important; opacity: 0.9 !important; }\n";
		$css .= "#ntv-lang-floating-switcher { position: fixed !important; top: calc(14px + env(safe-area-inset-top, 0px)) !important; z-index: 2147483646 !important; font-family: var(--ntv-font-family, inherit) !important; }\n";
		$css .= "#ntv-lang-floating-switcher.ntv-pos-top-right { right: 14px !important; left: auto !important; }\n";
		$css .= "#ntv-lang-floating-switcher.ntv-pos-top-left { left: 14px !important; right: auto !important; }\n";
		$css .= ".ntv-install-actions { display: flex !important; align-items: center !important; justify-content: stretch !important; gap: 10px !important; margin-top: 14px !important; width: 100% !important; }\n";
		$css .= ".ntv-install-actions .ntv-btn-primary, .ntv-install-actions .ntv-install-btn-primary, #ntv-install-confirm-btn { flex: 2 !important; text-align: center !important; justify-content: center !important; background: var(--ntv-pwa-btn-bg, var(--ntv-active-bg, #0047FF)) !important; color: var(--ntv-pwa-btn-text, #ffffff) !important; border: none !important; box-shadow: none !important; }\n";
		$css .= ".ntv-install-actions .ntv-btn-secondary, .ntv-install-actions .ntv-install-btn-secondary, #ntv-install-dismiss-btn { flex: 1 !important; text-align: center !important; justify-content: center !important; }\n";
		$css .= ".ntv-more-trigger:not(.is-active) .ntv-nav-label, .ntv-more-item:not(.is-active) .ntv-nav-label, .ntv-more-trigger:not(.is-active) .ntv-label, .ntv-more-item:not(.is-active) .ntv-label { display: none !important; max-width: 0 !important; opacity: 0 !important; overflow: hidden !important; }\n";
		$css .= ".ntv-more-item.is-open, .ntv-more-item.is-active, .ntv-more-item.is-open .ntv-nav-link, #ntv-more-trigger.is-open, #ntv-more-trigger.is-active, .ntv-more-trigger.is-open, .ntv-more-trigger.is-active { background: var(--ntv-active-pill-bg, var(--ntv-active-bg, #0047FF)) !important; color: var(--ntv-active-text, #FFFFFF) !important; border-radius: var(--ntv-pill-radius, 999px) !important; box-shadow: none !important; }\n";
		$css .= ".ntv-more-item.is-open svg, .ntv-more-item.is-active svg, #ntv-more-trigger.is-open svg, #ntv-more-trigger.is-active svg, .ntv-more-trigger.is-open svg, .ntv-more-trigger.is-active svg { color: var(--ntv-active-text, #FFFFFF) !important; stroke: var(--ntv-active-text, #FFFFFF) !important; }\n";
		$css .= ".ntv-more-item.is-open:not(.is-active) .ntv-nav-label, #ntv-more-trigger.is-open:not(.is-active) .ntv-nav-label, .ntv-more-trigger.is-open:not(.is-active) .ntv-nav-label { display: none !important; max-width: 0 !important; opacity: 0 !important; overflow: hidden !important; }\n";
		$css .= ".ntv-bubble-item { color: var(--ntv-inactive-icon, var(--ntv-inactive-color, rgba(255, 255, 255, 0.75))) !important; }\n";
		$css .= ".ntv-glass-toast, #ntv-update-toast { background: var(--ntv-glass-bg, rgba(18, 18, 24, 0.92)) !important; border: 1px solid var(--ntv-glass-border, rgba(255, 255, 255, 0.16)) !important; color: var(--ntv-inactive-icon, var(--ntv-inactive-color, #FFFFFF)) !important; }\n";
		$css .= ".ntv-toast-text, .ntv-sw-toast-text { color: var(--ntv-inactive-icon, var(--ntv-inactive-color, #FFFFFF)) !important; }\n";
		$css .= "#ntv-update-btn, .ntv-toast-action { background: var(--ntv-active-pill-bg, var(--ntv-active-bg, #0047FF)) !important; color: var(--ntv-active-text, #FFFFFF) !important; }\n";

		// Mobile Header Hiding inside #ntv-critical-inline-css (Elementor, Elementor Pro, EHF & Popular Themes).
		if ( ! empty( $settings['hide_theme_header'] ) || ! empty( $settings['hide_mobile_header'] ) ) {
			$header_selectors = self::get_mobile_header_selectors( $settings );
			if ( ! empty( $header_selectors ) ) {
				$hide_rules = 'display: none !important; visibility: hidden !important; height: 0 !important; overflow: hidden !important; margin: 0 !important; padding: 0 !important;';
				$device     = isset( $settings['hide_header_device'] ) ? (string) $settings['hide_header_device'] : 'mobile';
				if ( 'mobile_tablet' === $device ) {
					$css .= '@media (max-width: 1024px) { ' . $header_selectors . ' { ' . $hide_rules . " } }\n";
				} elseif ( 'all' === $device ) {
					$css .= $header_selectors . ' { ' . $hide_rules . " }\n";
				} else {
					$css .= '@media (max-width: 768px) { ' . $header_selectors . ' { ' . $hide_rules . " } }\n";
				}
			}
		}

		// Mobile App Top Bar Critical Inline CSS (strictly mobile max-width: 768px).
		if ( ! empty( $settings['top_bar_enable'] ) ) {
			$css .= "@media (min-width: 769px) { #ntv-app-top-bar { display: none !important; visibility: hidden !important; pointer-events: none !important; } }\n";
			$css .= "@media (max-width: 768px) {\n";
			$css .= "\t#ntv-app-top-bar { position: fixed !important; top: 0 !important; left: 0 !important; right: 0 !important; z-index: 2147483645 !important; display: grid !important; grid-template-columns: 1fr auto 1fr !important; align-items: center !important; column-gap: 8px !important; min-height: 54px !important; padding: calc(6px + env(safe-area-inset-top, 0px)) 14px 6px 14px !important; box-sizing: border-box !important; background: var(--ntv-topbar-bg, rgba(255,255,255,0.88)) !important; color: var(--ntv-topbar-icon, #111827) !important; border-radius: var(--ntv-topbar-radius, 0 0 20px 20px) !important; -webkit-backdrop-filter: blur(var(--ntv-topbar-blur, 16px)) saturate(180%) !important; backdrop-filter: blur(var(--ntv-topbar-blur, 16px)) saturate(180%) !important; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08) !important; transition: all 0.32s cubic-bezier(0.22, 1, 0.36, 1) !important; font-family: var(--ntv-font-family, inherit) !important; }\n";
			$css .= "\t#ntv-app-top-bar.ntv-topbar-behavior-static { position: relative !important; }\n";
			$css .= "\t#ntv-app-top-bar.ntv-topbar-style-floating_pill { top: calc(10px + env(safe-area-inset-top, 0px)) !important; left: 14px !important; right: 14px !important; padding: 6px 12px !important; border: 1px solid rgba(255, 255, 255, 0.24) !important; box-shadow: 0 10px 28px rgba(0, 0, 0, 0.14) !important; }\n";
			$css .= "\t#ntv-app-top-bar.ntv-topbar-style-logo_only { background: transparent !important; border: none !important; box-shadow: none !important; -webkit-backdrop-filter: none !important; backdrop-filter: none !important; }\n";
			$css .= "\t#ntv-app-top-bar.ntv-topbar-style-scroll_morph { background: transparent !important; border: 1px solid transparent !important; box-shadow: none !important; -webkit-backdrop-filter: none !important; backdrop-filter: none !important; }\n";
			$css .= "\t#ntv-app-top-bar.ntv-topbar-style-scroll_morph.is-scrolled { background: var(--ntv-topbar-scrolled-bg, rgba(255,255,255,0.96)) !important; color: var(--ntv-topbar-scrolled-icon, #111827) !important; -webkit-backdrop-filter: blur(var(--ntv-topbar-blur, 16px)) saturate(180%) !important; backdrop-filter: blur(var(--ntv-topbar-blur, 16px)) saturate(180%) !important; box-shadow: 0 10px 28px rgba(0, 0, 0, 0.14) !important; border-radius: var(--ntv-topbar-radius, 0 0 20px 20px) !important; }\n";
			$css .= "\t#ntv-app-top-bar.ntv-topbar-style-scroll_morph.ntv-morph-floating_pill.is-scrolled { top: calc(10px + env(safe-area-inset-top, 0px)) !important; left: 14px !important; right: 14px !important; padding: 6px 12px !important; border: 1px solid rgba(255, 255, 255, 0.28) !important; }\n";
			$css .= "\t#ntv-app-top-bar.is-hidden { transform: translateY(-130%) !important; opacity: 0 !important; pointer-events: none !important; }\n";
			$css .= "\t#ntv-app-top-bar .ntv-topbar-center { display: flex !important; align-items: center !important; justify-content: center !important; min-width: 0 !important; }\n";
			$css .= "\t#ntv-app-top-bar .ntv-topbar-logo-link { position: relative !important; display: inline-flex !important; align-items: center !important; justify-content: center !important; text-decoration: none !important; color: inherit !important; }\n";
			$css .= "\t#ntv-app-top-bar .ntv-topbar-logo-img { height: var(--ntv-topbar-logo-h, 32px) !important; width: auto !important; max-width: 170px !important; object-fit: contain !important; display: block !important; transition: opacity 0.28s ease !important; }\n";
			$css .= "\t#ntv-app-top-bar .ntv-topbar-logo-scrolled { position: absolute !important; inset: 0 !important; margin: auto !important; opacity: 0 !important; pointer-events: none !important; }\n";
			$css .= "\t#ntv-app-top-bar.is-scrolled.ntv-has-dual-logo .ntv-topbar-logo-primary { opacity: 0 !important; }\n";
			$css .= "\t#ntv-app-top-bar.is-scrolled.ntv-has-dual-logo .ntv-topbar-logo-scrolled { opacity: 1 !important; }\n";
			$css .= "\t#ntv-app-top-bar .ntv-topbar-slot { display: flex !important; align-items: center !important; position: relative !important; min-width: 0 !important; }\n";
			$css .= "\t#ntv-app-top-bar .ntv-topbar-slot-left { justify-content: flex-start !important; }\n";
			$css .= "\t#ntv-app-top-bar .ntv-topbar-slot-right { justify-content: flex-end !important; }\n";
			$css .= "\t#ntv-app-top-bar .ntv-topbar-btn, #ntv-app-top-bar .ntv-topbar-back, #ntv-app-top-bar .ntv-topbar-lang, #ntv-app-top-bar .ntv-topbar-action, #ntv-app-top-bar .ntv-topbar-action-btn { min-width: 36px !important; height: 36px !important; border-radius: 999px !important; display: inline-flex !important; align-items: center !important; justify-content: center !important; gap: 5px !important; padding: 0 10px !important; box-sizing: border-box !important; cursor: pointer !important; text-decoration: none !important; color: inherit !important; background: rgba(128, 128, 128, 0.16) !important; background: color-mix(in srgb, currentColor 12%, transparent) !important; border: 1px solid rgba(128, 128, 128, 0.24) !important; border: 1px solid color-mix(in srgb, currentColor 20%, transparent) !important; -webkit-backdrop-filter: blur(10px) !important; backdrop-filter: blur(10px) !important; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08) !important; transition: transform 0.16s ease, background-color 0.2s ease, border-color 0.2s ease, opacity 0.2s ease !important; -webkit-tap-highlight-color: transparent !important; }\n";
			$css .= "\t#ntv-app-top-bar .ntv-topbar-back, #ntv-app-top-bar .ntv-topbar-back-btn, #ntv-app-top-bar .ntv-topbar-action, #ntv-app-top-bar .ntv-topbar-search-btn { width: 36px !important; padding: 0 !important; }\n";
			$css .= "\t#ntv-app-top-bar .ntv-topbar-btn:hover, #ntv-app-top-bar .ntv-topbar-back:hover, #ntv-app-top-bar .ntv-topbar-lang:hover, #ntv-app-top-bar .ntv-topbar-action:hover { background: rgba(128, 128, 128, 0.24) !important; background: color-mix(in srgb, currentColor 20%, transparent) !important; }\n";
			$css .= "\t#ntv-app-top-bar .ntv-topbar-btn:active, #ntv-app-top-bar .ntv-topbar-back:active, #ntv-app-top-bar .ntv-topbar-lang:active, #ntv-app-top-bar .ntv-topbar-action:active { transform: scale(0.92) !important; background: rgba(128, 128, 128, 0.28) !important; background: color-mix(in srgb, currentColor 24%, transparent) !important; }\n";
			$css .= "\t#ntv-app-top-bar .ntv-topbar-btn svg, #ntv-app-top-bar .ntv-topbar-back svg, #ntv-app-top-bar .ntv-topbar-lang svg, #ntv-app-top-bar .ntv-topbar-action svg { width: 18px !important; height: 18px !important; stroke: currentColor !important; fill: none !important; stroke-width: 2.2 !important; display: block !important; }\n";
			$css .= "\t#ntv-app-top-bar .ntv-topbar-lang .ntv-lang-code-badge, #ntv-app-top-bar .ntv-topbar-lang .ntv-lang-code-text { font-size: 12px !important; font-weight: 700 !important; line-height: 1 !important; }\n";
			$css .= "\tbody.rtl #ntv-app-top-bar .ntv-topbar-back svg, [dir='rtl'] .ntv-topbar-back svg, #ntv-app-top-bar[dir='rtl'] .ntv-topbar-back svg { transform: scaleX(-1) !important; }\n";
			$css .= "\t[dir='ltr'] .ntv-topbar-back svg, #ntv-app-top-bar[dir='ltr'] .ntv-topbar-back svg { transform: none !important; }\n";
			$css .= "}\n";
		}

		// View transitions feature.
		if ( ! empty( $settings['enable_view_transitions'] ) ) {
			$css .= "@view-transition { navigation: auto; }\n";
		}

		return $css;
	}

	/**
	 * Prepare and filter menu items based on user login state and item-level permissions.
	 *
	 * @return array Processed list of displayable items.
	 */
	public function get_display_items() {
		$settings     = NTV_Core::get_settings();
		$menu_source  = isset( $settings['menu_source'] ) ? $settings['menu_source'] : 'custom';
		$raw_items    = array();
		$is_logged_in = is_user_logged_in();
		$current_user = wp_get_current_user();
		$user_roles   = (array) $current_user->roles;

		if ( 'wp_menu' === $menu_source && ! empty( $settings['wp_nav_menu_id'] ) ) {
			$wp_items = wp_get_nav_menu_items( (int) $settings['wp_nav_menu_id'] );
			if ( is_array( $wp_items ) ) {
				foreach ( $wp_items as $wp_item ) {
					$icon_slug = get_post_meta( $wp_item->ID, '_ntv_icon', true );
					if ( empty( $icon_slug ) ) {
						$icon_slug = 'compass';
					}

					$raw_items[] = array(
						'id'         => 'ntv-wp-item-' . (int) $wp_item->ID,
						'title'      => (string) $wp_item->title,
						'url'        => (string) $wp_item->url,
						'icon_type'  => 'lucide',
						'icon'       => (string) $icon_slug,
						'custom_svg' => (string) get_post_meta( $wp_item->ID, '_ntv_custom_svg', true ),
						'badge_type' => (string) get_post_meta( $wp_item->ID, '_ntv_badge_type', true ),
						'badge_text' => (string) get_post_meta( $wp_item->ID, '_ntv_badge_text', true ),
						'visibility' => 'all',
						'roles'      => array(),
					);
				}
			}
		} else {
			$current_lang = class_exists( 'NTV_I18n' ) ? NTV_I18n::get_current_language() : '';
			if ( '' !== $current_lang && ! empty( $settings['nav_items_by_lang'][ $current_lang ] ) && is_array( $settings['nav_items_by_lang'][ $current_lang ] ) ) {
				$raw_items = $settings['nav_items_by_lang'][ $current_lang ];
			} else {
				$raw_items = isset( $settings['menu_items'] ) && is_array( $settings['menu_items'] ) ? $settings['menu_items'] : array();
			}
		}

		$hide_cart = ! empty( $settings['hide_cart_for_guests'] ) && ! $is_logged_in;
		$display_items = array();

		foreach ( $raw_items as $item ) {
			$visibility = isset( $item['visibility'] ) ? $item['visibility'] : 'all';

			if ( 'logged_in' === $visibility && ! $is_logged_in ) {
				continue;
			}
			if ( ( 'guests' === $visibility || 'logged_out' === $visibility ) && $is_logged_in ) {
				continue;
			}
			if ( 'roles' === $visibility ) {
				if ( ! $is_logged_in ) {
					continue;
				}
				$allowed_roles = isset( $item['roles'] ) && is_array( $item['roles'] ) ? $item['roles'] : array();
				if ( ! empty( $allowed_roles ) && ! array_intersect( $user_roles, $allowed_roles ) ) {
					continue;
				}
			}

			// Automatic cart tab hiding for guests if option is enabled.
			if ( $hide_cart ) {
				$badge_type = isset( $item['badge_type'] ) ? $item['badge_type'] : '';
				$item_url   = isset( $item['url'] ) ? strtolower( (string) $item['url'] ) : '';
				$is_cart    = ( 'wc_cart_count' === $badge_type || 'cart' === $badge_type );

				if ( ! $is_cart && class_exists( 'WooCommerce' ) && function_exists( 'wc_get_page_permalink' ) ) {
					$cart_permalink = wc_get_page_permalink( 'cart' );
					if ( $cart_permalink ) {
						$cart_path = trailingslashit( strtolower( (string) wp_parse_url( $cart_permalink, PHP_URL_PATH ) ) );
						$cur_path  = trailingslashit( strtolower( (string) wp_parse_url( $item_url, PHP_URL_PATH ) ) );
						if ( ! empty( $cart_path ) && $cart_path === $cur_path ) {
							$is_cart = true;
						}
					}
				}
				if ( ! $is_cart && ( false !== strpos( $item_url, '/cart' ) || false !== strpos( $item_url, 'cart' ) ) ) {
					$is_cart = true;
				}
				if ( $is_cart ) {
					continue;
				}
			}

			$display_items[] = $item;
		}

		return $display_items;
	}

	/**
	 * Retrieve normalized current request URL.
	 *
	 * @return string Current normalized URL.
	 */
	public static function get_current_request_url() {
		if ( isset( $GLOBALS['wp'] ) && is_object( $GLOBALS['wp'] ) && isset( $GLOBALS['wp']->request ) ) {
			return home_url( (string) $GLOBALS['wp']->request );
		}

		$req_uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		return home_url( $req_uri );
	}

	/**
	 * Smart Active Tab Detection Engine.
	 *
	 * Calculates whether a specific item matches the current page URL, WooCommerce state,
	 * or hierarchical post archive/single relationship.
	 *
	 * @param array $item Menu item data.
	 * @return bool True if active.
	 */
	public function is_item_active( $item ) {
		if ( empty( $item['url'] ) ) {
			return false;
		}

		$item_url     = trailingslashit( strtok( (string) $item['url'], '?' ) );
		$current_url  = trailingslashit( strtok( self::get_current_request_url(), '?' ) );
		$current_path = trailingslashit( (string) wp_parse_url( $current_url, PHP_URL_PATH ) ?: '/' );
		$item_path    = trailingslashit( (string) wp_parse_url( $item_url, PHP_URL_PATH ) ?: '/' );
		$home_path    = trailingslashit( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) ?: '/' );
		$home_url     = trailingslashit( home_url( '/' ) );
		$lang_homes   = class_exists( 'NTV_I18n' ) ? NTV_I18n::get_home_paths() : array( $home_path, '/' );

		// Home detection (including multilingual language-prefixed homepages like /en/, /fa/, /ar/):
		// ONLY active when strictly on that language's front page/root — NEVER falsely match subpages like /en/shop/.
		$is_home_item = ( $item_url === $home_url || in_array( $item_path, $lang_homes, true ) );
		if ( $is_home_item ) {
			if ( $current_path === $item_path ) {
				return true;
			}
			return ( ( is_front_page() || is_home() ) && in_array( $current_path, $lang_homes, true ) );
		}

		// Priority 1: Exact URL or Path Match (for non-home items).
		if ( $current_url === $item_url || ( ! empty( $item_path ) && $item_path === $current_path ) ) {
			return true;
		}

		// Priority 2: WooCommerce Smart Mappings.
		if ( class_exists( 'WooCommerce' ) ) {
			// Shop tab activation for Shop, Product Category, Tag, or Single Product.
			if ( function_exists( 'is_shop' ) && function_exists( 'wc_get_page_permalink' ) ) {
				$shop_permalink = wc_get_page_permalink( 'shop' );
				if ( $shop_permalink ) {
					$shop_path = trailingslashit( wp_parse_url( $shop_permalink, PHP_URL_PATH ) ?: '' );
					if ( ! empty( $shop_path ) && $item_path === $shop_path ) {
						if ( is_shop() || is_product_category() || is_product_tag() || is_singular( 'product' ) ) {
							return true;
						}
					}
				}
			}

			// My Account tab activation for Account endpoints.
			if ( function_exists( 'is_account_page' ) && function_exists( 'wc_get_page_permalink' ) ) {
				$account_permalink = wc_get_page_permalink( 'myaccount' );
				if ( $account_permalink ) {
					$account_path = trailingslashit( wp_parse_url( $account_permalink, PHP_URL_PATH ) ?: '' );
					if ( ! empty( $account_path ) && $item_path === $account_path && is_account_page() ) {
						return true;
					}
				}
			}

			// Cart tab activation.
			if ( function_exists( 'is_cart' ) && function_exists( 'wc_get_page_permalink' ) ) {
				$cart_permalink = wc_get_page_permalink( 'cart' );
				if ( $cart_permalink ) {
					$cart_path = trailingslashit( wp_parse_url( $cart_permalink, PHP_URL_PATH ) ?: '' );
					if ( ! empty( $cart_path ) && $item_path === $cart_path && is_cart() ) {
						return true;
					}
				}
			}
		}

		// Priority 3: Hierarchy & CPT Archive / Single Mappings (strictly non-home items).
		if ( ! empty( $item_path ) && ! in_array( $item_path, $lang_homes, true ) && ! empty( $current_path ) ) {
			// Check if current path starts with item path (child page or nested taxonomy/archive).
			if ( 0 === strpos( $current_path, $item_path ) ) {
				return true;
			}

			// Check post ancestors if on a singular page.
			if ( function_exists( 'is_singular' ) && is_singular() ) {
				$post_id   = get_the_ID();
				$ancestors = function_exists( 'get_post_ancestors' ) ? get_post_ancestors( $post_id ) : array();
				if ( ! empty( $ancestors ) ) {
					foreach ( $ancestors as $ancestor_id ) {
						$ancestor_url = trailingslashit( (string) get_permalink( $ancestor_id ) );
						if ( $ancestor_url === $item_url ) {
							return true;
						}
					}
				}
			}
		}

		return false;
	}

	/**
	 * Render inner visual badge for a language switcher button or item.
	 *
	 * Supports all 3 styles: 'code' (FA/EN), 'globe' (globe/languages/globe-2 SVG), and 'flag' (img or emoji).
	 *
	 * @param array<string,mixed> $lang       Language data entry from NTV_I18n::get_languages().
	 * @param string              $style      Display style: 'code', 'globe', or 'flag'.
	 * @param string              $globe_icon Globe SVG slug: 'globe', 'languages', or 'globe-2'.
	 * @param bool                $show_code  Whether to also show short code next to globe/flag in dropdowns.
	 * @return string HTML markup.
	 */
	private function render_lang_badge_html( array $lang, $style = 'code', $globe_icon = 'globe', $show_code = false ) {
		$short_code = ! empty( $lang['short_code'] ) ? (string) $lang['short_code'] : strtoupper( substr( (string) ( $lang['code'] ?? 'EN' ), 0, 2 ) );
		$flag_url   = ! empty( $lang['flag_url'] ) ? (string) $lang['flag_url'] : '';
		$flag_emoji = ! empty( $lang['flag_emoji'] ) ? (string) $lang['flag_emoji'] : '🌐';

		if ( 'globe' === $style ) {
			$allowed_globes = array( 'globe', 'languages', 'globe-2' );
			$icon_slug      = in_array( $globe_icon, $allowed_globes, true ) ? $globe_icon : 'globe';
			$svg            = NTV_Icons::get_icon_svg( $icon_slug );
			$html           = '<span class="ntv-icon-wrap ntv-nav-icon ntv-lang-globe-icon" aria-hidden="true">' . $svg . '</span>';
			if ( $show_code ) {
				$html .= '<span class="ntv-lang-code-text">' . esc_html( $short_code ) . '</span>';
			}
			return $html;
		}

		if ( 'flag' === $style ) {
			if ( '' !== $flag_url ) {
				$html = '<span class="ntv-lang-flag-circle" aria-hidden="true"><img src="' . esc_url( $flag_url ) . '" alt="' . esc_attr( $short_code ) . '" width="20" height="20" loading="eager"></span>';
			} else {
				$html = '<span class="ntv-lang-flag-circle ntv-lang-flag-emoji" aria-hidden="true">' . esc_html( $flag_emoji ) . '</span>';
			}
			if ( $show_code ) {
				$html .= '<span class="ntv-lang-code-text">' . esc_html( $short_code ) . '</span>';
			}
			return $html;
		}

		// Default: 'code' (uppercase 2-letter language badge).
		return '<span class="ntv-lang-code-badge">' . esc_html( $short_code ) . '</span>';
	}

	/**
	 * Render an optional left or right action slot inside the Mobile App Top Bar.
	 *
	 * @param string                   $slot_type        One of 'none', 'back_btn', 'lang_switcher', 'search_link'.
	 * @param bool                     $is_home          Whether current page is homepage.
	 * @param bool                     $is_rtl           Whether current page direction is RTL.
	 * @param bool                     $has_languages    Whether >= 2 languages are active.
	 * @param array<int, array<string, mixed>> $languages Active language list.
	 * @param bool                     $is_two_languages Whether exactly 2 languages are active.
	 * @param array<string, mixed>|null $current_lang    Current language entry.
	 * @param array<string, mixed>|null $target_lang     Alternate language entry (for 2-language mode).
	 * @param string                   $lang_style       Language display style ('code', 'globe', 'flag').
	 * @param string                   $lang_globe_icon  Globe SVG slug.
	 * @param string                   $slot_side        'left' or 'right'.
	 * @return string HTML markup.
	 */
	private function render_top_bar_slot_html( $slot_type, $is_home, $is_rtl, $has_languages, array $languages, $is_two_languages, $current_lang, $target_lang, $lang_style, $lang_globe_icon, $slot_side ) {
		$slot_class = 'ntv-topbar-slot ntv-topbar-slot-' . sanitize_html_class( $slot_side );

		if ( 'back_btn' === $slot_type ) {
			if ( $is_home ) {
				return '<div class="' . esc_attr( $slot_class ) . ' ntv-topbar-slot-empty"></div>';
			}
			// Canonical left-pointing chevron (←); CSS strictly flips via scaleX(-1) in RTL (→) and keeps none in LTR (←).
			$arrow_path = '<polyline points="15 18 9 12 15 6"></polyline>';
			$label      = $is_rtl ? __( 'بازگشت', 'nativly' ) : __( 'Back', 'nativly' );
			return '<div class="' . esc_attr( $slot_class ) . '"><button type="button" class="ntv-topbar-btn ntv-topbar-action-btn ntv-topbar-back ntv-topbar-back-btn" aria-label="' . esc_attr( $label ) . '" title="' . esc_attr( $label ) . '"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">' . $arrow_path . '</svg></button></div>';
		}

		if ( 'search_link' === $slot_type ) {
			$label = $is_rtl ? __( 'جستجو', 'nativly' ) : __( 'Search', 'nativly' );
			$svg   = NTV_Icons::get_icon_svg( 'search' );
			return '<div class="' . esc_attr( $slot_class ) . '"><a href="' . esc_url( home_url( '/?s=' ) ) . '" class="ntv-topbar-btn ntv-topbar-action-btn ntv-topbar-action ntv-topbar-search-btn" aria-label="' . esc_attr( $label ) . '" title="' . esc_attr( $label ) . '">' . $svg . '</a></div>';
		}

		if ( 'lang_switcher' === $slot_type && $has_languages ) {
			if ( $is_two_languages && null !== $target_lang ) {
				return '<div class="' . esc_attr( $slot_class ) . '"><a href="' . esc_url( $target_lang['url'] ) . '" class="ntv-topbar-btn ntv-topbar-action-btn ntv-topbar-lang ntv-topbar-lang-btn ntv-lang-instant-switch" aria-label="' . esc_attr( $target_lang['name'] ) . '" title="' . esc_attr( $target_lang['name'] ) . '">' . $this->render_lang_badge_html( $target_lang, $lang_style, $lang_globe_icon, false ) . '</a></div>';
			}
			if ( null !== $current_lang ) {
				$dd_id = 'ntv-topbar-lang-dropdown-' . sanitize_html_class( $slot_side );
				$html  = '<div class="' . esc_attr( $slot_class ) . '">';
				$html .= '<button type="button" class="ntv-topbar-btn ntv-topbar-action-btn ntv-topbar-lang ntv-topbar-lang-btn ntv-lang-dropdown-trigger" aria-haspopup="true" aria-expanded="false" aria-controls="' . esc_attr( $dd_id ) . '" title="' . esc_attr( $current_lang['name'] ) . '">' . $this->render_lang_badge_html( $current_lang, $lang_style, $lang_globe_icon, false ) . '</button>';
				$html .= '<div id="' . esc_attr( $dd_id ) . '" class="ntv-lang-dropdown" role="menu" aria-hidden="true">';
				foreach ( $languages as $l_opt ) {
					$cur_cls = ! empty( $l_opt['is_current'] ) ? 'is-current' : '';
					$html   .= '<a href="' . esc_url( $l_opt['url'] ) . '" class="ntv-lang-dropdown-item ' . esc_attr( $cur_cls ) . '" role="menuitem">' . $this->render_lang_badge_html( $l_opt, $lang_style, $lang_globe_icon, false ) . '<span class="ntv-lang-dropdown-name">' . esc_html( $l_opt['name'] ) . '</span></a>';
				}
				$html .= '</div></div>';
				return $html;
			}
		}

		return '<div class="' . esc_attr( $slot_class ) . ' ntv-topbar-slot-empty"></div>';
	}

	/**
	 * Render the glassmorphic expanding navbar markup in wp_footer.
	 *
	 * @return void
	 */
	public function render_navbar() {
		static $rendered = false;
		if ( $rendered ) {
			return;
		}

		if ( ! $this->should_display() ) {
			return;
		}

		$items = $this->get_display_items();
		if ( empty( $items ) ) {
			return;
		}

		$rendered = true;

		$settings         = NTV_Core::get_settings();
		$desktop_position = isset( $settings['desktop_position'] ) ? $settings['desktop_position'] : 'hidden';
		$width_mode       = isset( $settings['navbar_width_mode'] ) ? $settings['navbar_width_mode'] : 'auto';
		$is_rtl           = class_exists( 'NTV_I18n' ) ? NTV_I18n::is_current_rtl() : is_rtl();
		$dir_attr         = $is_rtl ? 'rtl' : 'ltr';

		// Language Switcher state & configuration.
		$lang_switcher_enabled = ! empty( $settings['lang_switcher_enable'] );
		$languages             = class_exists( 'NTV_I18n' ) ? NTV_I18n::get_languages() : array();
		$has_multi_languages   = ( count( $languages ) >= 2 );
		$has_lang_switcher     = ( $lang_switcher_enabled && $has_multi_languages );
		$lang_placement        = isset( $settings['lang_switcher_placement'] ) ? (string) $settings['lang_switcher_placement'] : 'floating';
		$lang_floating_pos     = ( isset( $settings['lang_switcher_floating_pos'] ) && 'top-left' === $settings['lang_switcher_floating_pos'] ) ? 'top-left' : 'top-right';
		$lang_style            = isset( $settings['lang_switcher_style'] ) ? (string) $settings['lang_switcher_style'] : 'code';
		$lang_globe_icon       = isset( $settings['lang_switcher_globe_icon'] ) ? (string) $settings['lang_switcher_globe_icon'] : 'globe';

		$current_lang_obj = null;
		$target_lang_obj  = null;
		if ( $has_multi_languages ) {
			foreach ( $languages as $l_entry ) {
				if ( ! empty( $l_entry['is_current'] ) ) {
					$current_lang_obj = $l_entry;
				} elseif ( null === $target_lang_obj ) {
					$target_lang_obj = $l_entry;
				}
			}
			if ( null === $current_lang_obj ) {
				$current_lang_obj = $languages[0];
			}
			if ( null === $target_lang_obj ) {
				$target_lang_obj = isset( $languages[1] ) ? $languages[1] : $languages[0];
			}
		}
		$is_two_languages = ( $has_multi_languages && 2 === count( $languages ) );

		// Mobile App Top Bar state (v3.1.0).
		$top_bar_enabled       = ! empty( $settings['top_bar_enable'] );
		$top_bar_left_slot     = isset( $settings['top_bar_left_slot'] ) ? (string) $settings['top_bar_left_slot'] : 'none';
		$top_bar_right_slot    = isset( $settings['top_bar_right_slot'] ) ? (string) $settings['top_bar_right_slot'] : 'none';
		$top_bar_has_lang_slot = ( $top_bar_enabled && ( 'lang_switcher' === $top_bar_left_slot || 'lang_switcher' === $top_bar_right_slot ) );

		// Bubble Menu ("More" hamburger submenu).
		$enable_more_menu = ! empty( $settings['enable_more_menu'] ) || ( $has_lang_switcher && 'more_menu' === $lang_placement );
		$more_title       = ! empty( $settings['more_menu_title'] ) ? $settings['more_menu_title'] : ( $is_rtl ? __( 'بیشتر', 'nativly' ) : __( 'More', 'nativly' ) );
		$more_icon        = ! empty( $settings['more_menu_icon'] ) ? $settings['more_menu_icon'] : 'grid';
		$more_items_raw   = ! empty( $settings['more_menu_items'] ) && is_array( $settings['more_menu_items'] ) ? $settings['more_menu_items'] : array();

		$is_logged_in = is_user_logged_in();
		$hide_cart    = ! empty( $settings['hide_cart_for_guests'] ) && ! $is_logged_in;
		$more_items   = array();
		if ( $enable_more_menu ) {
			foreach ( $more_items_raw as $b_item ) {
				$b_visibility = isset( $b_item['visibility'] ) ? $b_item['visibility'] : 'all';
				if ( 'logged_in' === $b_visibility && ! $is_logged_in ) {
					continue;
				}
				if ( ( 'guests' === $b_visibility || 'logged_out' === $b_visibility ) && $is_logged_in ) {
					continue;
				}
				if ( $hide_cart ) {
					$b_url   = isset( $b_item['url'] ) ? strtolower( (string) $b_item['url'] ) : '';
					$is_cart = ( false !== strpos( $b_url, '/cart' ) || false !== strpos( $b_url, 'cart' ) );
					if ( $is_cart ) {
						continue;
					}
				}
				$more_items[] = $b_item;
			}
		}

		// Priority Check: Does any bubble submenu item match the current page?
		$active_bubble_index = -1;
		if ( $enable_more_menu && ! empty( $more_items ) ) {
			foreach ( $more_items as $b_idx => $b_item ) {
				if ( $this->is_item_active( $b_item ) ) {
					$active_bubble_index = $b_idx;
					break;
				}
			}
		}

		// Prepare active states ensuring STRICTLY ONE tab gets marked as active.
		$active_index   = -1;
		$is_more_active = ( -1 !== $active_bubble_index );

		// If a bubble item is active, "More" is active and NO main item can be active.
		if ( ! $is_more_active ) {
			foreach ( $items as $idx => $item ) {
				if ( $this->is_item_active( $item ) ) {
					$active_index = $idx;
					break;
				}
			}

			// If no tab matched and we are on front page, fallback to first item if it points to home.
			if ( -1 === $active_index && ( is_front_page() || is_home() ) && ! empty( $items[0]['url'] ) ) {
				$first_url = trailingslashit( strtok( (string) $items[0]['url'], '?' ) );
				$home_url  = trailingslashit( home_url( '/' ) );
				if ( $first_url === $home_url ) {
					$active_index = 0;
				}
			}
		}

		$preset_style = ! empty( $settings['preset_style'] )
			? (string) $settings['preset_style']
			: ( ! empty( $settings['active_preset'] ) ? (string) $settings['active_preset'] : 'frosted_dark' );

		$wrapper_classes = array(
			'ntv-glass-nav-container',
			'ntv-desktop-' . sanitize_html_class( $desktop_position ),
			'ntv-width-' . sanitize_html_class( $width_mode ),
			'ntv-preset-' . sanitize_html_class( $preset_style ),
		);

		if ( ! empty( $settings['enable_overscroll_none'] ) ) {
			$wrapper_classes[] = 'ntv-overscroll-none';
		}

		if ( ! empty( $settings['disable_ui_select'] ) ) {
			$wrapper_classes[] = 'ntv-no-select';
		}
		$bottom_offset = isset( $settings['mobile_bottom_offset'] ) ? (int) $settings['mobile_bottom_offset'] : 16;
		?>
		<!-- Nativly Critical Inline Layout CSS -->
		<style id="ntv-critical-inline-css" data-no-optimize="1" data-ls-no-optm="1" data-perfmatters-no-rucss="1">
			<?php echo $this->generate_dynamic_css(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</style>
		<!-- Nativly SPA Top Loader Bar -->
		<div id="ntv-top-loader" aria-hidden="true"></div>
		<!-- Nativly Liquid Glass Optical Refraction Filter -->
		<svg id="ntv-liquid-svg-defs" style="position:absolute;width:0;height:0;pointer-events:none;" aria-hidden="true">
			<defs>
				<filter id="ntv-liquid-refract">
					<feTurbulence type="fractalNoise" baseFrequency="0.012" numOctaves="2" seed="2" result="noise"/>
					<feDisplacementMap in="SourceGraphic" in2="noise" scale="4" xChannelSelector="R" yChannelSelector="G"/>
				</filter>
			</defs>
		</svg>
		<!-- Nativly Mobile App Top Bar (v3.1.0 — Mobile Only) -->
		<?php if ( $top_bar_enabled ) :
			$tb_style          = isset( $settings['top_bar_style'] ) ? (string) $settings['top_bar_style'] : 'full_width';
			$tb_morph_target   = ( isset( $settings['top_bar_morph_target'] ) && 'full_width' === $settings['top_bar_morph_target'] ) ? 'full_width' : 'floating_pill';
			$tb_threshold      = isset( $settings['top_bar_scroll_threshold'] ) ? max( 10, (int) $settings['top_bar_scroll_threshold'] ) : 60;
			$tb_behavior       = ( 'scroll_morph' === $tb_style ) ? 'sticky' : ( isset( $settings['top_bar_scroll_behavior'] ) ? (string) $settings['top_bar_scroll_behavior'] : 'sticky' );
			$tb_primary_logo   = ! empty( $settings['top_bar_logo_url'] ) ? (string) $settings['top_bar_logo_url'] : '';
			if ( '' === $tb_primary_logo && function_exists( 'get_theme_mod' ) ) {
				$custom_logo_id = (int) get_theme_mod( 'custom_logo' );
				if ( $custom_logo_id > 0 ) {
					$tb_primary_logo = (string) wp_get_attachment_image_url( $custom_logo_id, 'full' );
				}
			}
			$tb_scrolled_logo  = ( 'scroll_morph' === $tb_style && ! empty( $settings['top_bar_scrolled_logo_url'] ) ) ? (string) $settings['top_bar_scrolled_logo_url'] : '';
			$tb_has_dual_logo  = ( '' !== $tb_primary_logo && '' !== $tb_scrolled_logo );
			$tb_home_url       = ( null !== $current_lang_obj && ! empty( $current_lang_obj['home_url'] ) ) ? (string) $current_lang_obj['home_url'] : home_url( '/' );
			$tb_site_name      = get_bloginfo( 'name' );
			$tb_is_home        = ( is_front_page() || is_home() );
			$tb_classes        = array(
				'ntv-app-top-bar',
				'ntv-topbar-style-' . sanitize_html_class( $tb_style ),
				'ntv-topbar-behavior-' . sanitize_html_class( $tb_behavior ),
				'ntv-morph-' . sanitize_html_class( $tb_morph_target ),
			);
			if ( $tb_has_dual_logo ) {
				$tb_classes[] = 'ntv-has-dual-logo';
			}
			?>
			<header id="ntv-app-top-bar"
			        class="<?php echo esc_attr( implode( ' ', $tb_classes ) ); ?>"
			        dir="<?php echo esc_attr( $dir_attr ); ?>"
			        data-style="<?php echo esc_attr( $tb_style ); ?>"
			        data-behavior="<?php echo esc_attr( $tb_behavior ); ?>"
			        data-scroll-threshold="<?php echo esc_attr( (string) $tb_threshold ); ?>"
			        data-no-optimize="1"
			        data-no-lazy="1">
				<?php
				// Left slot (start slot in LTR, right visual slot in RTL).
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo $this->render_top_bar_slot_html( $top_bar_left_slot, $tb_is_home, $is_rtl, $has_multi_languages, $languages, $is_two_languages, $current_lang_obj, $target_lang_obj, $lang_style, $lang_globe_icon, 'left' );
				?>
				<div class="ntv-topbar-center">
					<a href="<?php echo esc_url( $tb_home_url ); ?>" class="ntv-topbar-logo-link" aria-label="<?php echo esc_attr( $tb_site_name ); ?>">
						<?php if ( '' !== $tb_primary_logo ) : ?>
							<img src="<?php echo esc_url( $tb_primary_logo ); ?>" alt="<?php echo esc_attr( $tb_site_name ); ?>" class="ntv-topbar-logo-img ntv-topbar-logo-primary" loading="eager">
							<?php if ( $tb_has_dual_logo ) : ?>
								<img src="<?php echo esc_url( $tb_scrolled_logo ); ?>" alt="<?php echo esc_attr( $tb_site_name ); ?>" class="ntv-topbar-logo-img ntv-topbar-logo-scrolled" loading="eager">
							<?php endif; ?>
						<?php else : ?>
							<span class="ntv-topbar-site-title"><?php echo esc_html( $tb_site_name ); ?></span>
						<?php endif; ?>
					</a>
				</div>
				<?php
				// Right slot (end slot in LTR, left visual slot in RTL).
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo $this->render_top_bar_slot_html( $top_bar_right_slot, $tb_is_home, $is_rtl, $has_multi_languages, $languages, $is_two_languages, $current_lang_obj, $target_lang_obj, $lang_style, $lang_globe_icon, 'right' );
				?>
			</header>
		<?php endif; ?>

		<!-- Nativly Expanding Glassmorphic Navbar -->
		<?php if ( $has_lang_switcher && 'floating' === $lang_placement && ! $top_bar_has_lang_slot ) : ?>
			<div id="ntv-lang-floating-switcher"
			     class="ntv-lang-floating-switcher ntv-pos-<?php echo esc_attr( $lang_floating_pos ); ?> ntv-preset-<?php echo esc_attr( sanitize_html_class( $preset_style ) ); ?> ntv-desktop-<?php echo esc_attr( sanitize_html_class( $desktop_position ) ); ?>"
			     dir="<?php echo esc_attr( $dir_attr ); ?>"
			     data-no-optimize="1"
			     data-no-lazy="1">
				<?php if ( $is_two_languages && null !== $target_lang_obj ) : ?>
					<a href="<?php echo esc_url( $target_lang_obj['url'] ); ?>"
					   class="ntv-lang-floating-btn ntv-lang-instant-switch"
					   aria-label="<?php echo esc_attr( sprintf( __( 'تغییر زبان به %s', 'nativly' ), $target_lang_obj['name'] ) ); ?>"
					   title="<?php echo esc_attr( $target_lang_obj['name'] ); ?>">
						<?php echo $this->render_lang_badge_html( $target_lang_obj, $lang_style, $lang_globe_icon, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</a>
				<?php elseif ( null !== $current_lang_obj ) : ?>
					<button type="button"
					        class="ntv-lang-floating-btn ntv-lang-dropdown-trigger"
					        aria-haspopup="true"
					        aria-expanded="false"
					        aria-controls="ntv-lang-floating-dropdown"
					        title="<?php echo esc_attr( $current_lang_obj['name'] ); ?>">
						<?php echo $this->render_lang_badge_html( $current_lang_obj, $lang_style, $lang_globe_icon, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</button>
					<div id="ntv-lang-floating-dropdown" class="ntv-lang-dropdown" role="menu" aria-hidden="true">
						<?php foreach ( $languages as $l_opt ) : ?>
							<a href="<?php echo esc_url( $l_opt['url'] ); ?>"
							   class="ntv-lang-dropdown-item <?php echo ! empty( $l_opt['is_current'] ) ? 'is-current' : ''; ?>"
							   role="menuitem"
							   <?php echo ! empty( $l_opt['is_current'] ) ? 'aria-current="true"' : ''; ?>>
								<?php echo $this->render_lang_badge_html( $l_opt, $lang_style, $lang_globe_icon, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span class="ntv-lang-dropdown-name"><?php echo esc_html( $l_opt['name'] ); ?></span>
							</a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<div id="ntv-navbar-root" class="<?php echo esc_attr( implode( ' ', $wrapper_classes ) ); ?>" dir="<?php echo esc_attr( $dir_attr ); ?>" data-no-optimize="1" data-no-lazy="1">
			<?php
			$show_more_popover = ( $enable_more_menu && ( ! empty( $more_items ) || ( $has_lang_switcher && 'more_menu' === $lang_placement ) ) );
			if ( $show_more_popover ) :
				?>
				<!-- Liquid Glass Bubble Popover Submenu -->
				<div id="ntv-glass-bubble-popover" class="ntv-bubble-popover ntv-glass-bubble-popover" dir="<?php echo esc_attr( $dir_attr ); ?>" role="dialog" aria-modal="false" aria-hidden="true">
					<div class="ntv-bubble-glass-card">
						<?php if ( ! empty( $more_items ) ) : ?>
							<div class="ntv-bubble-grid">
								<?php
								foreach ( $more_items as $b_idx => $b_item ) :
									$b_is_active = ( $b_idx === $active_bubble_index );
									$b_classes   = array( 'ntv-bubble-item' );
									if ( $b_is_active ) {
										$b_classes[] = 'is-active';
									}
									$b_title = ! empty( $b_item['title'] ) ? $b_item['title'] : '';
									$b_url   = ! empty( $b_item['url'] ) ? $b_item['url'] : '#';
									$b_icon  = ! empty( $b_item['icon'] ) ? $b_item['icon'] : 'compass';
									$b_svg   = ( 'custom' === ( $b_item['icon_type'] ?? '' ) && ! empty( $b_item['custom_svg'] ) )
										? NTV_Icons::get_icon_svg( $b_item['custom_svg'] )
										: NTV_Icons::get_icon_svg( $b_icon );
									if ( empty( $b_svg ) ) {
										$b_svg = NTV_Icons::get_icon_svg( 'compass' );
									}
									?>
									<a href="<?php echo esc_url( $b_url ); ?>" class="<?php echo esc_attr( implode( ' ', $b_classes ) ); ?>" title="<?php echo esc_attr( $b_title ); ?>">
										<span class="ntv-bubble-item-icon" aria-hidden="true">
											<?php echo $b_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										</span>
										<span class="ntv-bubble-item-title"><?php echo esc_html( $b_title ); ?></span>
									</a>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>

						<?php if ( $has_lang_switcher && 'more_menu' === $lang_placement ) : ?>
							<div class="ntv-lang-switcher-more-section">
								<?php foreach ( $languages as $l_opt ) : ?>
									<a href="<?php echo esc_url( $l_opt['url'] ); ?>"
									   class="ntv-lang-more-pill <?php echo ! empty( $l_opt['is_current'] ) ? 'is-current' : ''; ?>"
									   <?php echo ! empty( $l_opt['is_current'] ) ? 'aria-current="true"' : ''; ?>>
										<?php echo $this->render_lang_badge_html( $l_opt, $lang_style, $lang_globe_icon, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										<span class="ntv-lang-more-name"><?php echo esc_html( $l_opt['name'] ); ?></span>
									</a>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>
				</div>
			<?php endif; ?>

			<?php if ( $has_lang_switcher && 'navbar' === $lang_placement && ! $is_two_languages ) : ?>
				<div id="ntv-lang-navbar-dropdown" class="ntv-lang-dropdown ntv-lang-dropdown-above-nav" dir="<?php echo esc_attr( $dir_attr ); ?>" role="menu" aria-hidden="true">
					<?php foreach ( $languages as $l_opt ) : ?>
						<a href="<?php echo esc_url( $l_opt['url'] ); ?>"
						   class="ntv-lang-dropdown-item <?php echo ! empty( $l_opt['is_current'] ) ? 'is-current' : ''; ?>"
						   role="menuitem"
						   <?php echo ! empty( $l_opt['is_current'] ) ? 'aria-current="true"' : ''; ?>>
							<?php echo $this->render_lang_badge_html( $l_opt, $lang_style, $lang_globe_icon, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<span class="ntv-lang-dropdown-name"><?php echo esc_html( $l_opt['name'] ); ?></span>
						</a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<nav id="ntv-glass-navbar" class="ntv-glass-nav" aria-label="<?php esc_attr_e( 'Main Mobile Navigation', 'nativly' ); ?>" role="navigation" data-no-optimize="1" data-no-lazy="1">
				<div class="ntv-nav-list" role="menubar">
					<?php
					foreach ( $items as $idx => $item ) :
						$is_active    = ( $idx === $active_index );
						$item_classes = array( 'ntv-nav-item', 'ntv-nav-link' );
						if ( $is_active ) {
							$item_classes[] = 'is-active';
						}

						$item_url   = ! empty( $item['url'] ) ? esc_url( $item['url'] ) : '#';
						$item_title = ! empty( $item['title'] ) ? $item['title'] : '';
						$badge_type = isset( $item['badge_type'] ) ? $item['badge_type'] : 'none';
						$badge_text = isset( $item['badge_text'] ) ? $item['badge_text'] : '';

						// Retrieve SVG or custom icon.
						$icon_markup = '';
						if ( isset( $item['icon_type'] ) && 'custom' === $item['icon_type'] && ! empty( $item['custom_svg'] ) ) {
							$icon_markup = NTV_Icons::get_icon_svg( $item['custom_svg'] );
						} elseif ( ! empty( $item['icon'] ) ) {
							$icon_markup = NTV_Icons::get_icon_svg( $item['icon'] );
						}

						if ( empty( $icon_markup ) ) {
							$icon_markup = NTV_Icons::get_icon_svg( 'home' );
						}
						?>
						<a href="<?php echo esc_url( $item_url ); ?>"
						   class="<?php echo esc_attr( implode( ' ', $item_classes ) ); ?>"
						   role="menuitem"
						   <?php echo $is_active ? 'aria-current="page"' : ''; ?>
						   data-item-id="<?php echo esc_attr( $item['id'] ?? ( 'item-' . $idx ) ); ?>"
						   title="<?php echo esc_attr( $item_title ); ?>">
							<span class="ntv-icon-wrap ntv-nav-icon" aria-hidden="true">
								<?php
								// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
								echo $icon_markup;
								?>
								<?php if ( 'wc_cart_count' === $badge_type && class_exists( 'NTV_WooCommerce' ) ) : ?>
									<?php
									// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
									echo NTV_WooCommerce::render_cart_badge_html();
									?>
								<?php elseif ( 'custom' === $badge_type && '' !== trim( $badge_text ) ) : ?>
									<span class="ntv-badge ntv-custom-badge"><?php echo esc_html( $badge_text ); ?></span>
								<?php endif; ?>
							</span>
							<span class="ntv-label ntv-nav-label"><?php echo esc_html( $item_title ); ?></span>
						</a>
					<?php endforeach; ?>

					<?php if ( $has_lang_switcher && 'navbar' === $lang_placement ) : ?>
						<?php if ( $is_two_languages && null !== $target_lang_obj ) : ?>
							<a href="<?php echo esc_url( $target_lang_obj['url'] ); ?>"
							   class="ntv-nav-item ntv-lang-nav-item ntv-lang-instant-switch"
							   role="menuitem"
							   aria-label="<?php echo esc_attr( sprintf( __( 'تغییر زبان به %s', 'nativly' ), $target_lang_obj['name'] ) ); ?>"
							   title="<?php echo esc_attr( $target_lang_obj['name'] ); ?>">
								<?php echo $this->render_lang_badge_html( $target_lang_obj, $lang_style, $lang_globe_icon, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</a>
						<?php elseif ( null !== $current_lang_obj ) : ?>
							<button type="button"
							        class="ntv-nav-item ntv-lang-nav-item ntv-lang-dropdown-trigger"
							        aria-haspopup="true"
							        aria-expanded="false"
							        aria-controls="ntv-lang-navbar-dropdown"
							        title="<?php echo esc_attr( $current_lang_obj['name'] ); ?>">
								<?php echo $this->render_lang_badge_html( $current_lang_obj, $lang_style, $lang_globe_icon, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</button>
						<?php endif; ?>
					<?php endif; ?>

					<?php if ( $show_more_popover ) : ?>
						<?php
						$more_btn_classes = array( 'ntv-nav-item', 'ntv-more-trigger', 'ntv-more-item' );
						if ( $is_more_active ) {
							$more_btn_classes[] = 'is-active';
						}
						?>
						<button type="button"
						        class="<?php echo esc_attr( implode( ' ', $more_btn_classes ) ); ?>"
						        id="ntv-more-trigger"
						        aria-haspopup="true"
						        aria-expanded="false"
						        aria-controls="ntv-glass-bubble-popover"
						        title="<?php echo esc_attr( $more_title ); ?>">
							<span class="ntv-icon-wrap ntv-nav-icon" aria-hidden="true">
								<?php echo NTV_Icons::get_icon_svg( $more_icon ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</span>
							<span class="ntv-label ntv-nav-label"><?php echo esc_html( $more_title ); ?></span>
						</button>
					<?php endif; ?>
				</div>
			</nav>
		</div>
		<?php
	}
}
