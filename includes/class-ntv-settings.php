<?php
/**
 * Nativly Admin Dashboard, Tabbed UI & Live Phone Mockup
 *
 * @package Nativly
 * @author  Arsalan Jabarzare
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class NTV_Settings
 *
 * Handles admin menu registration, settings sanitization, live phone mockup rendering,
 * and AJAX handlers for cache purging and factory reset.
 */
class NTV_Settings {

	/**
	 * Singleton instance.
	 *
	 * @var NTV_Settings|null
	 */
	private static $instance = null;

	/**
	 * Admin page hook suffix.
	 *
	 * @var string
	 */
	private $page_hook = '';

	/**
	 * Retrieve singleton instance.
	 *
	 * @return NTV_Settings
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
	 * Initialize admin hooks.
	 *
	 * @return void
	 */
	private function init_hooks() {
		add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'admin_init', array( $this, 'register_settings_and_actions' ) );

		// AJAX endpoints.
		add_action( 'wp_ajax_ntv_purge_cache', array( $this, 'ajax_purge_cache' ) );
		add_action( 'wp_ajax_ntv_reset_settings', array( $this, 'ajax_reset_settings' ) );
		add_action( 'wp_ajax_ntv_sync_lang_items', array( $this, 'ajax_sync_lang_items' ) );
		add_action( 'wp_ajax_ntv_set_admin_lang', array( $this, 'ajax_set_admin_lang' ) );
	}

	/**
	 * Get the active admin UI language ('fa' or 'en') saved per user meta `ntv_admin_ui_lang`.
	 *
	 * Defaults to WordPress `get_user_locale()`.
	 *
	 * @return string 'fa' or 'en'.
	 */
	public static function get_admin_ui_lang() {
		$user_id = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;
		if ( $user_id > 0 && function_exists( 'get_user_meta' ) ) {
			$saved = (string) get_user_meta( $user_id, 'ntv_admin_ui_lang', true );
			if ( in_array( $saved, array( 'fa', 'en' ), true ) ) {
				return $saved;
			}
		}

		$locale = function_exists( 'get_user_locale' ) ? (string) get_user_locale() : ( function_exists( 'get_locale' ) ? (string) get_locale() : 'fa_IR' );
		return ( 0 === strpos( strtolower( $locale ), 'fa' ) ) ? 'fa' : 'en';
	}

	/**
	 * Return bilingual admin UI string matching the active admin UI language toggle (`fa` | `en`).
	 *
	 * @param string $fa Persian string.
	 * @param string $en English string.
	 * @return string
	 */
	public static function ui_t( $fa, $en ) {
		return ( 'en' === self::get_admin_ui_lang() ) ? __( $en, 'nativly' ) : __( $fa, 'nativly' ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
	}

	/**
	 * Register top-level admin menu page.
	 *
	 * @return void
	 */
	/**
	 * Parse RGBA or HEX color into [hex, opacity_percent].
	 *
	 * @param string $color Color string.
	 * @param string $default_hex Default fallback hex.
	 * @param int    $default_opacity Default fallback opacity percent.
	 * @return array{hex: string, opacity: int}
	 */
	/**
	 * Sanitize either a HEX color (#fff, #ffffff, #ffffffaa) or an RGBA/RGB color string.
	 *
	 * @param string $color   Input color value.
	 * @param string $default Fallback value if invalid.
	 * @return string
	 */
	public static function sanitize_rgba_or_hex( $color, $default = '' ) {
		$color = trim( (string) $color );
		if ( empty( $color ) ) {
			return $default;
		}
		if ( preg_match( '/^#([a-f0-9]{3,8})$/i', $color ) ) {
			return $color;
		}
		if ( preg_match( '/^rgba?\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}(?:\s*,\s*(?:[0-9]*\.)?[0-9]+\s*)?\)$/i', $color ) ) {
			return $color;
		}
		return $default;
	}

	public static function parse_color_and_opacity( $color, $default_hex = '#FFFFFF', $default_opacity = 100 ) {
		$color = trim( (string) $color );
		if ( preg_match( '/rgba\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*([0-9.]+)\s*\)/i', $color, $matches ) ) {
			$r       = (int) $matches[1];
			$g       = (int) $matches[2];
			$b       = (int) $matches[3];
			$a       = (float) $matches[4];
			$hex     = sprintf( '#%02x%02x%02x', $r, $g, $b );
			$opacity = (int) round( $a * 100 );
			return array(
				'hex'     => strtoupper( $hex ),
				'opacity' => max( 0, min( 100, $opacity ) ),
			);
		}
		if ( preg_match( '/^#([a-f0-9]{3}|[a-f0-9]{6})$/i', $color ) ) {
			return array(
				'hex'     => strtoupper( $color ),
				'opacity' => 100,
			);
		}
		return array(
		'hex'     => $default_hex,
		'opacity' => $default_opacity,
		);
	}

	/**
	 * Detect Global Theme Color Palette from active theme or page builder.
	 *
	 * Checks WP Block Themes (FSE theme.json), Kadence, Astra, and Elementor.
	 * Returns an array of distinct HEX color codes.
	 *
	 * @return array<int, string> List of unique color hex codes.
	 */
	/**
	 * Convert HEX color to HSL array.
	 *
	 * @param string $hex Hex color code.
	 * @return array{h: float, s: float, l: float}
	 */
	public static function hex_to_hsl( $hex ) {
		$hex = ltrim( (string) $hex, '#' );
		if ( strlen( $hex ) === 3 ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( strlen( $hex ) !== 6 ) {
			return array( 'h' => 220, 's' => 1.0, 'l' => 0.5 );
		}
		$r = hexdec( substr( $hex, 0, 2 ) ) / 255;
		$g = hexdec( substr( $hex, 2, 2 ) ) / 255;
		$b = hexdec( substr( $hex, 4, 2 ) ) / 255;

		$max = max( $r, $g, $b );
		$min = min( $r, $g, $b );
		$d   = $max - $min;
		$l   = ( $max + $min ) / 2;
		$h   = 0;
		$s   = 0;

		if ( $d > 0.0001 ) {
			$s = $l > 0.5 ? $d / ( 2 - $max - $min ) : $d / ( $max + $min );
			if ( $max === $r ) {
				$h = ( $g - $b ) / $d + ( $g < $b ? 6 : 0 );
			} elseif ( $max === $g ) {
				$h = ( $b - $r ) / $d + 2;
			} else {
				$h = ( $r - $g ) / $d + 4;
			}
			$h /= 6;
		}

		return array(
			'h' => $h * 360,
			's' => $s,
			'l' => $l,
		);
	}

	/**
	 * Convert HSL to HEX color string.
	 *
	 * @param float $h Hue 0-360.
	 * @param float $s Saturation 0-1.
	 * @param float $l Lightness 0-1.
	 * @return string Hex color code.
	 */
	public static function hsl_to_hex( $h, $s, $l ) {
		$h = fmod( (float) $h, 360 );
		if ( $h < 0 ) {
			$h += 360;
		}
		$s = max( 0.0, min( 1.0, (float) $s ) );
		$l = max( 0.0, min( 1.0, (float) $l ) );

		$c = ( 1 - abs( 2 * $l - 1 ) ) * $s;
		$x = $c * ( 1 - abs( fmod( $h / 60, 2 ) - 1 ) );
		$m = $l - $c / 2;

		$r = 0;
		$g = 0;
		$b = 0;

		if ( $h < 60 ) {
			$r = $c; $g = $x; $b = 0;
		} elseif ( $h < 120 ) {
			$r = $x; $g = $c; $b = 0;
		} elseif ( $h < 180 ) {
			$r = 0; $g = $c; $b = $x;
		} elseif ( $h < 240 ) {
			$r = 0; $g = $x; $b = $c;
		} elseif ( $h < 300 ) {
			$r = $x; $g = 0; $b = $c;
		} else {
			$r = $c; $g = 0; $b = $x;
		}

		$r_int = (int) round( ( $r + $m ) * 255 );
		$g_int = (int) round( ( $g + $m ) * 255 );
		$b_int = (int) round( ( $b + $m ) * 255 );

		return sprintf( '#%02X%02X%02X', $r_int, $g_int, $b_int );
	}

	/**
	 * Convert a HEX color to an rgba(r, g, b, alpha) string.
	 *
	 * @param string $hex   HEX color string.
	 * @param float  $alpha Opacity from 0.0 to 1.0.
	 * @return string
	 */
	public static function hex_to_rgba_string( $hex, $alpha = 1.0 ) {
		$norm = ltrim( self::normalize_hex_color( $hex ), '#' );
		if ( 6 !== strlen( $norm ) ) {
			$norm = '0066FF';
		}
		$r         = hexdec( substr( $norm, 0, 2 ) );
		$g         = hexdec( substr( $norm, 2, 2 ) );
		$b         = hexdec( substr( $norm, 4, 2 ) );
		$alpha_num = max( 0.0, min( 1.0, (float) $alpha ) );
		$alpha_str = rtrim( rtrim( number_format( $alpha_num, 2, '.', '' ), '0' ), '.' );
		if ( '' === $alpha_str ) {
			$alpha_str = '0';
		}
		return sprintf( 'rgba(%d, %d, %d, %s)', $r, $g, $b, $alpha_str );
	}

	/**
	 * Compute WCAG 2.1 relative luminance (0.0 to 1.0) for a HEX color.
	 *
	 * @param string $hex HEX color string.
	 * @return float
	 */
	public static function get_relative_luminance( $hex ) {
		$norm = ltrim( self::normalize_hex_color( $hex ), '#' );
		if ( 6 !== strlen( $norm ) ) {
			return 0.16;
		}
		$channels = array(
			hexdec( substr( $norm, 0, 2 ) ) / 255,
			hexdec( substr( $norm, 2, 2 ) ) / 255,
			hexdec( substr( $norm, 4, 2 ) ) / 255,
		);
		$linear   = array();
		foreach ( $channels as $v ) {
			$linear[] = ( $v <= 0.03928 ) ? ( $v / 12.92 ) : pow( ( $v + 0.055 ) / 1.055, 2.4 );
		}
		return ( 0.2126 * $linear[0] ) + ( 0.7152 * $linear[1] ) + ( 0.0722 * $linear[2] );
	}

	/**
	 * Darken a brand HEX color until its WCAG relative luminance is <= $max_luminance (default 0.28).
	 *
	 * Guarantees razor-sharp readability on light surfaces (e.g. Material You).
	 *
	 * @param string $hex           Input brand HEX color.
	 * @param float  $max_luminance Maximum allowed relative luminance.
	 * @return string Darkened HEX color.
	 */
	public static function get_darkened_brand_hex( $hex, $max_luminance = 0.28 ) {
		$current = self::normalize_hex_color( $hex );
		if ( '' === $current ) {
			$current = '#0066FF';
		}
		if ( self::get_relative_luminance( $current ) <= $max_luminance ) {
			return $current;
		}
		$hsl = self::hex_to_hsl( $current );
		$l   = (float) $hsl['l'];
		$sat = ( (float) $hsl['s'] < 0.05 ) ? (float) $hsl['s'] : max( 0.25, (float) $hsl['s'] );
		for ( $step = 0; $step < 40; $step++ ) {
			$l      *= 0.90;
			$current = self::hsl_to_hex( $hsl['h'], $sat, $l );
			if ( self::get_relative_luminance( $current ) <= $max_luminance || $l <= 0.08 ) {
				break;
			}
		}
		return $current;
	}

	/**
	 * Build sharp high-contrast preset configurations for all 5 design systems.
	 *
	 * @param array<int, array{color: string, type: string, label: string}>|null $site_palette Optional precomputed site palette.
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_presets_config( $site_palette = null ) {
		if ( ! is_array( $site_palette ) ) {
			$site_palette = self::get_site_palette();
		}
		$primary_hex = '#0066FF';
		foreach ( $site_palette as $swatch ) {
			if ( ! empty( $swatch['color'] ) && ( empty( $swatch['type'] ) || 'theme' === $swatch['type'] ) ) {
				$norm = self::normalize_hex_color( $swatch['color'] );
				if ( '' !== $norm ) {
					$primary_hex = $norm;
					break;
				}
			}
		}

		$primary_lum      = self::get_relative_luminance( $primary_hex );
		$auto_brand_text  = ( $primary_lum > 0.36 ) ? '#0f172a' : '#ffffff';
		$material_dark_fg = self::get_darkened_brand_hex( $primary_hex, 0.28 );

		return array(
			'auto_brand'   => array(
				'active_pill_bg'      => self::hex_to_rgba_string( $primary_hex, 1.0 ),
				'active_text_color'   => $auto_brand_text,
				'inactive_icon_color' => 'rgba(255, 255, 255, 0.88)',
				'glass_bg_color'      => 'rgba(16, 18, 26, 0.88)',
				'glass_border_color'  => 'rgba(255, 255, 255, 0.14)',
				'blur_px'             => 20,
				'radius_pct'          => 100,
				'pill_radius_pct'     => 100,
			),
			'liquid_glass' => array(
				'active_pill_bg'      => 'rgba(255, 255, 255, 0.24)',
				'active_text_color'   => 'rgba(255, 255, 255, 1)',
				'inactive_icon_color' => 'rgba(255, 255, 255, 0.90)',
				'glass_bg_color'      => 'rgba(28, 28, 30, 0.28)',
				'glass_border_color'  => 'rgba(255, 255, 255, 0.28)',
				'blur_px'             => 20,
				'radius_pct'          => 100,
				'pill_radius_pct'     => 100,
			),
			'material_you' => array(
				'active_pill_bg'      => self::hex_to_rgba_string( $primary_hex, 0.16 ),
				'active_text_color'   => self::hex_to_rgba_string( $material_dark_fg, 1.0 ),
				'inactive_icon_color' => 'rgba(30, 41, 59, 0.88)',
				'glass_bg_color'      => 'rgba(248, 250, 252, 0.96)',
				'glass_border_color'  => 'rgba(15, 23, 42, 0.10)',
				'blur_px'             => 8,
				'radius_pct'          => 100,
				'pill_radius_pct'     => 100,
			),
			'minimal_mono' => array(
				'active_pill_bg'      => 'rgba(255, 255, 255, 1)',
				'active_text_color'   => 'rgba(11, 11, 15, 1)',
				'inactive_icon_color' => 'rgba(255, 255, 255, 0.85)',
				'glass_bg_color'      => 'rgba(11, 11, 15, 0.94)',
				'glass_border_color'  => 'rgba(255, 255, 255, 0.16)',
				'blur_px'             => 14,
				'radius_pct'          => 100,
				'pill_radius_pct'     => 100,
			),
			'frosted_dark' => array(
				'active_pill_bg'      => 'rgba(0, 102, 255, 1)',
				'active_text_color'   => 'rgba(255, 255, 255, 1)',
				'inactive_icon_color' => 'rgba(255, 255, 255, 0.86)',
				'glass_bg_color'      => 'rgba(15, 18, 26, 0.86)',
				'glass_border_color'  => 'rgba(255, 255, 255, 0.14)',
				'blur_px'             => 20,
				'radius_pct'          => 100,
				'pill_radius_pct'     => 100,
			),
		);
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
	 * Normalize any HEX (#RGB, #RRGGBB, #RRGGBBAA) or RGB/RGBA string into uppercase 6-digit #RRGGBB.
	 *
	 * @param mixed $raw Raw color value.
	 * @return string Uppercase 6-digit hex color or empty string if invalid.
	 */
	public static function normalize_hex_color( $raw ) {
		if ( ! is_string( $raw ) ) {
			return '';
		}
		$raw = trim( $raw );
		if ( '' === $raw ) {
			return '';
		}

		if ( preg_match( '/^#([a-fA-F0-9]{3})$/', $raw, $m ) ) {
			$h = strtoupper( $m[1] );
			return '#' . $h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2];
		}

		if ( preg_match( '/^#([a-fA-F0-9]{6})$/', $raw, $m ) ) {
			return '#' . strtoupper( $m[1] );
		}

		if ( preg_match( '/^#([a-fA-F0-9]{8})$/', $raw, $m ) ) {
			return '#' . strtoupper( substr( $m[1], 0, 6 ) );
		}

		if ( preg_match( '/^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})/i', $raw, $m ) ) {
			$r = min( 255, max( 0, (int) $m[1] ) );
			$g = min( 255, max( 0, (int) $m[2] ) );
			$b = min( 255, max( 0, (int) $m[3] ) );
			return sprintf( '#%02X%02X%02X', $r, $g, $b );
		}

		return '';
	}

	/**
	 * Calculate Euclidean RGB distance between two 6-digit HEX colors.
	 *
	 * @param string $hex1 First hex color.
	 * @param string $hex2 Second hex color.
	 * @return float Distance (0 to ~441.67).
	 */
	private static function rgb_distance( $hex1, $hex2 ) {
		$c1 = ltrim( self::normalize_hex_color( $hex1 ), '#' );
		$c2 = ltrim( self::normalize_hex_color( $hex2 ), '#' );
		if ( 6 !== strlen( $c1 ) || 6 !== strlen( $c2 ) ) {
			return 999.0;
		}
		$dr = hexdec( substr( $c1, 0, 2 ) ) - hexdec( substr( $c2, 0, 2 ) );
		$dg = hexdec( substr( $c1, 2, 2 ) ) - hexdec( substr( $c2, 2, 2 ) );
		$db = hexdec( substr( $c1, 4, 2 ) ) - hexdec( substr( $c2, 4, 2 ) );
		return sqrt( ( $dr * $dr ) + ( $dg * $dg ) + ( $db * $db ) );
	}

	/**
	 * Retrieve up to 4 dynamic site colors (Elementor Global Kit -> Kadence -> Theme.json/Customizer/CSS)
	 * plus 2 dynamically generated complementary/analogous suggested colors.
	 *
	 * @return array<int, array{color: string, type: string, label: string}> List of 6 color definitions.
	 */
	public static function get_site_palette() {
		$site_colors    = array();
		$light_neutrals = array( '#FFFFFF', '#F7FAFC', '#F8FAFC', '#EDF2F7' );

		// Priority 1: Elementor Active Kit Global Colors (System Colors: Primary, Secondary, Text, Accent + Custom Colors).
		if ( self::is_elementor_active() ) {
			$kit_id       = (int) get_option( 'elementor_active_kit', 0 );
			$kit_settings = ( $kit_id > 0 ) ? get_post_meta( $kit_id, '_elementor_page_settings', true ) : array();

			// Fallback to Elementor Kits Manager runtime settings if post meta has not been saved yet.
			if ( ( ! is_array( $kit_settings ) || ( empty( $kit_settings['system_colors'] ) && empty( $kit_settings['custom_colors'] ) ) )
				&& class_exists( '\Elementor\Plugin' )
				&& isset( \Elementor\Plugin::$instance->kits_manager )
				&& is_object( \Elementor\Plugin::$instance->kits_manager )
			) {
				$kit_doc = method_exists( \Elementor\Plugin::$instance->kits_manager, 'get_active_kit_for_frontend' )
					? \Elementor\Plugin::$instance->kits_manager->get_active_kit_for_frontend()
					: ( method_exists( \Elementor\Plugin::$instance->kits_manager, 'get_active_kit' ) ? \Elementor\Plugin::$instance->kits_manager->get_active_kit() : null );

				if ( is_object( $kit_doc ) && method_exists( $kit_doc, 'get_settings' ) ) {
					$runtime_settings = $kit_doc->get_settings();
					if ( is_array( $runtime_settings ) ) {
						$kit_settings = $runtime_settings;
					}
				}
			}

			if ( is_array( $kit_settings ) ) {
				foreach ( array( 'system_colors', 'custom_colors' ) as $group_key ) {
					if ( count( $site_colors ) >= 4 ) {
						break;
					}
					if ( ! empty( $kit_settings[ $group_key ] ) && is_array( $kit_settings[ $group_key ] ) ) {
						foreach ( $kit_settings[ $group_key ] as $el_color_item ) {
							$raw_val = is_array( $el_color_item ) && isset( $el_color_item['color'] ) ? $el_color_item['color'] : '';
							$hex     = self::normalize_hex_color( $raw_val );
							if ( '' !== $hex && ! in_array( $hex, $site_colors, true ) ) {
								$site_colors[] = $hex;
							}
							if ( count( $site_colors ) >= 4 ) {
								break;
							}
						}
					}
				}
			}

			// Legacy Elementor scheme color fallback.
			if ( empty( $site_colors ) ) {
				$legacy_scheme = get_option( 'elementor_scheme_color' );
				if ( is_array( $legacy_scheme ) ) {
					foreach ( $legacy_scheme as $legacy_val ) {
						$hex = self::normalize_hex_color( $legacy_val );
						if ( '' !== $hex && ! in_array( $hex, $site_colors, true ) ) {
							$site_colors[] = $hex;
						}
						if ( count( $site_colors ) >= 4 ) {
							break;
						}
					}
				}
			}
		}

		// Priority 2: Kadence Global Palette (extract up to 4 distinct brand/accent colors).
		if ( count( $site_colors ) < 4 ) {
			$kadence_raw = get_option( 'kadence_global_palette' );
			if ( empty( $kadence_raw ) ) {
				$kadence_raw = get_theme_mod( 'kadence_global_palette' );
			}
			if ( empty( $kadence_raw ) ) {
				$kadence_raw = get_theme_mod( 'palette' );
			}

			if ( ! empty( $kadence_raw ) ) {
				$decoded = is_string( $kadence_raw ) ? json_decode( $kadence_raw, true ) : $kadence_raw;
				if ( is_array( $decoded ) ) {
					if ( ! empty( $decoded['active'] ) && ! empty( $decoded[ $decoded['active'] ] ) && is_array( $decoded[ $decoded['active'] ] ) ) {
						$palette_list = $decoded[ $decoded['active'] ];
					} elseif ( ! empty( $decoded['palette'] ) && is_array( $decoded['palette'] ) ) {
						$palette_list = $decoded['palette'];
					} else {
						$palette_list = $decoded;
					}

					if ( is_array( $palette_list ) && ! empty( $palette_list ) ) {
						$palette_items = array_values( $palette_list );
						$extract_hex   = function ( $item ) {
							if ( is_array( $item ) && ! empty( $item['color'] ) ) {
								return self::normalize_hex_color( $item['color'] );
							}
							if ( is_string( $item ) ) {
								return self::normalize_hex_color( $item );
							}
							return '';
						};

						$kadence_soft_neutrals = array(
							'#718096', '#A0AEC0', '#CBD5E0', '#E2E8F0', '#EDF2F7', '#F7FAFC', '#FFFFFF',
						);

						// First pass: Primary accents (palette1, palette2) + distinct brand/strong colors.
						foreach ( $palette_items as $idx => $p_item ) {
							$ci = $extract_hex( $p_item );
							if ( '' === $ci || in_array( $ci, $site_colors, true ) ) {
								continue;
							}
							if ( $idx >= 2 && in_array( $ci, $kadence_soft_neutrals, true ) ) {
								continue;
							}
							$site_colors[] = $ci;
							if ( count( $site_colors ) >= 4 ) {
								break;
							}
						}

						// Second pass: If still < 4, allow remaining non-white palette colors.
						if ( count( $site_colors ) < 4 ) {
							foreach ( $palette_items as $p_item ) {
								$ci = $extract_hex( $p_item );
								if ( '' !== $ci && ! in_array( $ci, $light_neutrals, true ) && ! in_array( $ci, $site_colors, true ) ) {
									$site_colors[] = $ci;
								}
								if ( count( $site_colors ) >= 4 ) {
									break;
								}
							}
						}
					}
				}
			}
		}

		// Priority 3A: Theme.json Global Settings (theme & custom palettes).
		if ( count( $site_colors ) < 4 && function_exists( 'wp_get_global_settings' ) ) {
			foreach ( array( 'theme', 'custom' ) as $origin ) {
				if ( count( $site_colors ) >= 4 ) {
					break;
				}
				$fse_palette = wp_get_global_settings( array( 'color', 'palette', $origin ) );
				if ( ! empty( $fse_palette ) && is_array( $fse_palette ) ) {
					foreach ( $fse_palette as $c ) {
						$hex = is_array( $c ) && ! empty( $c['color'] ) ? self::normalize_hex_color( $c['color'] ) : '';
						if ( '' !== $hex && ! in_array( $hex, $light_neutrals, true ) && ! in_array( $hex, $site_colors, true ) ) {
							$site_colors[] = $hex;
						}
						if ( count( $site_colors ) >= 4 ) {
							break;
						}
					}
				}
			}
		}

		// Priority 3B: Astra Global Palette & Customizer theme_mods.
		if ( count( $site_colors ) < 4 ) {
			$astra_settings = get_option( 'astra-settings' );
			if ( is_array( $astra_settings ) && ! empty( $astra_settings['global-color-palette']['palette'] ) && is_array( $astra_settings['global-color-palette']['palette'] ) ) {
				foreach ( $astra_settings['global-color-palette']['palette'] as $ast_color ) {
					$hex = self::normalize_hex_color( $ast_color );
					if ( '' !== $hex && ! in_array( $hex, $light_neutrals, true ) && ! in_array( $hex, $site_colors, true ) ) {
						$site_colors[] = $hex;
					}
					if ( count( $site_colors ) >= 4 ) {
						break;
					}
				}
			}
		}

		if ( count( $site_colors ) < 4 ) {
			$all_mods = get_theme_mods();
			if ( ! empty( $all_mods ) && is_array( $all_mods ) ) {
				foreach ( $all_mods as $mod_key => $mod_val ) {
					if ( is_string( $mod_val ) && preg_match( '/(?:palette|primary|secondary|accent|brand|heading|text|link|color)/i', (string) $mod_key ) ) {
						$hex = self::normalize_hex_color( $mod_val );
						if ( '' !== $hex && ! in_array( $hex, $light_neutrals, true ) && ! in_array( $hex, $site_colors, true ) ) {
							$site_colors[] = $hex;
						}
						if ( count( $site_colors ) >= 4 ) {
							break;
						}
					}
				}
			}
		}

		// Priority 3C: Active Child Theme & Parent Theme style.css :root hex variables.
		if ( count( $site_colors ) < 4 ) {
			$css_paths = array();
			if ( function_exists( 'get_stylesheet_directory' ) ) {
				$css_paths[] = get_stylesheet_directory() . '/style.css';
			}
			if ( function_exists( 'get_template_directory' ) && get_template_directory() !== get_stylesheet_directory() ) {
				$css_paths[] = get_template_directory() . '/style.css';
			}

			foreach ( $css_paths as $css_path ) {
				if ( file_exists( $css_path ) && is_readable( $css_path ) ) {
					$css_content = file_get_contents( $css_path, false, null, 0, 50000 );
					if ( ! empty( $css_content ) ) {
						if ( preg_match_all( '/--(?:e-global-color|global-palette|ast-global-color|wd-primary|primary|secondary|accent|brand|theme|color)[a-zA-Z0-9_-]*\s*:\s*(#[a-fA-F0-9]{3,8})/i', $css_content, $matches ) ) {
							foreach ( $matches[1] as $raw_hex ) {
								$hex = self::normalize_hex_color( $raw_hex );
								if ( '' !== $hex && ! in_array( $hex, $light_neutrals, true ) && ! in_array( $hex, $site_colors, true ) ) {
									$site_colors[] = $hex;
								}
								if ( count( $site_colors ) >= 4 ) {
									break 2;
								}
							}
						}
					}
				}
			}
		}

		// Ensure up to 4 site colors when minimal theme had fewer or zero colors detected.
		if ( empty( $site_colors ) ) {
			$site_colors = array( '#0066FF', '#1E293B', '#475569', '#0EA5E9' );
		} elseif ( count( $site_colors ) < 4 ) {
			$base_hsl = self::hex_to_hsl( $site_colors[0] );
			$fillers  = array(
				strtoupper( self::hsl_to_hex( $base_hsl['h'], min( 0.85, max( 0.45, $base_hsl['s'] * 0.85 ) ), max( 0.22, min( 0.36, $base_hsl['l'] * 0.65 ) ) ) ),
				'#1E293B',
				'#475569',
				strtoupper( self::hsl_to_hex( fmod( $base_hsl['h'] + 18.0, 360.0 ), min( 0.90, max( 0.55, $base_hsl['s'] ) ), max( 0.38, min( 0.56, $base_hsl['l'] ) ) ) ),
			);
			foreach ( $fillers as $filler ) {
				if ( ! in_array( $filler, $site_colors, true ) ) {
					$site_colors[] = $filler;
				}
				if ( count( $site_colors ) >= 4 ) {
					break;
				}
			}
		}
		$site_colors = array_slice( $site_colors, 0, 4 );

		// 4. Dynamic Smart Complementary Colors (2 Suggested Colors) from $site_colors[0] via HSL math.
		$primary_hex = $site_colors[0];
		$hsl         = self::hex_to_hsl( $primary_hex );
		$base_h      = (float) $hsl['h'];
		$base_s      = (float) $hsl['s'];
		$base_l      = (float) $hsl['l'];

		// If $site_colors[0] is completely achromatic (pure gray/black), check if another site color has hue for richer harmony.
		if ( $base_s < 0.08 ) {
			foreach ( $site_colors as $sc ) {
				$sc_hsl = self::hex_to_hsl( $sc );
				if ( $sc_hsl['s'] >= 0.12 ) {
					$base_h = (float) $sc_hsl['h'];
					$base_s = (float) $sc_hsl['s'];
					$base_l = (float) $sc_hsl['l'];
					break;
				}
			}
		}

		$sug1_s = max( 0.72, min( 0.88, $base_s > 0.20 ? $base_s * 1.05 : 0.80 ) );
		$sug1_l = max( 0.44, min( 0.54, ( $base_l > 0.22 && $base_l < 0.78 ) ? $base_l : 0.48 ) );

		// Suggested 1: Split-Complementary / Complementary Accent.
		$comp_offsets = array( 165.0, 180.0, 195.0, 150.0, 210.0, 135.0 );
		$color_sug1   = '';
		foreach ( $comp_offsets as $offset ) {
			$candidate = strtoupper( self::hsl_to_hex( fmod( $base_h + $offset + 360.0, 360.0 ), $sug1_s, $sug1_l ) );
			$too_close = in_array( $candidate, $site_colors, true );
			if ( ! $too_close ) {
				foreach ( $site_colors as $sc ) {
					if ( self::rgb_distance( $candidate, $sc ) < 28.0 ) {
						$too_close = true;
						break;
					}
				}
			}
			if ( ! $too_close ) {
				$color_sug1 = $candidate;
				break;
			}
		}
		if ( '' === $color_sug1 ) {
			$color_sug1 = strtoupper( self::hsl_to_hex( fmod( $base_h + 180.0, 360.0 ), 0.82, 0.50 ) );
			if ( in_array( $color_sug1, $site_colors, true ) ) {
				$color_sug1 = strtoupper( self::hsl_to_hex( fmod( $base_h + 145.0, 360.0 ), 0.85, 0.46 ) );
			}
		}

		// Suggested 2: Analogous / Triadic Accent (guaranteed distinct from all 4 site colors AND $color_sug1).
		$sug2_s         = max( 0.68, min( 0.84, $base_s > 0.20 ? $base_s : 0.76 ) );
		$sug2_l         = max( 0.40, min( 0.52, ( $base_l > 0.22 && $base_l < 0.78 ) ? $base_l * 0.94 : 0.44 ) );
		$analog_offsets = array( -42.0, 120.0, 42.0, 240.0, -75.0, 85.0 );
		$existing_all   = array_merge( $site_colors, array( $color_sug1 ) );
		$color_sug2     = '';

		foreach ( $analog_offsets as $offset ) {
			$candidate = strtoupper( self::hsl_to_hex( fmod( $base_h + $offset + 360.0, 360.0 ), $sug2_s, $sug2_l ) );
			$too_close = in_array( $candidate, $existing_all, true );
			if ( ! $too_close ) {
				foreach ( $existing_all as $ec ) {
					if ( self::rgb_distance( $candidate, $ec ) < 28.0 ) {
						$too_close = true;
						break;
					}
				}
			}
			if ( ! $too_close ) {
				$color_sug2 = $candidate;
				break;
			}
		}
		if ( '' === $color_sug2 ) {
			$color_sug2 = strtoupper( self::hsl_to_hex( fmod( $base_h + 120.0, 360.0 ), 0.76, 0.44 ) );
			if ( in_array( $color_sug2, $existing_all, true ) ) {
				$color_sug2 = strtoupper( self::hsl_to_hex( fmod( $base_h + 240.0, 360.0 ), 0.78, 0.46 ) );
			}
		}

		// Build final 6 color objects (4 site colors + 2 dynamic suggested colors).
		$palette = array();
		foreach ( $site_colors as $tc ) {
			$palette[] = array(
				'color' => $tc,
				'type'  => 'theme',
				'label' => __( 'رنگ سایت / قالب', 'nativly' ),
			);
		}
		$palette[] = array(
			'color' => $color_sug1,
			'type'  => 'suggested',
			'label' => __( 'پیشنهاد هوشمند مکمل متناسب با پالت سایت شما', 'nativly' ),
		);
		$palette[] = array(
			'color' => $color_sug2,
			'type'  => 'suggested',
			'label' => __( 'پیشنهاد هوشمند هماهنگ متناسب با پالت سایت شما', 'nativly' ),
		);

		return $palette;
	}

	/**
	 * Render up to 4 site color circles + vertical divider | + sparkle ✨ + 2 suggested color circles (6 swatches total).
	 *
	 * @param array<int, array{color: string, type: string, label: string}> $site_palette Palette list.
	 * @return void
	 */
	public static function render_palette_swatches( $site_palette ) {
		// 1. Site / Theme Color Swatches (Up to 4)
		foreach ( $site_palette as $p_item ) {
			$color_hex  = is_array( $p_item ) ? $p_item['color'] : $p_item;
			$color_type = is_array( $p_item ) && isset( $p_item['type'] ) ? $p_item['type'] : 'theme';
			if ( 'theme' !== $color_type ) {
				continue;
			}
			/* translators: %s: Hex color code */
			$swatch_title = sprintf( __( 'رنگ سایت: %s', 'nativly' ), $color_hex );
			?>
			<button type="button" class="ntv-inline-swatch" data-color="<?php echo esc_attr( $color_hex ); ?>" style="background-color: <?php echo esc_attr( $color_hex ); ?>;" title="<?php echo esc_attr( $swatch_title ); ?>" aria-label="<?php echo esc_attr( $swatch_title ); ?>"></button>
			<?php
		}
		?>
		<span class="ntv-swatch-divider" aria-hidden="true">|</span>
		<span class="ntv-suggested-label" title="<?php esc_attr_e( 'رنگ‌های پیشنهادی مکمل متناسب با پالت سایت شما', 'nativly' ); ?>">✨</span>
		<?php
		// 2. Suggested Harmonious Color Swatches (2 dynamic colors)
		foreach ( $site_palette as $p_item ) {
			$color_hex  = is_array( $p_item ) ? $p_item['color'] : $p_item;
			$color_type = is_array( $p_item ) && isset( $p_item['type'] ) ? $p_item['type'] : 'theme';
			if ( 'suggested' !== $color_type ) {
				continue;
			}
			/* translators: %s: Hex color code */
			$swatch_title = sprintf( __( 'پیشنهاد هوشمند متناسب با پالت سایت شما: %s', 'nativly' ), $color_hex );
			?>
			<button type="button" class="ntv-inline-swatch ntv-swatch-suggested" data-color="<?php echo esc_attr( $color_hex ); ?>" style="background-color: <?php echo esc_attr( $color_hex ); ?>;" title="<?php echo esc_attr( $swatch_title ); ?>" aria-label="<?php echo esc_attr( $swatch_title ); ?>"></button>
			<?php
		}
	}

	public function register_admin_menu() {
		$this->page_hook = add_menu_page(
			__( 'Nativly PWA & Navbar', 'nativly' ),
			__( 'Nativly', 'nativly' ),
			'manage_options',
			'nativly',
			array( $this, 'render_settings_page' ),
			'dashicons-smartphone',
			65
		);
	}

	/**
	 * Enqueue admin CSS and JS strictly on the Nativly settings screen.
	 *
	 * @param string $hook Current admin screen hook.
	 * @return void
	 */
	public function enqueue_admin_assets( $hook ) {
		if ( $hook !== $this->page_hook ) {
			return;
		}

		$cache_version = (string) get_option( 'ntv_cache_version', NTV_VERSION );

		// Enqueue WordPress Core Pickers & Media.
		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_enqueue_script( 'jquery-ui-sortable' );

		// Nativly Frontend Styles for true glassmorphic live preview in phone mockup.
		wp_enqueue_style(
			'ntv-frontend-css',
			NTV_URL . 'assets/css/ntv-frontend.css',
			array(),
			$cache_version
		);

		// Nativly Admin Styles.
		wp_enqueue_style(
			'ntv-admin-css',
			NTV_URL . 'assets/css/ntv-admin.css',
			array( 'wp-color-picker', 'ntv-frontend-css' ),
			$cache_version
		);

		// Nativly Admin Script.
		wp_enqueue_script(
			'ntv-admin-js',
			NTV_URL . 'assets/js/ntv-admin.js',
			array( 'jquery', 'wp-color-picker', 'jquery-ui-sortable' ),
			$cache_version,
			true
		);

		// Localize script data with Lucide catalog and current settings.
		$icons_catalog = class_exists( 'NTV_Icons' ) ? NTV_Icons::get_all_icons() : array();
		$site_palette  = self::get_site_palette();
		$admin_ui_lang = self::get_admin_ui_lang();
		$languages     = class_exists( 'NTV_I18n' ) ? NTV_I18n::get_languages() : array();
		$default_lang  = class_exists( 'NTV_I18n' ) ? NTV_I18n::get_default_language() : 'fa';

		wp_localize_script(
			'ntv-admin-js',
			'ntvAdminData',
			array(
				'ajaxUrl'         => admin_url( 'admin-ajax.php' ),
				'nonce'           => wp_create_nonce( 'ntv_admin_nonce' ),
				'isRTL'           => ( 'fa' === $admin_ui_lang ),
				'adminUiLang'     => $admin_ui_lang,
				'defaultLang'     => $default_lang,
				'languages'       => $languages,
				'icons'           => $icons_catalog,
				'iconSvgs'        => $icons_catalog,
				'sitePalette'     => $site_palette,
				'presets'         => self::get_presets_config( $site_palette ),
				'currentSettings' => NTV_Core::get_settings(),
				'i18n'            => array(
					'purgeSuccess'    => self::ui_t( 'کش PWA با موفقیت پاک‌سازی و بروزرسانی شد!', 'PWA cache purged and updated successfully!' ),
					'resetConfirm'    => self::ui_t( 'آیا از بازنشانی کلیه تنظیمات به حالت اولیه اطمینان دارید؟ این عمل غیرقابل بازگشت است.', 'Are you sure you want to reset all settings to defaults? This cannot be undone.' ),
					'selectIcon'      => self::ui_t( 'انتخاب آیکون', 'Select Icon' ),
					'selectFontTitle' => self::ui_t( 'انتخاب یا بارگذاری فایل فونت (WOFF2 / WOFF / TTF)', 'Select or Upload Font File (WOFF2 / WOFF / TTF)' ),
					'selectFontBtn'   => self::ui_t( 'انتخاب این فونت', 'Use This Font' ),
					'copied'          => self::ui_t( 'کپی شد!', 'Copied!' ),
					'saveSuccess'     => self::ui_t( 'تنظیمات با موفقیت ذخیره شدند.', 'Settings saved successfully.' ),
					'syncingLang'     => self::ui_t( 'در حال همگام‌سازی...', 'Syncing...' ),
					'syncSuccess'     => self::ui_t( 'آیتم‌ها با موفقیت از زبان اصلی همگام‌سازی و ترجمه شدند!', 'Items synced and translated from primary language!' ),
					'syncError'       => self::ui_t( 'خطا در همگام‌سازی آیتم‌ها.', 'Error syncing language items.' ),
				),
			)
		);
	}

	/**
	 * Register settings, handle Export, Import, and manual form submissions.
	 *
	 * @return void
	 */
	public function register_settings_and_actions() {
		// Handle JSON Export.
		if ( isset( $_GET['action'] ) && 'export_settings' === sanitize_text_field( wp_unslash( $_GET['action'] ) ) ) {
			check_admin_referer( 'ntv_export_action', 'ntv_export_nonce' );

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'اجازه دسترسی ندارید.', 'nativly' ) );
			}

			$settings = NTV_Core::get_settings();
			$json     = wp_json_encode( $settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
			$filename = 'nativly-settings-' . gmdate( 'Y-m-d' ) . '.json';

			header( 'Content-Description: File Transfer' );
			header( 'Content-Type: application/json; charset=utf-8' );
			header( 'Content-Disposition: attachment; filename=' . $filename );
			header( 'Expires: 0' );
			header( 'Cache-Control: must-revalidate' );
			header( 'Pragma: public' );
			header( 'Content-Length: ' . strlen( $json ) );
			echo $json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			exit;
		}

		// Handle JSON Import.
		if ( isset( $_POST['ntv_import_settings_submit'] ) ) {
			check_admin_referer( 'ntv_import_action', 'ntv_import_nonce' );

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'اجازه دسترسی ندارید.', 'nativly' ) );
			}

			if ( ! empty( $_FILES['ntv_import_file']['tmp_name'] ) ) {
				$file_path     = sanitize_text_field( wp_unslash( $_FILES['ntv_import_file']['tmp_name'] ) );
				$file_content  = file_get_contents( $file_path );
				$imported_data = json_decode( $file_content, true );

				if ( is_array( $imported_data ) ) {
					$sanitized = $this->sanitize_settings( $imported_data );
					NTV_Core::update_settings( $sanitized );
			if ( class_exists( 'NTV_I18n' ) ) {
				NTV_I18n::reset_cache();
			}
					add_settings_error( 'ntv_settings', 'ntv_import_success', __( 'تنظیمات با موفقیت درون‌ریزی شدند.', 'nativly' ), 'updated' );
				} else {
					add_settings_error( 'ntv_settings', 'ntv_import_error', __( 'فایل انتخابی معتبر نیست.', 'nativly' ), 'error' );
				}
			}
		}

		// Save Settings from Form POST.
		if ( isset( $_POST['ntv_save_settings_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ntv_save_settings_nonce'] ) ), 'ntv_save_settings' ) ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'اجازه دسترسی ندارید.', 'nativly' ) );
			}

			$raw_input = isset( $_POST['ntv_settings'] ) && is_array( $_POST['ntv_settings'] ) ? wp_unslash( $_POST['ntv_settings'] ) : array();
			$sanitized = $this->sanitize_settings( $raw_input );

			// Check if a new PWA icon was uploaded to auto-generate 192 and 180 icons.
			if ( ! empty( $sanitized['pwa_icon_id'] ) ) {
				$current_settings = NTV_Core::get_settings();
				if ( (int) $current_settings['pwa_icon_id'] !== (int) $sanitized['pwa_icon_id'] ) {
					if ( class_exists( 'NTV_PWA' ) ) {
						NTV_PWA::generate_pwa_icons( (int) $sanitized['pwa_icon_id'] );
						// Reload updated settings after generation.
						$sanitized = NTV_Core::get_settings();
					}
				}
			}

			NTV_Core::update_settings( $sanitized );
			if ( class_exists( 'NTV_I18n' ) ) {
				NTV_I18n::reset_cache();
			}

			// Purge all caching layers (LiteSpeed, WP Rocket, Super Cache, W3TC, SG, Perfmatters, Object Cache).
			self::purge_all_caches();

			$active_tab = isset( $_POST['ntv_active_tab'] ) ? sanitize_key( wp_unslash( $_POST['ntv_active_tab'] ) ) : 'menu';
			if ( ! in_array( $active_tab, array( 'menu', 'styling', 'theme', 'pwa', 'tools', 'diagnostics' ), true ) ) {
				$active_tab = 'menu';
			}

			wp_safe_redirect(
				add_query_arg(
					array(
						'page'             => 'nativly',
						'tab'              => $active_tab,
						'settings-updated' => 'true',
					),
					admin_url( 'admin.php' )
				)
			);
			exit;
		}
	}

	/**
	 * Comprehensive Sanitization of all Settings fields.
	 *
	 * @param array $input Raw input array.
	 * @return array Sanitized array.
	 */
	public function sanitize_settings( array $input ) {
		$defaults = class_exists( 'NTV_Activator' ) ? NTV_Activator::get_default_settings() : array();
		$clean    = $defaults;

		// 1. Menu Builder & Source.
		$clean['menu_source']    = ( isset( $input['menu_source'] ) && 'wp_menu' === $input['menu_source'] ) ? 'wp_menu' : 'custom';
		$clean['wp_nav_menu_id'] = isset( $input['wp_nav_menu_id'] ) ? (int) $input['wp_nav_menu_id'] : 0;

		$clean['menu_items'] = array();
		if ( isset( $input['menu_items'] ) && is_array( $input['menu_items'] ) ) {
			foreach ( $input['menu_items'] as $item ) {
				if ( empty( $item['title'] ) && empty( $item['url'] ) ) {
					continue;
				}

				$custom_svg = '';
				if ( ! empty( $item['custom_svg'] ) && class_exists( 'NTV_Icons' ) ) {
					$custom_svg = NTV_Icons::sanitize_svg( (string) $item['custom_svg'] );
				}

				$clean['menu_items'][] = array(
					'id'         => ! empty( $item['id'] ) ? sanitize_key( $item['id'] ) : uniqid( 'item_' ),
					'title'      => sanitize_text_field( $item['title'] ?? '' ),
					'url'        => esc_url_raw( $item['url'] ?? '' ),
					'icon_type'  => ( isset( $item['icon_type'] ) && 'custom' === $item['icon_type'] ) ? 'custom' : 'lucide',
					'icon'       => sanitize_key( $item['icon'] ?? 'home' ),
					'custom_svg' => $custom_svg,
					'badge_type' => in_array( $item['badge_type'] ?? '', array( 'none', 'wc_cart_count', 'custom' ), true ) ? $item['badge_type'] : 'none',
					'badge_text' => sanitize_text_field( $item['badge_text'] ?? '' ),
					'visibility' => in_array( $item['visibility'] ?? '', array( 'all', 'logged_in', 'guests', 'roles' ), true ) ? $item['visibility'] : 'all',
					'roles'      => isset( $item['roles'] ) && is_array( $item['roles'] ) ? array_map( 'sanitize_key', $item['roles'] ) : array(),
				);
			}
		}

		// Per-Language Menu Items (`nav_items_by_lang`) with automatic default-language sync to `menu_items`.
		$clean['nav_items_by_lang'] = array();
		if ( isset( $input['nav_items_by_lang'] ) && is_array( $input['nav_items_by_lang'] ) ) {
			foreach ( $input['nav_items_by_lang'] as $lang_code => $lang_items ) {
				$lang_key = strtolower( sanitize_key( (string) $lang_code ) );
				if ( '' === $lang_key || ! is_array( $lang_items ) ) {
					continue;
				}
				$sanitized_lang_items = array();
				foreach ( $lang_items as $item ) {
					if ( empty( $item['title'] ) && empty( $item['url'] ) ) {
						continue;
					}
					$custom_svg = '';
					if ( ! empty( $item['custom_svg'] ) && class_exists( 'NTV_Icons' ) ) {
						$custom_svg = NTV_Icons::sanitize_svg( (string) $item['custom_svg'] );
					}
					$sanitized_lang_items[] = array(
						'id'         => ! empty( $item['id'] ) ? sanitize_key( $item['id'] ) : uniqid( 'item_' ),
						'title'      => sanitize_text_field( $item['title'] ?? '' ),
						'url'        => esc_url_raw( $item['url'] ?? '' ),
						'icon_type'  => ( isset( $item['icon_type'] ) && 'custom' === $item['icon_type'] ) ? 'custom' : 'lucide',
						'icon'       => sanitize_key( $item['icon'] ?? 'home' ),
						'custom_svg' => $custom_svg,
						'badge_type' => in_array( $item['badge_type'] ?? '', array( 'none', 'wc_cart_count', 'custom' ), true ) ? $item['badge_type'] : 'none',
						'badge_text' => sanitize_text_field( $item['badge_text'] ?? '' ),
						'visibility' => in_array( $item['visibility'] ?? '', array( 'all', 'logged_in', 'guests', 'roles' ), true ) ? $item['visibility'] : 'all',
						'roles'      => isset( $item['roles'] ) && is_array( $item['roles'] ) ? array_map( 'sanitize_key', $item['roles'] ) : array(),
					);
				}
				$clean['nav_items_by_lang'][ $lang_key ] = $sanitized_lang_items;
			}
			$def_lang = class_exists( 'NTV_I18n' ) ? NTV_I18n::get_default_language() : 'fa';
			if ( ! empty( $clean['nav_items_by_lang'][ $def_lang ] ) ) {
				$clean['menu_items'] = $clean['nav_items_by_lang'][ $def_lang ];
			} elseif ( empty( $clean['menu_items'] ) && ! empty( $clean['nav_items_by_lang'] ) ) {
				$clean['menu_items'] = reset( $clean['nav_items_by_lang'] );
			}
		}

		// Language Switcher & Manual Multilingual Settings (v3.0.0).
		$clean['lang_switcher_enable']       = ! empty( $input['lang_switcher_enable'] ) ? 1 : 0;
		$clean['lang_switcher_placement']    = in_array( $input['lang_switcher_placement'] ?? '', array( 'floating', 'navbar', 'more_menu' ), true ) ? $input['lang_switcher_placement'] : 'floating';
		$clean['lang_switcher_floating_pos'] = ( isset( $input['lang_switcher_floating_pos'] ) && 'top-left' === $input['lang_switcher_floating_pos'] ) ? 'top-left' : 'top-right';
		$clean['lang_switcher_style']        = in_array( $input['lang_switcher_style'] ?? '', array( 'code', 'globe', 'flag' ), true ) ? $input['lang_switcher_style'] : 'code';
		$clean['lang_switcher_globe_icon']   = in_array( $input['lang_switcher_globe_icon'] ?? '', array( 'globe', 'languages', 'globe-2' ), true ) ? $input['lang_switcher_globe_icon'] : 'globe';

		$clean['manual_multilingual_enable'] = ! empty( $input['manual_multilingual_enable'] ) ? 1 : 0;
		$clean['manual_primary_code']        = ! empty( $input['manual_primary_code'] ) ? strtolower( substr( sanitize_key( $input['manual_primary_code'] ), 0, 5 ) ) : 'fa';
		$clean['manual_primary_label']       = ! empty( $input['manual_primary_label'] ) ? sanitize_text_field( $input['manual_primary_label'] ) : 'فارسی';
		$clean['manual_primary_dir']         = ( isset( $input['manual_primary_dir'] ) && 'ltr' === $input['manual_primary_dir'] ) ? 'ltr' : 'rtl';
		$clean['manual_secondary_code']      = ! empty( $input['manual_secondary_code'] ) ? strtolower( substr( sanitize_key( $input['manual_secondary_code'] ), 0, 5 ) ) : 'en';
		$clean['manual_secondary_label']     = ! empty( $input['manual_secondary_label'] ) ? sanitize_text_field( $input['manual_secondary_label'] ) : 'English';
		$clean['manual_secondary_dir']       = ( isset( $input['manual_secondary_dir'] ) && 'rtl' === $input['manual_secondary_dir'] ) ? 'rtl' : 'ltr';
		$clean['manual_secondary_prefix']    = ! empty( $input['manual_secondary_prefix'] ) ? sanitize_text_field( trim( (string) $input['manual_secondary_prefix'] ) ) : '/en/';

		// Per-Language PWA Install Prompt Texts (`pwa_texts_by_lang`).
		$clean['pwa_texts_by_lang'] = array();
		if ( isset( $input['pwa_texts_by_lang'] ) && is_array( $input['pwa_texts_by_lang'] ) ) {
			foreach ( $input['pwa_texts_by_lang'] as $p_lang => $p_texts ) {
				$lang_key = strtolower( sanitize_key( (string) $p_lang ) );
				if ( '' === $lang_key || ! is_array( $p_texts ) ) {
					continue;
				}
				$clean['pwa_texts_by_lang'][ $lang_key ] = array(
					'install_prompt_title' => sanitize_text_field( $p_texts['install_prompt_title'] ?? '' ),
					'install_prompt_desc'  => sanitize_textarea_field( $p_texts['install_prompt_desc'] ?? '' ),
					'install_btn_label'    => sanitize_text_field( $p_texts['install_btn_label'] ?? '' ),
					'dismiss_btn_label'    => sanitize_text_field( $p_texts['dismiss_btn_label'] ?? '' ),
				);
			}
		}

		// Bubble Menu ("More" hamburger submenu).
		$clean['enable_more_menu'] = ! empty( $input['enable_more_menu'] ) ? 1 : 0;
		$clean['more_menu_title']  = ! empty( $input['more_menu_title'] ) ? sanitize_text_field( $input['more_menu_title'] ) : __( 'بیشتر', 'nativly' );
		$clean['more_menu_icon']   = ! empty( $input['more_menu_icon'] ) ? sanitize_key( $input['more_menu_icon'] ) : 'grid';
		$clean['more_menu_items']  = array();

		if ( ! empty( $input['more_menu_items'] ) && is_array( $input['more_menu_items'] ) ) {
			foreach ( $input['more_menu_items'] as $b_item ) {
				if ( empty( $b_item['title'] ) && empty( $b_item['url'] ) ) {
					continue;
				}

				$custom_svg = '';
				if ( ! empty( $b_item['custom_svg'] ) && class_exists( 'NTV_Icons' ) ) {
					$custom_svg = NTV_Icons::sanitize_svg( (string) $b_item['custom_svg'] );
				}

				$clean['more_menu_items'][] = array(
					'id'         => ! empty( $b_item['id'] ) ? sanitize_key( $b_item['id'] ) : uniqid( 'bitem_' ),
					'title'      => sanitize_text_field( $b_item['title'] ?? '' ),
					'url'        => esc_url_raw( $b_item['url'] ?? '' ),
					'icon_type'  => ( isset( $b_item['icon_type'] ) && 'custom' === $b_item['icon_type'] ) ? 'custom' : 'lucide',
					'icon'       => sanitize_key( $b_item['icon'] ?? 'compass' ),
					'custom_svg' => $custom_svg,
					'visibility' => in_array( $b_item['visibility'] ?? '', array( 'all', 'logged_in', 'guests' ), true ) ? $b_item['visibility'] : 'all',
					'roles'      => isset( $b_item['roles'] ) && is_array( $b_item['roles'] ) ? array_map( 'sanitize_key', $b_item['roles'] ) : array(),
				);
			}
		}

		// 2. Glass Styling, Presets, Dual Units & Typography.
		$allowed_presets        = array( 'auto_brand', 'liquid_glass', 'material_you', 'minimal_mono', 'frosted_dark', 'custom' );
		$raw_preset             = sanitize_key( $input['preset_style'] ?? ( $input['active_preset'] ?? 'frosted_dark' ) );
		$clean['preset_style']  = in_array( $raw_preset, $allowed_presets, true ) ? $raw_preset : 'frosted_dark';
		$clean['active_preset'] = $clean['preset_style'];
		$clean['style_preset']  = $clean['preset_style'];

		$clean['active_pill_bg']      = self::sanitize_rgba_or_hex( $input['active_pill_bg'] ?? '', 'rgba(0, 102, 255, 1)' );
		$clean['active_text_color']   = self::sanitize_rgba_or_hex( $input['active_text_color'] ?? '', 'rgba(255, 255, 255, 1)' );
		$clean['inactive_icon_color'] = self::sanitize_rgba_or_hex( $input['inactive_icon_color'] ?? '', 'rgba(255, 255, 255, 0.86)' );
		$clean['glass_bg_color']      = self::sanitize_rgba_or_hex( $input['glass_bg_color'] ?? '', 'rgba(15, 18, 26, 0.86)' );
		$clean['glass_border_color']  = self::sanitize_rgba_or_hex( $input['glass_border_color'] ?? '', 'rgba(255, 255, 255, 0.14)' );
		$clean['glass_opacity']       = isset( $input['glass_opacity'] ) ? floatval( $input['glass_opacity'] ) : 0.86;

		// Dual Unit (% | px) Sliders.
		$clean['blur_unit']  = ( isset( $input['blur_unit'] ) && 'px' === $input['blur_unit'] ) ? 'px' : '%';
		$blur_max            = ( 'px' === $clean['blur_unit'] ) ? 40 : 100;
		$clean['glass_blur'] = isset( $input['glass_blur'] ) ? min( $blur_max, max( 0, absint( $input['glass_blur'] ) ) ) : ( 'px' === $clean['blur_unit'] ? 20 : 50 );

		$clean['radius_unit']   = ( isset( $input['radius_unit'] ) && 'px' === $input['radius_unit'] ) ? 'px' : '%';
		$radius_max             = ( 'px' === $clean['radius_unit'] ) ? 50 : 100;
		$clean['border_radius'] = isset( $input['border_radius'] ) ? min( $radius_max, max( 0, absint( $input['border_radius'] ) ) ) : ( 'px' === $clean['radius_unit'] ? 50 : 100 );

		$clean['pill_radius_unit']   = ( isset( $input['pill_radius_unit'] ) && 'px' === $input['pill_radius_unit'] ) ? 'px' : '%';
		$pill_radius_max             = ( 'px' === $clean['pill_radius_unit'] ) ? 50 : 100;
		$clean['pill_border_radius'] = isset( $input['pill_border_radius'] ) ? min( $pill_radius_max, max( 0, absint( $input['pill_border_radius'] ) ) ) : ( 'px' === $clean['pill_radius_unit'] ? 50 : 100 );

		$clean['bottom_offset_unit']   = ( isset( $input['bottom_offset_unit'] ) && 'px' === $input['bottom_offset_unit'] ) ? 'px' : '%';
		$offset_max                    = ( 'px' === $clean['bottom_offset_unit'] ) ? 60 : 100;
		$raw_offset_input              = $input['mobile_bottom_offset'] ?? ( $input['bottom_offset'] ?? null );
		$clean['mobile_bottom_offset'] = null !== $raw_offset_input ? min( $offset_max, max( 0, absint( $raw_offset_input ) ) ) : ( 'px' === $clean['bottom_offset_unit'] ? 12 : 25 );

		// Typography & Custom Font Upload.
		$clean['font_mode']        = ( isset( $input['font_mode'] ) && 'custom' === $input['font_mode'] ) ? 'custom' : 'site';
		$clean['custom_font_url']  = ! empty( $input['custom_font_url'] ) ? esc_url_raw( trim( (string) $input['custom_font_url'] ) ) : '';
		$clean['custom_font_name'] = ! empty( $input['custom_font_name'] ) ? sanitize_text_field( $input['custom_font_name'] ) : '';

		// Navbar Width Mode.
		$clean['navbar_width_mode']   = in_array( $input['navbar_width_mode'] ?? '', array( 'auto', 'full', 'custom' ), true ) ? $input['navbar_width_mode'] : 'auto';
		$clean['navbar_custom_width'] = ! empty( $input['navbar_custom_width'] ) ? sanitize_text_field( $input['navbar_custom_width'] ) : '90%';

		$clean['desktop_position']    = in_array( $input['desktop_position'] ?? '', array( 'hidden', 'top', 'bottom' ), true ) ? $input['desktop_position'] : 'hidden';
		$clean['body_bottom_padding'] = isset( $input['body_bottom_padding'] ) ? absint( $input['body_bottom_padding'] ) : 85;

		// 3. Theme & Native App Feel.
		$hide_header                     = ( ! empty( $input['hide_theme_header'] ) || ! empty( $input['hide_mobile_header'] ) ) ? 1 : 0;
		$clean['hide_theme_header']      = $hide_header;
		$clean['hide_mobile_header']     = $hide_header;
		$clean['header_hiding_preset']   = sanitize_key( $input['header_hiding_preset'] ?? 'auto' );
		$clean['custom_header_selector'] = sanitize_text_field( $input['custom_header_selector'] ?? '' );
		$clean['hide_header_device']     = in_array( $input['hide_header_device'] ?? '', array( 'mobile', 'mobile_tablet', 'all' ), true ) ? $input['hide_header_device'] : 'mobile';

		// Mobile App Top Bar Module (v3.1.0).
		$clean['top_bar_enable']              = ! empty( $input['top_bar_enable'] ) ? 1 : 0;
		$clean['top_bar_logo_url']            = ! empty( $input['top_bar_logo_url'] ) ? esc_url_raw( trim( (string) $input['top_bar_logo_url'] ) ) : '';
		$clean['top_bar_scrolled_logo_url']   = ! empty( $input['top_bar_scrolled_logo_url'] ) ? esc_url_raw( trim( (string) $input['top_bar_scrolled_logo_url'] ) ) : '';
		$clean['top_bar_logo_height']         = isset( $input['top_bar_logo_height'] ) ? min( 48, max( 20, absint( $input['top_bar_logo_height'] ) ) ) : 32;
		$clean['top_bar_style']               = in_array( $input['top_bar_style'] ?? '', array( 'full_width', 'floating_pill', 'logo_only', 'scroll_morph' ), true ) ? $input['top_bar_style'] : 'full_width';
		$clean['top_bar_morph_target']        = in_array( $input['top_bar_morph_target'] ?? '', array( 'floating_pill', 'full_width' ), true ) ? $input['top_bar_morph_target'] : 'floating_pill';
		$clean['top_bar_scroll_threshold']    = isset( $input['top_bar_scroll_threshold'] ) ? min( 300, max( 10, absint( $input['top_bar_scroll_threshold'] ) ) ) : 60;
		$clean['top_bar_scroll_behavior']     = in_array( $input['top_bar_scroll_behavior'] ?? '', array( 'static', 'smart_hide', 'sticky' ), true ) ? $input['top_bar_scroll_behavior'] : 'sticky';
		$clean['top_bar_radius_tr']           = isset( $input['top_bar_radius_tr'] ) ? min( 60, max( 0, absint( $input['top_bar_radius_tr'] ) ) ) : 0;
		$clean['top_bar_radius_tl']           = isset( $input['top_bar_radius_tl'] ) ? min( 60, max( 0, absint( $input['top_bar_radius_tl'] ) ) ) : 0;
		$clean['top_bar_radius_bl']           = isset( $input['top_bar_radius_bl'] ) ? min( 60, max( 0, absint( $input['top_bar_radius_bl'] ) ) ) : 20;
		$clean['top_bar_radius_br']           = isset( $input['top_bar_radius_br'] ) ? min( 60, max( 0, absint( $input['top_bar_radius_br'] ) ) ) : 20;
		$clean['top_bar_radius_linked']       = ! empty( $input['top_bar_radius_linked'] ) ? 1 : 0;
		$clean['top_bar_bg_color']            = self::sanitize_rgba_or_hex( $input['top_bar_bg_color'] ?? '', 'rgba(255, 255, 255, 0.88)' );
		$clean['top_bar_scrolled_bg_color']   = self::sanitize_rgba_or_hex( $input['top_bar_scrolled_bg_color'] ?? '', 'rgba(255, 255, 255, 0.96)' );
		$clean['top_bar_icon_color']          = self::sanitize_rgba_or_hex( $input['top_bar_icon_color'] ?? '', '#111827' );
		$clean['top_bar_scrolled_icon_color'] = self::sanitize_rgba_or_hex( $input['top_bar_scrolled_icon_color'] ?? '', '#111827' );
		$clean['top_bar_blur']                = isset( $input['top_bar_blur'] ) ? min( 30, max( 0, absint( $input['top_bar_blur'] ) ) ) : 16;
		$allowed_slots                        = array( 'none', 'back_btn', 'lang_switcher', 'search_link' );
		$clean['top_bar_left_slot']           = in_array( $input['top_bar_left_slot'] ?? '', $allowed_slots, true ) ? $input['top_bar_left_slot'] : 'none';
		$clean['top_bar_right_slot']          = in_array( $input['top_bar_right_slot'] ?? '', $allowed_slots, true ) ? $input['top_bar_right_slot'] : 'none';

		$clean['enable_safe_area']         = ! empty( $input['enable_safe_area'] ) ? 1 : 0;
		$clean['enable_overscroll_none']   = ! empty( $input['enable_overscroll_none'] ) ? 1 : 0;
		$clean['disable_ui_select']        = ! empty( $input['disable_ui_select'] ) ? 1 : 0;
		$clean['enable_view_transitions']  = ! empty( $input['enable_view_transitions'] ) ? 1 : 0;

		$clean['page_targeting_mode']  = ( isset( $input['page_targeting_mode'] ) && 'specific' === $input['page_targeting_mode'] ) ? 'specific' : 'global';
		$clean['specific_page_ids']    = isset( $input['specific_page_ids'] ) && is_array( $input['specific_page_ids'] ) ? array_map( 'absint', $input['specific_page_ids'] ) : array();
		$clean['excluded_page_ids']    = isset( $input['excluded_page_ids'] ) && is_array( $input['excluded_page_ids'] ) ? array_map( 'absint', $input['excluded_page_ids'] ) : array();
		$clean['excluded_urls']        = ! empty( $input['excluded_urls'] ) ? sanitize_textarea_field( $input['excluded_urls'] ) : '';
		$clean['exclude_on_cart']      = ! empty( $input['exclude_on_cart'] ) ? 1 : 0;
		$clean['exclude_on_checkout']  = ! empty( $input['exclude_on_checkout'] ) ? 1 : 0;
		$clean['hide_cart_for_guests'] = ! empty( $input['hide_cart_for_guests'] ) ? 1 : 0;
		$clean['user_visibility']      = in_array( $input['user_visibility'] ?? '', array( 'all', 'logged_in', 'guests', 'roles' ), true ) ? $input['user_visibility'] : 'all';
		$clean['allowed_roles']        = isset( $input['allowed_roles'] ) && is_array( $input['allowed_roles'] ) ? array_map( 'sanitize_key', $input['allowed_roles'] ) : array();

		// 4. PWA & Install Prompt.
		$clean['enable_pwa']                  = ! empty( $input['enable_pwa'] ) ? 1 : 0;
		$clean['app_name']                    = sanitize_text_field( $input['app_name'] ?? get_bloginfo( 'name' ) );
		$clean['app_short_name']              = sanitize_text_field( $input['app_short_name'] ?? get_bloginfo( 'name' ) );
		$clean['app_description']             = sanitize_textarea_field( $input['app_description'] ?? get_bloginfo( 'description' ) );
		$clean['theme_color']                 = ! empty( $input['theme_color'] ) ? ( sanitize_hex_color( $input['theme_color'] ) ?: '' ) : '';
		$clean['background_color']            = ! empty( $input['background_color'] ) ? ( sanitize_hex_color( $input['background_color'] ) ?: '#ffffff' ) : '#ffffff';
		$clean['pwa_icon_id']                 = isset( $input['pwa_icon_id'] ) ? absint( $input['pwa_icon_id'] ) : 0;
		$clean['pwa_icon_512']                = esc_url_raw( $input['pwa_icon_512'] ?? '' );
		$clean['pwa_icon_192']                = esc_url_raw( $input['pwa_icon_192'] ?? '' );
		$clean['pwa_icon_180']                = esc_url_raw( $input['pwa_icon_180'] ?? '' );
		$clean['offline_page_id']             = isset( $input['offline_page_id'] ) ? absint( $input['offline_page_id'] ) : 0;
		$clean['enable_install_prompt']       = ! empty( $input['enable_install_prompt'] ) ? 1 : 0;
		$clean['install_prompt_delay']        = isset( $input['install_prompt_delay'] ) ? absint( $input['install_prompt_delay'] ) : 3;
		$clean['install_prompt_min_views']    = isset( $input['install_prompt_min_views'] ) ? absint( $input['install_prompt_min_views'] ) : 2;
		$clean['install_prompt_cooldown_days'] = isset( $input['install_prompt_cooldown_days'] ) ? absint( $input['install_prompt_cooldown_days'] ) : 7;

		// PWA Custom Styling.
		$clean['pwa_custom_style_enable']     = ! empty( $input['pwa_custom_style_enable'] ) ? 1 : 0;
		$clean['pwa_bg_color']                = self::sanitize_rgba_or_hex( $input['pwa_bg_color'] ?? '', 'rgba(18, 20, 28, 0.95)' );
		$clean['pwa_text_color']              = self::sanitize_rgba_or_hex( $input['pwa_text_color'] ?? '', '#ffffff' );
		$clean['pwa_btn_bg']                  = self::sanitize_rgba_or_hex( $input['pwa_btn_bg'] ?? '', '#00a8e8' );
		$clean['pwa_btn_text']                = self::sanitize_rgba_or_hex( $input['pwa_btn_text'] ?? '', '#ffffff' );
		$clean['pwa_blur']                    = isset( $input['pwa_blur'] ) ? min( 100, max( 0, absint( $input['pwa_blur'] ) ) ) : 50;

		// 5. General & Uninstall.
		$clean['delete_data_on_uninstall'] = ! empty( $input['delete_data_on_uninstall'] ) ? 1 : 0;

		return $clean;
	}

	/**
	 * AJAX Handler: Purge PWA Cache and bust client Service Workers.
	 *
	 * @return void
	 */
	/**
	 * Purge all major WordPress caching plugins, optimizer caches, and object caches.
	 *
	 * Supports LiteSpeed, WP Rocket, WP Super Cache, W3 Total Cache,
	 * WP Fastest Cache, SiteGround Optimizer, Perfmatters, and WordPress Object Cache.
	 *
	 * @return void
	 */
	public static function purge_all_caches() {
		// 1. LiteSpeed Cache
		if ( has_action( 'litespeed_purge_all' ) ) {
			do_action( 'litespeed_purge_all' );
		}

		// 2. WP Rocket
		if ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain();
		}

		// 3. WP Super Cache
		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache();
		}

		// 4. W3 Total Cache
		if ( function_exists( 'w3tc_flush_all' ) ) {
			w3tc_flush_all();
		}

		// 5. WP Fastest Cache
		if ( isset( $GLOBALS['wp_fastest_cache'] ) && method_exists( $GLOBALS['wp_fastest_cache'], 'deleteCache' ) ) {
			$GLOBALS['wp_fastest_cache']->deleteCache( true );
		}

		// 6. SiteGround Optimizer
		if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
			sg_cachepress_purge_cache();
		}

		// 7. Perfmatters Used CSS / Cache
		if ( class_exists( '\Perfmatters\CSS' ) && method_exists( '\Perfmatters\CSS', 'clear_used_css' ) ) {
			\Perfmatters\CSS::clear_used_css();
		}

		// 8. Core WordPress Object Cache
		if ( function_exists( 'wp_cache_flush' ) ) {
			wp_cache_flush();
		}
	}

	public function ajax_purge_cache() {
		check_ajax_referer( 'ntv_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'اجازه دسترسی ندارید.', 'nativly' ) ) );
		}

		// Update cache version to timestamp.
		$new_version = time();
		update_option( 'ntv_cache_version', $new_version, false );

		// Purge all caching layers.
		self::purge_all_caches();

		wp_send_json_success(
			array(
				'message' => __( 'کش با موفقیت پاک‌سازی شد.', 'nativly' ),
				'version' => $new_version,
			)
		);
	}

	/**
	 * AJAX Handler: Reset all settings to defaults.
	 *
	 * @return void
	 */
	public function ajax_reset_settings() {
		check_ajax_referer( 'ntv_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'اجازه دسترسی ندارید.', 'nativly' ) ) );
		}

		$defaults = class_exists( 'NTV_Activator' ) ? NTV_Activator::get_default_settings() : array();
		NTV_Core::update_settings( $defaults );

		wp_send_json_success(
			array(
				'message' => __( 'تمامی تنظیمات با موفقیت به حالت پیش‌فرض بازگردانی شدند.', 'nativly' ),
			)
		);
	}

	/**
	 * AJAX Handler: Auto-Sync navbar items from primary language to a target language.
	 *
	 * Copies items, preserves all icons & badges, and resolves translated URLs & titles
	 * via NTV_I18n::get_translated_url().
	 *
	 * @return void
	 */
	public function ajax_sync_lang_items() {
		check_ajax_referer( 'ntv_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'اجازه دسترسی ندارید.', 'nativly' ) ) );
		}

		$target_lang = isset( $_POST['target_lang'] ) ? strtolower( sanitize_key( wp_unslash( $_POST['target_lang'] ) ) ) : '';
		if ( '' === $target_lang ) {
			wp_send_json_error( array( 'message' => __( 'کد زبان مقصد نامعتبر است.', 'nativly' ) ) );
		}

		$source_items = array();
		if ( isset( $_POST['source_items'] ) && is_array( $_POST['source_items'] ) ) {
			$source_items = wp_unslash( $_POST['source_items'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		} else {
			$settings     = NTV_Core::get_settings();
			$def_lang     = class_exists( 'NTV_I18n' ) ? NTV_I18n::get_default_language() : 'fa';
			$source_items = ! empty( $settings['nav_items_by_lang'][ $def_lang ] )
				? $settings['nav_items_by_lang'][ $def_lang ]
				: ( $settings['menu_items'] ?? array() );
		}

		$synced = array();
		foreach ( $source_items as $idx => $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$orig_url   = esc_url_raw( (string) ( $item['url'] ?? '' ) );
			$orig_title = sanitize_text_field( (string) ( $item['title'] ?? '' ) );
			$translated = class_exists( 'NTV_I18n' ) ? NTV_I18n::get_translated_url( $orig_url, $target_lang ) : array(
				'url'   => $orig_url,
				'title' => '',
			);

			$synced[] = array(
				'id'         => 'item_' . $target_lang . '_' . $idx . '_' . wp_rand( 100, 999 ),
				'title'      => ! empty( $translated['title'] ) ? sanitize_text_field( $translated['title'] ) : $orig_title,
				'url'        => ! empty( $translated['url'] ) ? esc_url_raw( $translated['url'] ) : $orig_url,
				'icon_type'  => ( isset( $item['icon_type'] ) && 'custom' === $item['icon_type'] ) ? 'custom' : 'lucide',
				'icon'       => sanitize_key( (string) ( $item['icon'] ?? 'home' ) ),
				'custom_svg' => ! empty( $item['custom_svg'] ) && class_exists( 'NTV_Icons' ) ? NTV_Icons::sanitize_svg( (string) $item['custom_svg'] ) : '',
				'badge_type' => in_array( $item['badge_type'] ?? '', array( 'none', 'wc_cart_count', 'custom' ), true ) ? $item['badge_type'] : 'none',
				'badge_text' => sanitize_text_field( (string) ( $item['badge_text'] ?? '' ) ),
				'visibility' => in_array( $item['visibility'] ?? '', array( 'all', 'logged_in', 'guests', 'roles' ), true ) ? $item['visibility'] : 'all',
			);
		}

		wp_send_json_success(
			array(
				'items'   => $synced,
				'message' => self::ui_t( 'آیتم‌ها با موفقیت همگام‌سازی شدند.', 'Items synced successfully.' ),
			)
		);
	}

	/**
	 * AJAX Handler: Persist Admin UI Language preference (`fa` or `en`) in user meta `ntv_admin_ui_lang`.
	 *
	 * @return void
	 */
	public function ajax_set_admin_lang() {
		check_ajax_referer( 'ntv_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'اجازه دسترسی ندارید.', 'nativly' ) ) );
		}

		$lang = isset( $_POST['lang'] ) ? strtolower( sanitize_key( wp_unslash( $_POST['lang'] ) ) ) : 'fa';
		if ( ! in_array( $lang, array( 'fa', 'en' ), true ) ) {
			$lang = 'fa';
		}

		$user_id = get_current_user_id();
		if ( $user_id > 0 ) {
			update_user_meta( $user_id, 'ntv_admin_ui_lang', $lang );
		}

		wp_send_json_success( array( 'lang' => $lang ) );
	}

	/**
	 * Render Nativly Admin Settings Page.
	 *
	 * @return void
	 */
	public function render_settings_page() {
		$settings      = NTV_Core::get_settings();
		$admin_ui_lang = self::get_admin_ui_lang();
		$is_rtl        = ( 'fa' === $admin_ui_lang );
		$dir           = $is_rtl ? 'rtl' : 'ltr';
		$wrap_class    = $is_rtl ? 'wrap ntv-admin-wrap' : 'wrap ntv-admin-wrap ntv-admin-ltr';
		$active_tab    = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'menu';
		if ( ! in_array( $active_tab, array( 'menu', 'styling', 'theme', 'pwa', 'tools', 'diagnostics' ), true ) ) {
			$active_tab = 'menu';
		}

		$languages    = class_exists( 'NTV_I18n' ) ? NTV_I18n::get_languages() : array();
		$default_lang = class_exists( 'NTV_I18n' ) ? NTV_I18n::get_default_language() : 'fa';
		$is_multi     = count( $languages ) > 1;

		if ( isset( $_GET['settings-updated'] ) && 'true' === $_GET['settings-updated'] ) {
			add_settings_error( 'ntv_settings', 'ntv_settings_saved', self::ui_t( 'تنظیمات Nativly با موفقیت ذخیره شدند.', 'Nativly settings saved successfully.' ), 'updated' );
		}
		?>
		<div class="<?php echo esc_attr( $wrap_class ); ?>" dir="<?php echo esc_attr( $dir ); ?>">
			<!-- WP Core Header Anchor to ensure admin notices stay above header -->
			<hr class="wp-header-end">

			<!-- Header -->
			<div class="ntv-admin-header">
				<div class="ntv-admin-brand">
					<div class="ntv-brand-icon">
						<svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
							<rect x="5" y="2" width="14" height="20" rx="2" ry="2"></rect>
							<line x1="12" y1="18" x2="12.01" y2="18"></line>
						</svg>
					</div>
					<div>
						<h1 class="ntv-admin-title">Nativly</h1>
						<p class="ntv-admin-tagline"><?php echo esc_html( self::ui_t( 'تبدیل وردپرس به اپلیکیشن بومی با نوبار گسترش‌پذیر شیشه‌ای و PWA', 'Transform WordPress into a native-like PWA with an expanding glassmorphic navbar' ) ); ?> <span class="ntv-version-tag">v<?php echo esc_html( defined( 'NTV_VERSION' ) ? NTV_VERSION : '3.1.0' ); ?></span></p>
					</div>
				</div>
				<div class="ntv-header-actions">
					<!-- Bilingual Admin UI Toggle Pill (FA | EN) -->
					<div class="ntv-admin-lang-toggle" role="group" aria-label="<?php echo esc_attr( self::ui_t( 'زبان پنل مدیریت', 'Admin Panel Language' ) ); ?>">
						<button type="button" class="ntv-admin-lang-btn <?php echo 'fa' === $admin_ui_lang ? 'is-active' : ''; ?>" data-admin-lang="fa">FA</button>
						<button type="button" class="ntv-admin-lang-btn <?php echo 'en' === $admin_ui_lang ? 'is-active' : ''; ?>" data-admin-lang="en">EN</button>
					</div>
					<button type="button" id="ntv-purge-cache-btn" class="button button-secondary ntv-btn-action">
						<span class="dashicons dashicons-update"></span>
						<?php echo esc_html( self::ui_t( 'پاک‌سازی کش', 'Purge Cache' ) ); ?>
					</button>
				</div>
			</div>

			<!-- Notices -->
			<?php settings_errors( 'ntv_settings' ); ?>
			<div id="ntv-ajax-notice" class="notice" style="display:none;"><p></p></div>

			<!-- Main Two-Column Layout -->
			<div class="ntv-layout-container">
				<!-- Settings Column -->
				<div class="ntv-settings-col">
					<!-- Tab Navigation -->
					<nav class="ntv-tabs-nav" role="tablist">
						<button type="button" class="ntv-tab-btn <?php echo 'menu' === $active_tab ? 'is-active' : ''; ?>" data-tab="menu"><?php echo esc_html( self::ui_t( 'آیتم‌های نوبار', 'Navbar Items' ) ); ?></button>
						<button type="button" class="ntv-tab-btn <?php echo 'styling' === $active_tab ? 'is-active' : ''; ?>" data-tab="styling"><?php echo esc_html( self::ui_t( 'طراحی شیشه‌ای و استایل', 'Glass Styling' ) ); ?></button>
						<button type="button" class="ntv-tab-btn <?php echo 'theme' === $active_tab ? 'is-active' : ''; ?>" data-tab="theme"><?php echo esc_html( self::ui_t( 'قالب و حس اپلیکیشن', 'Theme & Native Feel' ) ); ?></button>
						<button type="button" class="ntv-tab-btn <?php echo 'pwa' === $active_tab ? 'is-active' : ''; ?>" data-tab="pwa"><?php echo esc_html( self::ui_t( 'اپلیکیشن و PWA', 'App & PWA' ) ); ?></button>
						<button type="button" class="ntv-tab-btn <?php echo 'tools' === $active_tab ? 'is-active' : ''; ?>" data-tab="tools"><?php echo esc_html( self::ui_t( 'ابزارها و کش', 'Tools & Cache' ) ); ?></button>
						<button type="button" class="ntv-tab-btn <?php echo 'diagnostics' === $active_tab ? 'is-active' : ''; ?>" data-tab="diagnostics"><?php echo esc_html( self::ui_t( 'وضعیت و عیب‌یابی', 'Diagnostics' ) ); ?></button>
					</nav>

					<!-- Settings Form (Tabs 1-4) -->
					<form id="ntv-settings-form" method="post" action="">
						<?php wp_nonce_field( 'ntv_save_settings', 'ntv_save_settings_nonce' ); ?>
						<input type="hidden" name="ntv_active_tab" id="ntv-active-tab-input" value="<?php echo esc_attr( $active_tab ); ?>">

						<!-- Tab 1: Menu Items -->
						<div id="ntv-tab-menu" class="ntv-tab-content <?php echo 'menu' === $active_tab ? 'is-active' : ''; ?>">
							<div class="ntv-card">
								<h3 class="ntv-card-title"><?php esc_html_e( 'منبع آیتم‌های نوبار', 'nativly' ); ?></h3>
								<div class="ntv-radio-group">
									<label>
										<input type="radio" name="ntv_settings[menu_source]" value="custom" <?php checked( $settings['menu_source'], 'custom' ); ?>>
										<strong><?php esc_html_e( 'منوساز اختصاصی Nativly (پیشنهادی)', 'nativly' ); ?></strong>
										<span class="ntv-hint"><?php esc_html_e( 'قابلیت تغییر آیکون، نشان (Badge)، و تعیین دسترسی اختصاصی برای هر آیتم.', 'nativly' ); ?></span>
									</label>
									<label>
										<input type="radio" name="ntv_settings[menu_source]" value="wp_menu" <?php checked( $settings['menu_source'], 'wp_menu' ); ?>>
										<strong><?php esc_html_e( 'فهرست پیش‌فرض وردپرس', 'nativly' ); ?></strong>
										<span class="ntv-hint"><?php esc_html_e( 'استفاده از فهرست‌های استاندارد وردپرس (مناسب برای سازگاری خودکار با WPML و Polylang).', 'nativly' ); ?></span>
									</label>
								</div>

								<div id="ntv-wp-menu-select-wrap" class="ntv-field-group" style="<?php echo 'wp_menu' === $settings['menu_source'] ? '' : 'display:none;'; ?>">
									<label for="ntv-wp-menu-id"><?php esc_html_e( 'انتخاب فهرست وردپرس:', 'nativly' ); ?></label>
									<select name="ntv_settings[wp_nav_menu_id]" id="ntv-wp-menu-id" class="regular-text">
										<option value="0"><?php esc_html_e( '— انتخاب فهرست —', 'nativly' ); ?></option>
										<?php
										$menus = wp_get_nav_menus();
										foreach ( $menus as $menu ) {
											echo '<option value="' . esc_attr( (string) $menu->term_id ) . '" ' . selected( $settings['wp_nav_menu_id'], $menu->term_id, false ) . '>' . esc_html( $menu->name ) . '</option>';
										}
										?>
									</select>
								</div>
							</div>

							<!-- Custom Menu Repeater (Single or Per-Language Tabs) -->
							<div id="ntv-custom-repeater-wrap" class="ntv-card ntv-mt-4" style="<?php echo 'custom' === $settings['menu_source'] ? '' : 'display:none;'; ?>">
								<div class="ntv-card-header-flex">
									<div>
										<h3 class="ntv-card-title"><?php echo esc_html( self::ui_t( 'آیتم‌های نوار ناوبری', 'Navigation Bar Items' ) ); ?></h3>
										<p class="ntv-card-subtitle"><?php echo esc_html( self::ui_t( 'با درگ اند دراپ ترتیب آیتم‌ها را تغییر دهید. تب فعال به طور خودکار باز می‌شود.', 'Drag and drop to reorder items. The active tab expands automatically.' ) ); ?></p>
									</div>
									<button type="button" id="ntv-add-menu-item-btn" class="button button-secondary">
										<span class="dashicons dashicons-plus-alt2"></span> <?php echo esc_html( self::ui_t( 'افزودن آیتم جدید', 'Add New Item' ) ); ?>
									</button>
								</div>

								<?php if ( $is_multi ) : ?>
									<!-- Per-Language Tabs Bar -->
									<div class="ntv-lang-tabs-bar" role="tablist">
										<?php foreach ( $languages as $l_idx => $l_info ) :
											$l_code    = (string) $l_info['code'];
											$is_def_l  = ( $l_code === $default_lang ) || ( 0 === $l_idx && ! in_array( $default_lang, array_column( $languages, 'code' ), true ) );
											?>
											<button type="button"
											        class="ntv-lang-tab-btn <?php echo $is_def_l ? 'is-active' : ''; ?>"
											        data-lang="<?php echo esc_attr( $l_code ); ?>"
											        data-is-default="<?php echo $is_def_l ? '1' : '0'; ?>">
												<span class="ntv-lang-tab-flag"><?php echo esc_html( $l_info['flag_emoji'] ); ?></span>
												<span><?php echo esc_html( $l_info['name'] . ' (' . $l_info['short_code'] . ')' ); ?></span>
											</button>
										<?php endforeach; ?>
									</div>

									<?php foreach ( $languages as $l_idx => $l_info ) :
										$l_code   = (string) $l_info['code'];
										$is_def_l = ( $l_code === $default_lang ) || ( 0 === $l_idx && ! in_array( $default_lang, array_column( $languages, 'code' ), true ) );
										$l_items  = ! empty( $settings['nav_items_by_lang'][ $l_code ] ) && is_array( $settings['nav_items_by_lang'][ $l_code ] )
											? $settings['nav_items_by_lang'][ $l_code ]
											: ( $is_def_l && ! empty( $settings['menu_items'] ) ? $settings['menu_items'] : array() );
										$prefix   = 'ntv_settings[nav_items_by_lang][' . $l_code . ']';
										?>
										<div class="ntv-lang-repeater-pane <?php echo $is_def_l ? 'is-active' : ''; ?>" data-lang="<?php echo esc_attr( $l_code ); ?>" style="<?php echo $is_def_l ? '' : 'display:none;'; ?>">
											<?php if ( ! $is_def_l ) : ?>
												<div class="ntv-lang-sync-bar">
													<span class="ntv-hint" style="margin:0;"><?php echo esc_html( self::ui_t( 'می‌توانید آیتم‌ها را به صورت خودکار از زبان اصلی کپی و لینک‌ها را ترجمه کنید:', 'Copy items from primary language and auto-resolve translated page URLs & titles:' ) ); ?></span>
													<button type="button" class="button button-secondary ntv-sync-lang-items-btn" data-target-lang="<?php echo esc_attr( $l_code ); ?>">
														<span class="dashicons dashicons-update-alt"></span>
														<?php echo esc_html( self::ui_t( 'همگام‌سازی خودکار از زبان اصلی', 'Auto-Sync from Primary Language' ) ); ?>
													</button>
												</div>
											<?php endif; ?>

											<div id="<?php echo $is_def_l ? 'ntv-menu-items-list' : 'ntv-menu-items-list-' . esc_attr( $l_code ); ?>"
											     class="ntv-sortable-list ntv-lang-items-list"
											     data-lang="<?php echo esc_attr( $l_code ); ?>"
											     data-field-prefix="<?php echo esc_attr( $prefix ); ?>">
												<?php
												foreach ( $l_items as $idx => $item ) :
													$this->render_menu_item_row( $idx, $item, $prefix );
												endforeach;
												?>
											</div>
										</div>
									<?php endforeach; ?>
								<?php else : ?>
									<div id="ntv-menu-items-list" class="ntv-sortable-list ntv-lang-items-list" data-lang="default" data-field-prefix="ntv_settings[menu_items]">
										<?php
										$items = ! empty( $settings['menu_items'] ) && is_array( $settings['menu_items'] ) ? $settings['menu_items'] : array();
										foreach ( $items as $idx => $item ) :
											$this->render_menu_item_row( $idx, $item, 'ntv_settings[menu_items]' );
										endforeach;
										?>
									</div>
								<?php endif; ?>
							</div>

							<!-- Multilingual Engine & Language Switcher Settings (v3.0.0) -->
							<?php
							$detected_provider = class_exists( 'NTV_I18n' ) ? NTV_I18n::detect_provider() : 'none';
							$provider_label    = class_exists( 'NTV_I18n' ) ? NTV_I18n::get_provider_label( $detected_provider ) : 'Single Language';
							$ls_placement      = $settings['lang_switcher_placement'] ?? 'floating';
							$ls_floating_pos   = $settings['lang_switcher_floating_pos'] ?? 'top-right';
							$ls_style          = $settings['lang_switcher_style'] ?? 'code';
							$ls_globe_icon     = $settings['lang_switcher_globe_icon'] ?? 'globe';
							?>
							<div class="ntv-card ntv-mt-4">
								<div class="ntv-card-header-flex">
									<div>
										<h3 class="ntv-card-title"><?php echo esc_html( self::ui_t( 'تنظیمات سوییچر تغییر زبان (Language Switcher)', 'Multilingual & Language Switcher Settings' ) ); ?></h3>
										<p class="ntv-card-subtitle"><?php echo esc_html( self::ui_t( 'موتور شناسایی‌شده:', 'Detected Provider:' ) . ' ' . $provider_label ); ?></p>
									</div>
									<label class="ntv-switch-label">
										<input type="checkbox" name="ntv_settings[lang_switcher_enable]" id="ntv-lang-switcher-enable" value="1" <?php checked( ! empty( $settings['lang_switcher_enable'] ) ); ?>>
										<span><?php echo esc_html( self::ui_t( 'فعال‌سازی سوییچر زبان', 'Enable Language Switcher' ) ); ?></span>
									</label>
								</div>

								<!-- Manual Multilingual Mode Toggle -->
								<div class="ntv-field-group ntv-mt-2">
									<label class="ntv-switch-label">
										<input type="checkbox" name="ntv_settings[manual_multilingual_enable]" id="ntv-manual-multilingual-enable" value="1" <?php checked( ! empty( $settings['manual_multilingual_enable'] ) ); ?>>
										<span><?php echo esc_html( self::ui_t( 'حالت دوزبانه دستی (بدون نیاز به WPML یا Polylang)', 'Manual Multilingual Mode (without WPML / Polylang)' ) ); ?></span>
									</label>
								</div>

								<div id="ntv-manual-multilingual-box" class="ntv-manual-lang-box" style="<?php echo ! empty( $settings['manual_multilingual_enable'] ) ? '' : 'display:none;'; ?>">
									<div class="ntv-grid-3">
										<div class="ntv-field-group">
											<label><?php echo esc_html( self::ui_t( 'کد زبان اصلی:', 'Primary Code:' ) ); ?></label>
											<input type="text" name="ntv_settings[manual_primary_code]" value="<?php echo esc_attr( $settings['manual_primary_code'] ?? 'fa' ); ?>" class="small-text" placeholder="fa">
										</div>
										<div class="ntv-field-group">
											<label><?php echo esc_html( self::ui_t( 'نام زبان اصلی:', 'Primary Label:' ) ); ?></label>
											<input type="text" name="ntv_settings[manual_primary_label]" value="<?php echo esc_attr( $settings['manual_primary_label'] ?? 'فارسی' ); ?>" class="regular-text" placeholder="فارسی">
										</div>
										<div class="ntv-field-group">
											<label><?php echo esc_html( self::ui_t( 'جهت زبان اصلی:', 'Primary Direction:' ) ); ?></label>
											<select name="ntv_settings[manual_primary_dir]">
												<option value="rtl" <?php selected( $settings['manual_primary_dir'] ?? 'rtl', 'rtl' ); ?>>RTL</option>
												<option value="ltr" <?php selected( $settings['manual_primary_dir'] ?? 'rtl', 'ltr' ); ?>>LTR</option>
											</select>
										</div>
									</div>
									<div class="ntv-grid-2 ntv-mt-2">
										<div class="ntv-field-group">
											<label><?php echo esc_html( self::ui_t( 'کد زبان دوم:', 'Secondary Code:' ) ); ?></label>
											<input type="text" name="ntv_settings[manual_secondary_code]" value="<?php echo esc_attr( $settings['manual_secondary_code'] ?? 'en' ); ?>" class="small-text" placeholder="en">
										</div>
										<div class="ntv-field-group">
											<label><?php echo esc_html( self::ui_t( 'نام زبان دوم:', 'Secondary Label:' ) ); ?></label>
											<input type="text" name="ntv_settings[manual_secondary_label]" value="<?php echo esc_attr( $settings['manual_secondary_label'] ?? 'English' ); ?>" class="regular-text" placeholder="English">
										</div>
										<div class="ntv-field-group">
											<label><?php echo esc_html( self::ui_t( 'جهت زبان دوم:', 'Secondary Direction:' ) ); ?></label>
											<select name="ntv_settings[manual_secondary_dir]">
												<option value="ltr" <?php selected( $settings['manual_secondary_dir'] ?? 'ltr', 'ltr' ); ?>>LTR</option>
												<option value="rtl" <?php selected( $settings['manual_secondary_dir'] ?? 'ltr', 'rtl' ); ?>>RTL</option>
											</select>
										</div>
										<div class="ntv-field-group">
											<label><?php echo esc_html( self::ui_t( 'پیشوند آدرس یا دامنه زبان دوم:', 'Secondary URL Prefix:' ) ); ?></label>
											<input type="text" name="ntv_settings[manual_secondary_prefix]" value="<?php echo esc_attr( $settings['manual_secondary_prefix'] ?? '/en/' ); ?>" class="regular-text" style="direction:ltr;text-align:left;" placeholder="/en/">
										</div>
									</div>
								</div>

								<div id="ntv-lang-switcher-options" class="ntv-mt-3" style="<?php echo ! empty( $settings['lang_switcher_enable'] ) ? '' : 'display:none;'; ?>">
									<div class="ntv-grid-2">
										<div class="ntv-field-group">
											<label for="ntv-lang-switcher-placement"><?php echo esc_html( self::ui_t( 'محل نمایش سوییچر زبان:', 'Switcher Placement:' ) ); ?></label>
											<select name="ntv_settings[lang_switcher_placement]" id="ntv-lang-switcher-placement" class="regular-text">
												<option value="floating" <?php selected( $ls_placement, 'floating' ); ?>><?php echo esc_html( self::ui_t( 'دکمه حبابی شناور جدا از نوبار (Floating Glass Bubble)', 'Floating Glass Bubble (Top Corner)' ) ); ?></option>
												<option value="navbar" <?php selected( $ls_placement, 'navbar' ); ?>><?php echo esc_html( self::ui_t( 'داخل نوبار اصلی (Inside Main Navbar)', 'Inside Main Navbar' ) ); ?></option>
												<option value="more_menu" <?php selected( $ls_placement, 'more_menu' ); ?>><?php echo esc_html( self::ui_t( 'داخل منوی «بیشتر» (Inside More Bubble Menu)', 'Inside More Bubble Menu' ) ); ?></option>
											</select>
										</div>

										<div class="ntv-field-group" id="ntv-lang-floating-pos-wrap" style="<?php echo 'floating' === $ls_placement ? '' : 'display:none;'; ?>">
											<label for="ntv-lang-floating-pos"><?php echo esc_html( self::ui_t( 'موقعیت دکمه حبابی شناور:', 'Floating Bubble Position:' ) ); ?></label>
											<select name="ntv_settings[lang_switcher_floating_pos]" id="ntv-lang-floating-pos" class="regular-text">
												<option value="top-right" <?php selected( $ls_floating_pos, 'top-right' ); ?>><?php echo esc_html( self::ui_t( 'بالا راست (Top Right)', 'Top Right' ) ); ?></option>
												<option value="top-left" <?php selected( $ls_floating_pos, 'top-left' ); ?>><?php echo esc_html( self::ui_t( 'بالا چپ (Top Left)', 'Top Left' ) ); ?></option>
											</select>
										</div>
									</div>

									<div class="ntv-grid-2 ntv-mt-2">
										<div class="ntv-field-group">
											<label for="ntv-lang-switcher-style"><?php echo esc_html( self::ui_t( 'استایل نمایش سوییچر:', 'Display Style:' ) ); ?></label>
											<select name="ntv_settings[lang_switcher_style]" id="ntv-lang-switcher-style" class="regular-text">
												<option value="code" <?php selected( $ls_style, 'code' ); ?>><?php echo esc_html( self::ui_t( 'کد دوحرفی زبان (FA / EN / AR)', '2-Letter Code (FA / EN / AR)' ) ); ?></option>
												<option value="globe" <?php selected( $ls_style, 'globe' ); ?>><?php echo esc_html( self::ui_t( 'آیکون کره زمین (Globe Icon)', 'Globe Icon' ) ); ?></option>
												<option value="flag" <?php selected( $ls_style, 'flag' ); ?>><?php echo esc_html( self::ui_t( 'پرچم کشورها (Country Flags)', 'Country Flags' ) ); ?></option>
											</select>
										</div>

										<div class="ntv-field-group" id="ntv-lang-globe-icon-wrap" style="<?php echo 'globe' === $ls_style ? '' : 'display:none;'; ?>">
											<label for="ntv-lang-globe-icon"><?php echo esc_html( self::ui_t( 'نوع آیکون کره زمین:', 'Globe Icon Variant:' ) ); ?></label>
											<select name="ntv_settings[lang_switcher_globe_icon]" id="ntv-lang-globe-icon" class="regular-text">
												<option value="globe" <?php selected( $ls_globe_icon, 'globe' ); ?>><?php echo esc_html( self::ui_t( 'کره زمین کلاسیک (globe)', 'Classic Globe (globe)' ) ); ?></option>
												<option value="languages" <?php selected( $ls_globe_icon, 'languages' ); ?>><?php echo esc_html( self::ui_t( 'آیکون ترجمه A/文 (languages)', 'Translate A/文 (languages)' ) ); ?></option>
												<option value="globe-2" <?php selected( $ls_globe_icon, 'globe-2' ); ?>><?php echo esc_html( self::ui_t( 'کره زمین مینیمال (globe-2)', 'Minimalist Globe (globe-2)' ) ); ?></option>
											</select>
										</div>
									</div>
								</div>
							</div>

							<!-- Glass Bubble Popover Submenu ("More" Hamburger Item) -->
							<div class="ntv-card ntv-mt-4">
								<div class="ntv-card-header-flex">
									<div>
										<h3 class="ntv-card-title"><?php esc_html_e( 'منوی حبابی بیشتر (Glass Bubble Submenu)', 'nativly' ); ?></h3>
										<p class="ntv-card-subtitle"><?php esc_html_e( 'نمایش لینک‌های فرعی (مانند درباره ما، تماس با ما، مقالات و...) در یک حباب شیشه‌ای شناور در بالای نوبار هنگام کلیک روی دکمه بیشتر.', 'nativly' ); ?></p>
									</div>
									<label class="ntv-switch-label">
										<input type="checkbox" name="ntv_settings[enable_more_menu]" id="ntv-enable-more-menu" value="1" <?php checked( ! empty( $settings['enable_more_menu'] ) ); ?>>
										<span><?php esc_html_e( 'فعال‌سازی منوی حبابی', 'nativly' ); ?></span>
									</label>
								</div>

								<div id="ntv-more-menu-settings-wrap" style="<?php echo ! empty( $settings['enable_more_menu'] ) ? '' : 'display:none;'; ?>">
									<div class="ntv-grid-2">
										<div class="ntv-field-group">
											<label for="ntv-more-menu-title"><?php esc_html_e( 'عنوان دکمه بازکننده:', 'nativly' ); ?></label>
											<input type="text" name="ntv_settings[more_menu_title]" id="ntv-more-menu-title" value="<?php echo esc_attr( $settings['more_menu_title'] ?? __( 'بیشتر', 'nativly' ) ); ?>" class="regular-text">
										</div>
										<div class="ntv-field-group">
											<label><?php esc_html_e( 'آیکون دکمه بازکننده:', 'nativly' ); ?></label>
											<div style="display:flex; align-items:center; gap:10px;">
												<div class="ntv-row-preview-icon">
													<button type="button" class="ntv-row-icon-trigger" id="ntv-more-menu-icon-trigger" title="<?php esc_attr_e( 'تغییر آیکون', 'nativly' ); ?>">
														<span class="ntv-row-current-icon" id="ntv-more-menu-icon-preview">
															<?php echo NTV_Icons::get_icon_svg( $settings['more_menu_icon'] ?? 'grid' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
														</span>
													</button>
												</div>
												<input type="hidden" name="ntv_settings[more_menu_icon]" id="ntv-more-menu-icon-input" value="<?php echo esc_attr( $settings['more_menu_icon'] ?? 'grid' ); ?>">
												<span class="ntv-hint"><?php esc_html_e( 'کلیک کنید تا آیکون تغییر کند (پیش‌فرض: grid یا menu)', 'nativly' ); ?></span>
											</div>
										</div>
									</div>

									<div class="ntv-mt-3">
										<div class="ntv-card-header-flex">
											<div>
												<h4 style="margin:0 0 4px; font-size:14px; font-weight:700; color:#0F172A;"><?php esc_html_e( 'آیتم‌های منوی حبابی', 'nativly' ); ?></h4>
												<p class="ntv-hint"><?php esc_html_e( 'آیتم‌ها و لینک‌هایی که داخل حباب شیشه‌ای نمایش داده خواهند شد.', 'nativly' ); ?></p>
											</div>
											<button type="button" id="ntv-add-bubble-item-btn" class="button button-secondary">
												<span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e( 'افزودن آیتم حبابی', 'nativly' ); ?>
											</button>
										</div>

										<div id="ntv-bubble-menu-items-list" class="ntv-sortable-list">
											<?php
											$bubble_items = ! empty( $settings['more_menu_items'] ) && is_array( $settings['more_menu_items'] ) ? $settings['more_menu_items'] : array();
											foreach ( $bubble_items as $b_idx => $b_item ) :
												$this->render_bubble_menu_item_row( $b_idx, $b_item );
											endforeach;
											?>
										</div>
									</div>
								</div>
							</div>
						</div>

						<!-- Tab 2: Glass Styling & Presets -->
						<div id="ntv-tab-styling" class="ntv-tab-content <?php echo 'styling' === $active_tab ? 'is-active' : ''; ?>">
							<?php
							$site_palette         = self::get_site_palette();
							$brand_primary_hex    = ! empty( $site_palette[0]['color'] ) ? $site_palette[0]['color'] : '#0066FF';
							$current_preset_style = ! empty( $settings['preset_style'] ) ? (string) $settings['preset_style'] : ( ! empty( $settings['active_preset'] ) ? (string) $settings['active_preset'] : 'frosted_dark' );
							?>
							<div class="ntv-card">
								<h3 class="ntv-card-title"><?php esc_html_e( 'سیستم‌های طراحی و تم‌های آماده (Design Presets)', 'nativly' ); ?></h3>
								<p class="ntv-card-subtitle"><?php esc_html_e( 'با یک کلیک یکی از ۵ زبان طراحی استاندارد را اعمال کنید؛ سپس می‌توانید هر رنگ یا اسلایدری را به دلخواه ویرایش نمایید:', 'nativly' ); ?></p>
								<div class="ntv-presets-grid">
									<button type="button" class="ntv-preset-card <?php echo 'auto_brand' === $current_preset_style ? 'is-selected' : ''; ?>" data-preset="auto_brand">
										<span class="ntv-preset-mini-bar" style="background: rgba(16, 18, 26, 0.88); border-color: rgba(255,255,255,0.14);">
											<span class="ntv-preset-mini-pill" style="background: <?php echo esc_attr( $brand_primary_hex ); ?>;"></span>
											<span class="ntv-preset-mini-dot" style="background: rgba(255,255,255,0.88);"></span>
											<span class="ntv-preset-mini-dot" style="background: rgba(255,255,255,0.88);"></span>
										</span>
										<strong><?php esc_html_e( 'تم هوشمند برند شما ✨', 'nativly' ); ?></strong>
										<small><?php esc_html_e( 'هماهنگ خودکار با رنگ اصلی سایت شما', 'nativly' ); ?></small>
									</button>

									<button type="button" class="ntv-preset-card <?php echo 'liquid_glass' === $current_preset_style ? 'is-selected' : ''; ?>" data-preset="liquid_glass">
										<span class="ntv-preset-mini-bar ntv-mini-liquid" style="background: linear-gradient(135deg, rgba(46,52,70,0.72) 0%, rgba(26,28,36,0.58) 100%); border-color: rgba(255,255,255,0.34); box-shadow: inset 0 1.5px 1px rgba(255,255,255,0.55), 0 4px 12px rgba(15,23,42,0.22);">
											<span class="ntv-preset-mini-pill" style="background: rgba(255,255,255,0.28); border: 1px solid rgba(255,255,255,0.35); box-shadow: inset 0 1px 0.5px rgba(255,255,255,0.55);"></span>
											<span class="ntv-preset-mini-dot" style="background: rgba(255,255,255,0.92);"></span>
											<span class="ntv-preset-mini-dot" style="background: rgba(255,255,255,0.92);"></span>
										</span>
										<strong>Apple Liquid Glass</strong>
										<small><?php esc_html_e( 'شیشه براق و فوق‌شفاف به سبک iOS 26', 'nativly' ); ?></small>
									</button>

									<button type="button" class="ntv-preset-card <?php echo 'material_you' === $current_preset_style ? 'is-selected' : ''; ?>" data-preset="material_you">
										<span class="ntv-preset-mini-bar" style="background: rgba(248,250,252,0.96); border-color: rgba(15,23,42,0.12);">
											<span class="ntv-preset-mini-pill" style="background: <?php echo esc_attr( $brand_primary_hex ); ?>29; border: 1px solid <?php echo esc_attr( $brand_primary_hex ); ?>55;"></span>
											<span class="ntv-preset-mini-dot" style="background: rgba(30,41,59,0.88);"></span>
											<span class="ntv-preset-mini-dot" style="background: rgba(30,41,59,0.88);"></span>
										</span>
										<strong>Material You (M3)</strong>
										<small><?php esc_html_e( 'سطح مات روشن + کپسول تونال برند گوگل', 'nativly' ); ?></small>
									</button>

									<button type="button" class="ntv-preset-card <?php echo 'minimal_mono' === $current_preset_style ? 'is-selected' : ''; ?>" data-preset="minimal_mono">
										<span class="ntv-preset-mini-bar" style="background: rgba(11,11,15,0.94); border-color: rgba(255,255,255,0.16);">
											<span class="ntv-preset-mini-pill" style="background: #FFFFFF;"></span>
											<span class="ntv-preset-mini-dot" style="background: rgba(255,255,255,0.85);"></span>
											<span class="ntv-preset-mini-dot" style="background: rgba(255,255,255,0.85);"></span>
										</span>
										<strong>Minimal Monochrome</strong>
										<small><?php esc_html_e( 'سیاه و سفید خالص با کنتراست بالا (Swiss)', 'nativly' ); ?></small>
									</button>

									<button type="button" class="ntv-preset-card <?php echo 'frosted_dark' === $current_preset_style ? 'is-selected' : ''; ?>" data-preset="frosted_dark">
										<span class="ntv-preset-mini-bar" style="background: rgba(15, 18, 26, 0.86); border-color: rgba(255,255,255,0.14);">
											<span class="ntv-preset-mini-pill" style="background: #0066FF;"></span>
											<span class="ntv-preset-mini-dot" style="background: rgba(255,255,255,0.86);"></span>
											<span class="ntv-preset-mini-dot" style="background: rgba(255,255,255,0.86);"></span>
										</span>
										<strong><?php esc_html_e( 'Frosted Dark (کلاسیک تیره)', 'nativly' ); ?></strong>
										<small><?php esc_html_e( 'شیشه مات تیره خوانا با کپسول درخشان', 'nativly' ); ?></small>
									</button>
								</div>
								<input type="hidden" name="ntv_settings[preset_style]" id="ntv-preset-style-input" value="<?php echo esc_attr( $current_preset_style ); ?>">
								<input type="hidden" name="ntv_settings[active_preset]" id="ntv-active-preset-input" value="<?php echo esc_attr( $current_preset_style ); ?>">
							</div>

							<!-- Color Pickers Card (Single Clean Horizontal Rows) -->
							<div class="ntv-card ntv-mt-4">
								<h3 class="ntv-card-title"><?php esc_html_e( 'تنظیمات رنگ و شفافیت کپسول شیشه‌ای', 'nativly' ); ?></h3>
								<p class="ntv-card-subtitle"><?php esc_html_e( 'تنظیم رنگ‌های اختصاصی برای کپسول فعال، آیکون‌ها و شیشه زمینه. با کلیک روی رنگ‌های سراسری قالب (سمت چپ هر ردیف) کد رنگ فوراً اعمال می‌شود:', 'nativly' ); ?></p>

								<?php
								$parsed_pill_bg  = self::parse_color_and_opacity( $settings['active_pill_bg'], '#0066FF', 100 );
								$parsed_pill_txt = self::parse_color_and_opacity( $settings['active_text_color'], '#FFFFFF', 100 );
								$parsed_inactive = self::parse_color_and_opacity( $settings['inactive_icon_color'], '#FFFFFF', 72 );
								$parsed_bg       = self::parse_color_and_opacity( $settings['glass_bg_color'], '#12141C', 86 );
								$parsed_border   = self::parse_color_and_opacity( $settings['glass_border_color'], '#FFFFFF', 12 );
								?>

								<div class="ntv-color-rows-wrap">
									<!-- Row 1: Active Pill Background -->
									<div class="ntv-color-row-inline ntv-color-with-opacity" data-target="ntv-active-pill-bg">
										<div class="ntv-color-row-label">
											<label><?php esc_html_e( 'رنگ پس‌زمینه کپسول فعال:', 'nativly' ); ?></label>
										</div>
										<div class="ntv-color-row-controls">
											<input type="text" class="ntv-color-picker ntv-rgba-base-color" value="<?php echo esc_attr( $parsed_pill_bg['hex'] ); ?>" data-default-color="#0047FF">
											<div class="ntv-opacity-control ntv-opacity-slider-inline">
												<span class="ntv-opacity-slider-title"><?php esc_html_e( 'شفافیت:', 'nativly' ); ?></span>
												<input type="range" class="ntv-opacity-slider" min="0" max="100" step="1" value="<?php echo esc_attr( (string) $parsed_pill_bg['opacity'] ); ?>">
												<span class="ntv-opacity-val" id="ntv-active-pill-opacity-val"><?php echo esc_html( (string) $parsed_pill_bg['opacity'] ); ?>%</span>
											</div>
											<input type="hidden" name="ntv_settings[active_pill_bg]" id="ntv-active-pill-bg" value="<?php echo esc_attr( $settings['active_pill_bg'] ); ?>">
										</div>
										<div class="ntv-color-row-swatches ntv-inline-swatches">
											<?php self::render_palette_swatches( $site_palette ); ?>
										</div>
									</div>

									<!-- Row 2: Active Text & Icon -->
									<div class="ntv-color-row-inline ntv-color-with-opacity" data-target="ntv-active-text-color">
										<div class="ntv-color-row-label">
											<label><?php esc_html_e( 'رنگ متن و آیکون کپسول فعال:', 'nativly' ); ?></label>
										</div>
										<div class="ntv-color-row-controls">
											<input type="text" class="ntv-color-picker ntv-rgba-base-color" value="<?php echo esc_attr( $parsed_pill_txt['hex'] ); ?>" data-default-color="#FFFFFF">
											<div class="ntv-opacity-control ntv-opacity-slider-inline">
												<span class="ntv-opacity-slider-title"><?php esc_html_e( 'شفافیت:', 'nativly' ); ?></span>
												<input type="range" class="ntv-opacity-slider" min="0" max="100" step="1" value="<?php echo esc_attr( (string) $parsed_pill_txt['opacity'] ); ?>">
												<span class="ntv-opacity-val" id="ntv-active-text-opacity-val"><?php echo esc_html( (string) $parsed_pill_txt['opacity'] ); ?>%</span>
											</div>
											<input type="hidden" name="ntv_settings[active_text_color]" id="ntv-active-text-color" value="<?php echo esc_attr( $settings['active_text_color'] ); ?>">
										</div>
										<div class="ntv-color-row-swatches ntv-inline-swatches">
											<?php self::render_palette_swatches( $site_palette ); ?>
										</div>
									</div>

									<!-- Row 3: Inactive Icon Color -->
									<div class="ntv-color-row-inline ntv-color-with-opacity" data-target="ntv-inactive-icon-color">
										<div class="ntv-color-row-label">
											<label><?php esc_html_e( 'رنگ آیکون‌های غیرفعال:', 'nativly' ); ?></label>
										</div>
										<div class="ntv-color-row-controls">
											<input type="text" class="ntv-color-picker ntv-rgba-base-color" value="<?php echo esc_attr( $parsed_inactive['hex'] ); ?>" data-default-color="#FFFFFF">
											<div class="ntv-opacity-control ntv-opacity-slider-inline">
												<span class="ntv-opacity-slider-title"><?php esc_html_e( 'شفافیت:', 'nativly' ); ?></span>
												<input type="range" class="ntv-opacity-slider" min="0" max="100" step="1" value="<?php echo esc_attr( (string) $parsed_inactive['opacity'] ); ?>">
												<span class="ntv-opacity-val" id="ntv-inactive-opacity-val"><?php echo esc_html( (string) $parsed_inactive['opacity'] ); ?>%</span>
											</div>
											<input type="hidden" name="ntv_settings[inactive_icon_color]" id="ntv-inactive-icon-color" value="<?php echo esc_attr( $settings['inactive_icon_color'] ); ?>">
										</div>
										<div class="ntv-color-row-swatches ntv-inline-swatches">
											<?php self::render_palette_swatches( $site_palette ); ?>
										</div>
									</div>

									<!-- Row 4: Glass Background -->
									<div class="ntv-color-row-inline ntv-color-with-opacity" data-target="ntv-glass-bg-color">
										<div class="ntv-color-row-label">
											<label><?php esc_html_e( 'رنگ و شفافیت شیشه نوبار:', 'nativly' ); ?></label>
										</div>
										<div class="ntv-color-row-controls">
											<input type="text" class="ntv-color-picker ntv-rgba-base-color" value="<?php echo esc_attr( $parsed_bg['hex'] ); ?>" data-default-color="#121218">
											<div class="ntv-opacity-control ntv-opacity-slider-inline">
												<span class="ntv-opacity-slider-title"><?php esc_html_e( 'شفافیت:', 'nativly' ); ?></span>
												<input type="range" class="ntv-opacity-slider" min="0" max="100" step="1" value="<?php echo esc_attr( (string) $parsed_bg['opacity'] ); ?>">
												<span class="ntv-opacity-val" id="ntv-bg-opacity-val"><?php echo esc_html( (string) $parsed_bg['opacity'] ); ?>%</span>
											</div>
											<input type="hidden" name="ntv_settings[glass_bg_color]" id="ntv-glass-bg-color" value="<?php echo esc_attr( $settings['glass_bg_color'] ); ?>">
										</div>
										<div class="ntv-color-row-swatches ntv-inline-swatches">
											<?php self::render_palette_swatches( $site_palette ); ?>
										</div>
									</div>

									<!-- Row 5: Glass Border -->
									<div class="ntv-color-row-inline ntv-color-with-opacity" data-target="ntv-glass-border-color">
										<div class="ntv-color-row-label">
											<label><?php esc_html_e( 'رنگ بوردر شیشه‌ای (Border):', 'nativly' ); ?></label>
										</div>
										<div class="ntv-color-row-controls">
											<input type="text" class="ntv-color-picker ntv-rgba-base-color" value="<?php echo esc_attr( $parsed_border['hex'] ); ?>" data-default-color="#FFFFFF">
											<div class="ntv-opacity-control ntv-opacity-slider-inline">
												<span class="ntv-opacity-slider-title"><?php esc_html_e( 'شفافیت:', 'nativly' ); ?></span>
												<input type="range" class="ntv-opacity-slider" min="0" max="100" step="1" value="<?php echo esc_attr( (string) $parsed_border['opacity'] ); ?>">
												<span class="ntv-opacity-val" id="ntv-border-opacity-val"><?php echo esc_html( (string) $parsed_border['opacity'] ); ?>%</span>
											</div>
											<input type="hidden" name="ntv_settings[glass_border_color]" id="ntv-glass-border-color" value="<?php echo esc_attr( $settings['glass_border_color'] ); ?>">
										</div>
										<div class="ntv-color-row-swatches ntv-inline-swatches">
											<?php self::render_palette_swatches( $site_palette ); ?>
										</div>
									</div>
								</div>

								<?php
								// Normalize slider values with Dual Unit (% | px) support.
								$blur_unit = ( isset( $settings['blur_unit'] ) && 'px' === $settings['blur_unit'] ) ? 'px' : '%';
								$blur_max  = ( 'px' === $blur_unit ) ? 40 : 100;
								$blur_raw  = isset( $settings['glass_blur'] ) ? (int) $settings['glass_blur'] : ( 'px' === $blur_unit ? 20 : 50 );
								$blur_val  = min( $blur_max, max( 0, $blur_raw ) );

								$radius_unit = ( isset( $settings['radius_unit'] ) && 'px' === $settings['radius_unit'] ) ? 'px' : '%';
								$radius_max  = ( 'px' === $radius_unit ) ? 50 : 100;
								$radius_raw  = isset( $settings['border_radius'] ) ? (int) $settings['border_radius'] : ( 'px' === $radius_unit ? 50 : 100 );
								$radius_val  = min( $radius_max, max( 0, $radius_raw ) );

								$pill_radius_unit = ( isset( $settings['pill_radius_unit'] ) && 'px' === $settings['pill_radius_unit'] ) ? 'px' : '%';
								$pill_radius_max  = ( 'px' === $pill_radius_unit ) ? 50 : 100;
								$pill_radius_raw  = isset( $settings['pill_border_radius'] ) ? (int) $settings['pill_border_radius'] : ( 'px' === $pill_radius_unit ? 50 : 100 );
								$pill_radius_val  = min( $pill_radius_max, max( 0, $pill_radius_raw ) );

								$offset_unit = ( isset( $settings['bottom_offset_unit'] ) && 'px' === $settings['bottom_offset_unit'] ) ? 'px' : '%';
								$offset_max  = ( 'px' === $offset_unit ) ? 60 : 100;
								$offset_raw  = isset( $settings['mobile_bottom_offset'] ) ? (int) $settings['mobile_bottom_offset'] : ( 'px' === $offset_unit ? 12 : 25 );
								$offset_val  = min( $offset_max, max( 0, $offset_raw ) );

								$font_mode        = ( isset( $settings['font_mode'] ) && 'custom' === $settings['font_mode'] ) ? 'custom' : 'site';
								$custom_font_url  = ! empty( $settings['custom_font_url'] ) ? $settings['custom_font_url'] : '';
								$custom_font_name = ! empty( $settings['custom_font_name'] ) ? $settings['custom_font_name'] : '';
								?>
								<div class="ntv-sliders-stack ntv-mt-4">
									<div class="ntv-slider-row">
										<div class="ntv-slider-label">
											<label for="ntv-glass-blur"><?php esc_html_e( 'شدت تاری پس‌زمینه (Blur):', 'nativly' ); ?></label>
										</div>
										<div class="ntv-slider-control">
											<input type="range" name="ntv_settings[glass_blur]" id="ntv-glass-blur" min="0" max="<?php echo esc_attr( (string) $blur_max ); ?>" step="1" value="<?php echo esc_attr( (string) $blur_val ); ?>" class="ntv-slider">
										</div>
										<div class="ntv-slider-badge-wrap">
											<span class="ntv-slider-val-badge" id="ntv-blur-val"><?php echo esc_html( (string) $blur_val . $blur_unit ); ?></span>
											<div class="ntv-unit-toggle" data-slider="ntv-glass-blur" data-badge="ntv-blur-val" data-unit-input="ntv-blur-unit" data-px-max="40" data-px-scale="40">
												<button type="button" class="ntv-unit-btn <?php echo '%' === $blur_unit ? 'is-active' : ''; ?>" data-unit="%">%</button>
												<button type="button" class="ntv-unit-btn <?php echo 'px' === $blur_unit ? 'is-active' : ''; ?>" data-unit="px">px</button>
												<input type="hidden" name="ntv_settings[blur_unit]" id="ntv-blur-unit" value="<?php echo esc_attr( $blur_unit ); ?>">
											</div>
										</div>
									</div>
									<div class="ntv-slider-row">
										<div class="ntv-slider-label">
											<label for="ntv-border-radius"><?php esc_html_e( 'گردی گوشه‌های کادر نوبار (Navbar Radius):', 'nativly' ); ?></label>
										</div>
										<div class="ntv-slider-control">
											<input type="range" name="ntv_settings[border_radius]" id="ntv-border-radius" min="0" max="<?php echo esc_attr( (string) $radius_max ); ?>" step="1" value="<?php echo esc_attr( (string) $radius_val ); ?>" class="ntv-slider">
										</div>
										<div class="ntv-slider-badge-wrap">
											<span class="ntv-slider-val-badge" id="ntv-radius-val"><?php echo esc_html( (string) $radius_val . $radius_unit ); ?></span>
											<div class="ntv-unit-toggle" data-slider="ntv-border-radius" data-badge="ntv-radius-val" data-unit-input="ntv-radius-unit" data-px-max="50" data-px-scale="50" data-capsule="1">
												<button type="button" class="ntv-unit-btn <?php echo '%' === $radius_unit ? 'is-active' : ''; ?>" data-unit="%">%</button>
												<button type="button" class="ntv-unit-btn <?php echo 'px' === $radius_unit ? 'is-active' : ''; ?>" data-unit="px">px</button>
												<input type="hidden" name="ntv_settings[radius_unit]" id="ntv-radius-unit" value="<?php echo esc_attr( $radius_unit ); ?>">
											</div>
										</div>
									</div>
									<div class="ntv-slider-row">
										<div class="ntv-slider-label">
											<label for="ntv-pill-border-radius"><?php esc_html_e( 'گردی گوشه‌های کپسول فعال (Active Pill Radius):', 'nativly' ); ?></label>
										</div>
										<div class="ntv-slider-control">
											<input type="range" name="ntv_settings[pill_border_radius]" id="ntv-pill-border-radius" min="0" max="<?php echo esc_attr( (string) $pill_radius_max ); ?>" step="1" value="<?php echo esc_attr( (string) $pill_radius_val ); ?>" class="ntv-slider">
										</div>
										<div class="ntv-slider-badge-wrap">
											<span class="ntv-slider-val-badge" id="ntv-pill-radius-val"><?php echo esc_html( (string) $pill_radius_val . $pill_radius_unit ); ?></span>
											<div class="ntv-unit-toggle" data-slider="ntv-pill-border-radius" data-badge="ntv-pill-radius-val" data-unit-input="ntv-pill-radius-unit" data-px-max="50" data-px-scale="50" data-capsule="1">
												<button type="button" class="ntv-unit-btn <?php echo '%' === $pill_radius_unit ? 'is-active' : ''; ?>" data-unit="%">%</button>
												<button type="button" class="ntv-unit-btn <?php echo 'px' === $pill_radius_unit ? 'is-active' : ''; ?>" data-unit="px">px</button>
												<input type="hidden" name="ntv_settings[pill_radius_unit]" id="ntv-pill-radius-unit" value="<?php echo esc_attr( $pill_radius_unit ); ?>">
											</div>
										</div>
									</div>
									<div class="ntv-slider-row">
										<div class="ntv-slider-label">
											<label for="ntv-mobile-bottom-offset"><?php esc_html_e( 'فاصله از پایین صفحه (Bottom Offset):', 'nativly' ); ?></label>
										</div>
										<div class="ntv-slider-control">
											<input type="range" name="ntv_settings[mobile_bottom_offset]" id="ntv-mobile-bottom-offset" min="0" max="<?php echo esc_attr( (string) $offset_max ); ?>" step="1" value="<?php echo esc_attr( (string) $offset_val ); ?>" class="ntv-slider">
										</div>
										<div class="ntv-slider-badge-wrap">
											<span class="ntv-slider-val-badge" id="ntv-offset-val"><?php echo esc_html( (string) $offset_val . $offset_unit ); ?></span>
											<div class="ntv-unit-toggle" data-slider="ntv-mobile-bottom-offset" data-badge="ntv-offset-val" data-unit-input="ntv-bottom-offset-unit" data-px-max="60" data-px-scale="48">
												<button type="button" class="ntv-unit-btn <?php echo '%' === $offset_unit ? 'is-active' : ''; ?>" data-unit="%">%</button>
												<button type="button" class="ntv-unit-btn <?php echo 'px' === $offset_unit ? 'is-active' : ''; ?>" data-unit="px">px</button>
												<input type="hidden" name="ntv_settings[bottom_offset_unit]" id="ntv-bottom-offset-unit" value="<?php echo esc_attr( $offset_unit ); ?>">
											</div>
										</div>
									</div>
								</div>
							</div>

							<!-- Typography & Custom Font Upload Card -->
							<div class="ntv-card ntv-mt-4">
								<h3 class="ntv-card-title"><?php esc_html_e( 'تایپوگرافی و فونت نوبار', 'nativly' ); ?></h3>
								<p class="ntv-card-subtitle"><?php esc_html_e( 'نحوه نمایش فونت عنوان تب‌ها، منوی حبابی و پاپ‌آپ‌های نصب PWA را انتخاب کنید:', 'nativly' ); ?></p>

								<div class="ntv-radio-group">
									<label>
										<input type="radio" name="ntv_settings[font_mode]" value="site" <?php checked( $font_mode, 'site' ); ?>>
										<strong><?php esc_html_e( 'فونت اصلی سایت (پیش‌فرض)', 'nativly' ); ?></strong>
										<span class="ntv-hint"><?php esc_html_e( 'نوبار و کادرهای PWA به صورت ۱۰۰٪ خودکار فونت فعال قالب و سایت شما را به ارث می‌برند.', 'nativly' ); ?></span>
									</label>
									<label>
										<input type="radio" name="ntv_settings[font_mode]" value="custom" <?php checked( $font_mode, 'custom' ); ?>>
										<strong><?php esc_html_e( 'آپلود فونت دلخواه (WOFF2 / WOFF / TTF)', 'nativly' ); ?></strong>
										<span class="ntv-hint"><?php esc_html_e( 'بارگذاری و اعمال مستقیم فایل فونت اختصاصی (پیشنهاد: فرمت سبک و استاندارد WOFF2).', 'nativly' ); ?></span>
									</label>
								</div>

								<div id="ntv-custom-font-row" class="ntv-custom-font-box" style="<?php echo 'custom' === $font_mode ? '' : 'display:none;'; ?>">
									<div class="ntv-field-group">
										<label for="ntv-custom-font-url"><?php esc_html_e( 'آدرس فایل فونت سفارشی:', 'nativly' ); ?></label>
										<div class="ntv-font-upload-controls">
											<input type="url" name="ntv_settings[custom_font_url]" id="ntv-custom-font-url" value="<?php echo esc_url( $custom_font_url ); ?>" class="regular-text ntv-ltr-input" dir="ltr" placeholder="https://example.com/wp-content/uploads/font.woff2">
											<button type="button" class="button button-secondary" id="ntv-upload-font-btn">
												<span class="dashicons dashicons-upload"></span> <?php esc_html_e( 'انتخاب / بارگذاری فونت', 'nativly' ); ?>
											</button>
											<button type="button" class="button button-link-delete ntv-clear-font-btn" id="ntv-clear-font-btn" style="<?php echo ! empty( $custom_font_url ) ? '' : 'display:none;'; ?>">
												<?php esc_html_e( 'حذف فونت', 'nativly' ); ?>
											</button>
										</div>
									</div>
									<div class="ntv-field-group ntv-mt-2" style="margin-bottom:0;">
										<label for="ntv-custom-font-name"><?php esc_html_e( 'نام نمایشی فونت (اختیاری):', 'nativly' ); ?></label>
										<input type="text" name="ntv_settings[custom_font_name]" id="ntv-custom-font-name" value="<?php echo esc_attr( $custom_font_name ); ?>" class="regular-text" placeholder="NativlyCustomFont">
										<span class="ntv-hint"><?php esc_html_e( 'هنگام انتخاب فایل از کتابخانه رسانه، نام فونت به صورت خودکار تکمیل می‌شود.', 'nativly' ); ?></span>
									</div>
								</div>
							</div>

							<!-- Navbar Width Control Card -->
							<div class="ntv-card ntv-mt-4">
								<h3 class="ntv-card-title"><?php esc_html_e( 'تنظیم عرض نوبار (Navbar Width Mode)', 'nativly' ); ?></h3>
								<p class="ntv-card-subtitle"><?php esc_html_e( 'نحوه نمایش و پهنای نوار شیشه‌ای در صفحه موبایل را انتخاب کنید:', 'nativly' ); ?></p>

								<div class="ntv-radio-group">
									<label>
										<input type="radio" name="ntv_settings[navbar_width_mode]" value="auto" <?php checked( ( $settings['navbar_width_mode'] ?? 'auto' ), 'auto' ); ?>>
										<strong><?php esc_html_e( 'عرض خودکار کپسولی (Auto Capsule - پیش‌فرض)', 'nativly' ); ?></strong>
										<span class="ntv-hint"><?php esc_html_e( 'عرض نوبار به صورت شناور و متناسب با تعداد و اندازه آیتم‌ها تنظیم می‌شود.', 'nativly' ); ?></span>
									</label>
									<label>
										<input type="radio" name="ntv_settings[navbar_width_mode]" value="full" <?php checked( ( $settings['navbar_width_mode'] ?? 'auto' ), 'full' ); ?>>
										<strong><?php esc_html_e( 'تمام‌عرض (Full Width)', 'nativly' ); ?></strong>
										<span class="ntv-hint"><?php esc_html_e( 'نوبار تقریباً تمام عرض صفحه را پر می‌کند (با حاشیه ۱۶ پیکسلی از طرفین: calc(100% - 32px)).', 'nativly' ); ?></span>
									</label>
									<label>
										<input type="radio" name="ntv_settings[navbar_width_mode]" value="custom" <?php checked( ( $settings['navbar_width_mode'] ?? 'auto' ), 'custom' ); ?>>
										<strong><?php esc_html_e( 'عرض سفارشی (Custom Width)', 'nativly' ); ?></strong>
										<span class="ntv-hint"><?php esc_html_e( 'می‌توانید یک مقدار درصدی مانند 90% یا مقدار پیکسلی ثابت مانند 420px تعیین کنید.', 'nativly' ); ?></span>
									</label>
								</div>

								<div id="ntv-custom-width-wrap" class="ntv-field-group" style="<?php echo ( 'custom' === ( $settings['navbar_width_mode'] ?? 'auto' ) ) ? '' : 'display:none;'; ?>">
									<label for="ntv-navbar-custom-width"><?php esc_html_e( 'مقدار عرض سفارشی (درصد یا پیکسل):', 'nativly' ); ?></label>
									<input type="text" name="ntv_settings[navbar_custom_width]" id="ntv-navbar-custom-width" value="<?php echo esc_attr( $settings['navbar_custom_width'] ?? '90%' ); ?>" class="regular-text" placeholder="مثال: 90% یا 420px">
									<span class="ntv-hint"><?php esc_html_e( 'پیشنهاد: از مقادیر بین 85% تا 95% یا 360px تا 480px استفاده کنید.', 'nativly' ); ?></span>
								</div>
							</div>

							<!-- Desktop Position Card -->
							<div class="ntv-card ntv-mt-4">
								<h3 class="ntv-card-title"><?php esc_html_e( 'نمایش در رایانه و دسکتاپ (Desktop Visibility)', 'nativly' ); ?></h3>
								<p class="ntv-card-subtitle"><?php esc_html_e( 'حفاظت کامل از قالب: به صورت پیش‌فرض نوبار در دسکتاپ مخفی است تا هیچ تداخلی با منوهای اصلی قالب شما نداشته باشد.', 'nativly' ); ?></p>
								<div class="ntv-radio-group">
									<label>
										<input type="radio" name="ntv_settings[desktop_position]" value="hidden" <?php checked( $settings['desktop_position'], 'hidden' ); ?>>
										<strong><?php esc_html_e( 'مخفی در دسکتاپ (فقط موبایل و تبلت - پیش‌فرض امن)', 'nativly' ); ?></strong>
										<span class="ntv-hint"><?php esc_html_e( 'نوبار در صفحات عریض‌تر از 768px مخفی است و قالب اصلی کاملاً دست‌نخورده باقی می‌ماند.', 'nativly' ); ?></span>
									</label>
									<label>
										<input type="radio" name="ntv_settings[desktop_position]" value="bottom" <?php checked( $settings['desktop_position'], 'bottom' ); ?>>
										<strong><?php esc_html_e( 'شناور پایین در دسکتاپ (Floating Bottom)', 'nativly' ); ?></strong>
										<span class="ntv-hint"><?php esc_html_e( 'نمایش کپسول مدرن شیشه‌ای در مرکز پایین صفحه نمایش بزرگ.', 'nativly' ); ?></span>
									</label>
								</div>
							</div>
						</div>

						<!-- Tab 3: Theme & Native App Feel -->
						<div id="ntv-tab-theme" class="ntv-tab-content <?php echo 'theme' === $active_tab ? 'is-active' : ''; ?>">
							<div class="ntv-card">
								<h3 class="ntv-card-title"><?php esc_html_e( 'مخفی‌سازی هوشمند هدر قالب (حس اپلیکیشن واقعی)', 'nativly' ); ?></h3>
								<p class="ntv-card-subtitle"><?php esc_html_e( 'برای تبدیل کامل وبسایت به اپلیکیشن، هدر سنگین قالب را در موبایل مخفی کنید تا کاربر فقط محتوای بومی را ببیند:', 'nativly' ); ?></p>

								<label class="ntv-switch-label">
									<input type="checkbox" name="ntv_settings[hide_theme_header]" value="1" <?php checked( ! empty( $settings['hide_theme_header'] ) || ! empty( $settings['hide_mobile_header'] ) ); ?>>
									<span><?php esc_html_e( 'حذف هدر موبایل قالب (پشتیبانی کامل از Elementor، Elementor Pro و قالب‌های محبوب)', 'nativly' ); ?></span>
								</label>

								<div class="ntv-mt-3">
									<div class="ntv-field-group">
										<label><?php esc_html_e( 'پریست شناسایی خودکار قالب و صفحه‌ساز:', 'nativly' ); ?></label>
										<select name="ntv_settings[header_hiding_preset]" class="regular-text">
											<option value="auto" <?php selected( $settings['header_hiding_preset'], 'auto' ); ?>><?php esc_html_e( 'شناسایی خودکار همه قالب‌ها و المنتور (Elementor / Pro / EHF / Kadence / Astra / WoodMart)', 'nativly' ); ?></option>
											<option value="elementor_pro" <?php selected( $settings['header_hiding_preset'], 'elementor_pro' ); ?>>Elementor &amp; Elementor Pro Header Theme Builder</option>
											<option value="hello_elementor" <?php selected( $settings['header_hiding_preset'], 'hello_elementor' ); ?>>Hello Elementor</option>
											<option value="kadence" <?php selected( $settings['header_hiding_preset'], 'kadence' ); ?>>Kadence Theme</option>
											<option value="astra_gp" <?php selected( $settings['header_hiding_preset'], 'astra_gp' ); ?>>Astra / GeneratePress / WoodMart</option>
											<option value="custom" <?php selected( $settings['header_hiding_preset'], 'custom' ); ?>><?php esc_html_e( 'سلکتور سفارشی CSS', 'nativly' ); ?></option>
										</select>
									</div>

									<div class="ntv-field-group ntv-mt-2">
										<label><?php esc_html_e( 'کلاس یا سلکتور اختصاصی هدر (در صورت نیاز به افزودن سلکتور اضافی):', 'nativly' ); ?></label>
										<input type="text" name="ntv_settings[custom_header_selector]" value="<?php echo esc_attr( $settings['custom_header_selector'] ); ?>" class="large-text" placeholder=".my-custom-header, header#masthead">
									</div>
								</div>
							</div>

							<!-- Mobile App Top Bar Module (v3.1.0) -->
							<?php
							$tb_enabled        = ! empty( $settings['top_bar_enable'] );
							$tb_style          = $settings['top_bar_style'] ?? 'full_width';
							$tb_morph_target   = $settings['top_bar_morph_target'] ?? 'floating_pill';
							$tb_threshold      = isset( $settings['top_bar_scroll_threshold'] ) ? (int) $settings['top_bar_scroll_threshold'] : 60;
							$tb_behavior       = $settings['top_bar_scroll_behavior'] ?? 'sticky';
							$tb_logo_url       = $settings['top_bar_logo_url'] ?? '';
							$tb_scrolled_logo  = $settings['top_bar_scrolled_logo_url'] ?? '';
							$tb_logo_height    = isset( $settings['top_bar_logo_height'] ) ? (int) $settings['top_bar_logo_height'] : 32;
							$tb_r_tr           = isset( $settings['top_bar_radius_tr'] ) ? (int) $settings['top_bar_radius_tr'] : 0;
							$tb_r_tl           = isset( $settings['top_bar_radius_tl'] ) ? (int) $settings['top_bar_radius_tl'] : 0;
							$tb_r_bl           = isset( $settings['top_bar_radius_bl'] ) ? (int) $settings['top_bar_radius_bl'] : 20;
							$tb_r_br           = isset( $settings['top_bar_radius_br'] ) ? (int) $settings['top_bar_radius_br'] : 20;
							$tb_r_linked       = ! empty( $settings['top_bar_radius_linked'] );
							$tb_blur           = isset( $settings['top_bar_blur'] ) ? (int) $settings['top_bar_blur'] : 16;
							$tb_left_slot      = $settings['top_bar_left_slot'] ?? 'none';
							$tb_right_slot     = $settings['top_bar_right_slot'] ?? 'none';
							$tb_auto_logo_id   = function_exists( 'get_theme_mod' ) ? (int) get_theme_mod( 'custom_logo' ) : 0;
							$tb_auto_logo_url  = $tb_auto_logo_id > 0 ? (string) wp_get_attachment_image_url( $tb_auto_logo_id, 'full' ) : '';
							$tb_site_palette   = self::get_site_palette();
							$tb_parsed_bg      = self::parse_color_and_opacity( $settings['top_bar_bg_color'] ?? 'rgba(255, 255, 255, 0.88)', '#FFFFFF', 88 );
							$tb_parsed_sc_bg   = self::parse_color_and_opacity( $settings['top_bar_scrolled_bg_color'] ?? 'rgba(255, 255, 255, 0.96)', '#FFFFFF', 96 );
							$tb_parsed_icon    = self::parse_color_and_opacity( $settings['top_bar_icon_color'] ?? '#111827', '#111827', 100 );
							$tb_parsed_sc_icon = self::parse_color_and_opacity( $settings['top_bar_scrolled_icon_color'] ?? '#111827', '#111827', 100 );
							$tb_is_logo_only   = ( 'logo_only' === $tb_style );
							$tb_is_morph       = ( 'scroll_morph' === $tb_style );
							?>
							<div class="ntv-card ntv-mt-4">
								<div class="ntv-card-header-flex">
									<div>
										<h3 class="ntv-card-title"><?php echo esc_html( self::ui_t( 'نوار بالای اپلیکیشن و لوگو (App Top Bar)', 'Mobile App Top Bar & Logo' ) ); ?></h3>
										<p class="ntv-card-subtitle"><?php echo esc_html( self::ui_t( 'نمایش یک هدر سبک و بومی موبایل (فقط زیر 768px) با لوگوی مرکزی، حالت تغییر شکل هوشمند با اسکرول و دکمه‌های کمکی.', 'Display a sleek mobile-only top bar (max-width: 768px) with centered logo, scroll-morphing glass, and action slots.' ) ); ?></p>
									</div>
									<label class="ntv-switch-label">
										<input type="checkbox" name="ntv_settings[top_bar_enable]" id="ntv-top-bar-enable" value="1" <?php checked( $tb_enabled ); ?>>
										<span><?php echo esc_html( self::ui_t( 'فعال‌سازی نوار بالای اپلیکیشن', 'Enable App Top Bar' ) ); ?></span>
									</label>
								</div>

								<div id="ntv-top-bar-settings-wrap" style="<?php echo $tb_enabled ? '' : 'display:none;'; ?>">
									<!-- Top Bar Style & Scroll Behavior -->
									<div class="ntv-grid-2 ntv-mt-2">
										<div class="ntv-field-group">
											<label for="ntv-top-bar-style"><?php echo esc_html( self::ui_t( 'سبک نمایش نوار بالا:', 'Top Bar Style:' ) ); ?></label>
											<select name="ntv_settings[top_bar_style]" id="ntv-top-bar-style" class="regular-text">
												<option value="full_width" <?php selected( $tb_style, 'full_width' ); ?>><?php echo esc_html( self::ui_t( 'نوار تمام‌عرض (Native Full-Width Top Bar)', 'Native Full-Width Top Bar' ) ); ?></option>
												<option value="floating_pill" <?php selected( $tb_style, 'floating_pill' ); ?>><?php echo esc_html( self::ui_t( 'کپسول شناور لوگو (Floating Glass Pill)', 'Floating Glass Pill' ) ); ?></option>
												<option value="logo_only" <?php selected( $tb_style, 'logo_only' ); ?>><?php echo esc_html( self::ui_t( 'فقط لوگو بدون پس‌زمینه (Clean Headerless Logo)', 'Clean Headerless Logo Only' ) ); ?></option>
												<option value="scroll_morph" <?php selected( $tb_style, 'scroll_morph' ); ?>><?php echo esc_html( self::ui_t( 'دوحالته هوشمند با اسکرول (Transparent → Morph)', 'Scroll Morph (Transparent → Floating/Bar)' ) ); ?></option>
											</select>
										</div>

										<div class="ntv-field-group" id="ntv-top-bar-behavior-wrap" style="<?php echo $tb_is_morph ? 'display:none;' : ''; ?>">
											<label for="ntv-top-bar-scroll-behavior"><?php echo esc_html( self::ui_t( 'رفتار هنگام اسکرول:', 'Scroll Behavior:' ) ); ?></label>
											<select name="ntv_settings[top_bar_scroll_behavior]" id="ntv-top-bar-scroll-behavior" class="regular-text">
												<option value="static" <?php selected( $tb_behavior, 'static' ); ?>><?php echo esc_html( self::ui_t( 'ثابت در بالای صفحه (Static)', 'Static (Scrolls with page)' ) ); ?></option>
												<option value="smart_hide" <?php selected( $tb_behavior, 'smart_hide' ); ?>><?php echo esc_html( self::ui_t( 'هوشمند با اسکرول (مخفی در پایین، ظاهر در بالا)', 'Smart Hide (Hide down, Show up)' ) ); ?></option>
												<option value="sticky" <?php selected( $tb_behavior, 'sticky' ); ?>><?php echo esc_html( self::ui_t( 'همیشه چسبان (Always Sticky)', 'Always Sticky' ) ); ?></option>
											</select>
										</div>
									</div>

									<!-- Scroll Morph Options -->
									<div id="ntv-top-bar-morph-options" class="ntv-grid-2 ntv-mt-2" style="<?php echo $tb_is_morph ? '' : 'display:none;'; ?>">
										<div class="ntv-field-group">
											<label for="ntv-top-bar-morph-target"><?php echo esc_html( self::ui_t( 'حالت مقصد پس از اسکرول:', 'Morphed State Target:' ) ); ?></label>
											<select name="ntv_settings[top_bar_morph_target]" id="ntv-top-bar-morph-target" class="regular-text">
												<option value="floating_pill" <?php selected( $tb_morph_target, 'floating_pill' ); ?>><?php echo esc_html( self::ui_t( 'کپسول شناور (Floating Pill)', 'Floating Pill' ) ); ?></option>
												<option value="full_width" <?php selected( $tb_morph_target, 'full_width' ); ?>><?php echo esc_html( self::ui_t( 'نوار تمام‌عرض (Full-Width Bar)', 'Full-Width Bar' ) ); ?></option>
											</select>
										</div>
										<div class="ntv-field-group">
											<label for="ntv-top-bar-scroll-threshold"><?php echo esc_html( self::ui_t( 'آستانه اسکرول برای تغییر شکل (px):', 'Scroll Morph Threshold (px):' ) ); ?></label>
											<input type="number" name="ntv_settings[top_bar_scroll_threshold]" id="ntv-top-bar-scroll-threshold" value="<?php echo esc_attr( (string) $tb_threshold ); ?>" min="10" max="300" class="small-text">
										</div>
									</div>

									<!-- Logo Upload & Height -->
									<div class="ntv-manual-lang-box ntv-mt-3">
										<div class="ntv-field-group">
											<label for="ntv-top-bar-logo-url"><?php echo esc_html( self::ui_t( 'لوگوی اصلی موبایل (اختیاری — جایگزین لوگوی خودکار سایت):', 'Primary Mobile Logo (optional — overrides auto-detected site logo):' ) ); ?></label>
											<div class="ntv-font-upload-controls">
												<input type="url" name="ntv_settings[top_bar_logo_url]" id="ntv-top-bar-logo-url" value="<?php echo esc_url( $tb_logo_url ); ?>" class="regular-text ntv-ltr-input" dir="ltr" placeholder="<?php echo esc_attr( $tb_auto_logo_url ?: 'https://example.com/logo.png' ); ?>">
												<button type="button" class="button button-secondary ntv-topbar-upload-logo-btn" data-target="#ntv-top-bar-logo-url">
													<span class="dashicons dashicons-upload"></span> <?php echo esc_html( self::ui_t( 'انتخاب لوگو', 'Select Logo' ) ); ?>
												</button>
											</div>
											<?php if ( '' !== $tb_auto_logo_url && '' === $tb_logo_url ) : ?>
												<span class="ntv-hint"><?php echo esc_html( self::ui_t( 'لوگوی سایت شما به صورت خودکار شناسایی شده است و در صورت خالی بودن این فیلد نمایش داده می‌شود.', 'Your WordPress site logo was auto-detected and will be used automatically when left blank.' ) ); ?></span>
											<?php endif; ?>
										</div>

										<div class="ntv-field-group ntv-mt-2" id="ntv-top-bar-scrolled-logo-wrap" style="<?php echo $tb_is_morph ? '' : 'display:none;'; ?>">
											<label for="ntv-top-bar-scrolled-logo-url"><?php echo esc_html( self::ui_t( 'لوگوی دوم پس از اسکرول (برای حالت Scroll Morph — اختیاری):', 'Secondary Scrolled Logo (Scroll Morph — optional):' ) ); ?></label>
											<div class="ntv-font-upload-controls">
												<input type="url" name="ntv_settings[top_bar_scrolled_logo_url]" id="ntv-top-bar-scrolled-logo-url" value="<?php echo esc_url( $tb_scrolled_logo ); ?>" class="regular-text ntv-ltr-input" dir="ltr" placeholder="https://example.com/logo-dark.png">
												<button type="button" class="button button-secondary ntv-topbar-upload-logo-btn" data-target="#ntv-top-bar-scrolled-logo-url">
													<span class="dashicons dashicons-upload"></span> <?php echo esc_html( self::ui_t( 'انتخاب لوگوی دوم', 'Select Scrolled Logo' ) ); ?>
												</button>
											</div>
										</div>

										<div class="ntv-field-group ntv-mt-2" style="margin-bottom:0;">
											<label for="ntv-top-bar-logo-height">
												<?php echo esc_html( self::ui_t( 'ارتفاع لوگو:', 'Logo Height:' ) ); ?>
												<strong id="ntv-top-bar-logo-height-val"><?php echo esc_html( (string) $tb_logo_height ); ?>px</strong>
											</label>
											<input type="range" name="ntv_settings[top_bar_logo_height]" id="ntv-top-bar-logo-height" class="ntv-slider" min="20" max="48" step="1" value="<?php echo esc_attr( (string) $tb_logo_height ); ?>">
										</div>
									</div>

									<!-- Individual 4-Corner Border Radius Control (Elementor-Style) -->
									<div id="ntv-top-bar-radius-wrap" class="ntv-mt-3" style="<?php echo $tb_is_logo_only ? 'display:none;' : ''; ?>">
										<div class="ntv-topbar-radius-header">
											<label><strong><?php echo esc_html( self::ui_t( 'انحنای گوشه‌ها به صورت مجزا (Border Radius — px):', 'Individual 4-Corner Border Radius (px):' ) ); ?></strong></label>
											<button type="button" id="ntv-topbar-radius-link-btn" class="button button-secondary ntv-radius-link-btn <?php echo $tb_r_linked ? 'is-linked' : ''; ?>" title="<?php echo esc_attr( self::ui_t( 'اتصال / جداسازی ۴ گوشه', 'Link / Unlink all 4 corners' ) ); ?>">
												<span class="dashicons dashicons-admin-links"></span>
												<span><?php echo esc_html( $tb_r_linked ? self::ui_t( 'متصل', 'Linked' ) : self::ui_t( 'جداگانه', 'Unlinked' ) ); ?></span>
											</button>
											<input type="hidden" name="ntv_settings[top_bar_radius_linked]" id="ntv-top-bar-radius-linked" value="<?php echo $tb_r_linked ? '1' : '0'; ?>">
										</div>
										<div class="ntv-4corner-grid">
											<div class="ntv-corner-field">
												<label for="ntv-tb-r-tl"><?php echo esc_html( self::ui_t( 'بالا-چپ (TL)', 'Top-Left' ) ); ?></label>
												<input type="number" name="ntv_settings[top_bar_radius_tl]" id="ntv-tb-r-tl" class="ntv-topbar-corner-input" min="0" max="60" value="<?php echo esc_attr( (string) $tb_r_tl ); ?>">
											</div>
											<div class="ntv-corner-field">
												<label for="ntv-tb-r-tr"><?php echo esc_html( self::ui_t( 'بالا-راست (TR)', 'Top-Right' ) ); ?></label>
												<input type="number" name="ntv_settings[top_bar_radius_tr]" id="ntv-tb-r-tr" class="ntv-topbar-corner-input" min="0" max="60" value="<?php echo esc_attr( (string) $tb_r_tr ); ?>">
											</div>
											<div class="ntv-corner-field">
												<label for="ntv-tb-r-br"><?php echo esc_html( self::ui_t( 'پایین-راست (BR)', 'Bottom-Right' ) ); ?></label>
												<input type="number" name="ntv_settings[top_bar_radius_br]" id="ntv-tb-r-br" class="ntv-topbar-corner-input" min="0" max="60" value="<?php echo esc_attr( (string) $tb_r_br ); ?>">
											</div>
											<div class="ntv-corner-field">
												<label for="ntv-tb-r-bl"><?php echo esc_html( self::ui_t( 'پایین-چپ (BL)', 'Bottom-Left' ) ); ?></label>
												<input type="number" name="ntv_settings[top_bar_radius_bl]" id="ntv-tb-r-bl" class="ntv-topbar-corner-input" min="0" max="60" value="<?php echo esc_attr( (string) $tb_r_bl ); ?>">
											</div>
										</div>
									</div>

									<!-- Colors & Glass Blur Controls -->
									<div class="ntv-color-rows-wrap ntv-mt-3">
										<div id="ntv-top-bar-bg-row" class="ntv-color-row-inline ntv-color-with-opacity" data-target="ntv-top-bar-bg-color" style="<?php echo $tb_is_logo_only ? 'display:none;' : ''; ?>">
											<div class="ntv-color-row-label">
												<label><?php echo esc_html( self::ui_t( 'رنگ پس‌زمینه نوار بالا:', 'Top Bar Background:' ) ); ?></label>
											</div>
											<div class="ntv-color-row-controls">
												<input type="text" class="ntv-color-picker ntv-rgba-base-color" value="<?php echo esc_attr( $tb_parsed_bg['hex'] ); ?>" data-default-color="#FFFFFF">
												<div class="ntv-opacity-control ntv-opacity-slider-inline">
													<span class="ntv-opacity-slider-title"><?php echo esc_html( self::ui_t( 'شفافیت:', 'Opacity:' ) ); ?></span>
													<input type="range" class="ntv-opacity-slider" min="0" max="100" step="1" value="<?php echo esc_attr( (string) $tb_parsed_bg['opacity'] ); ?>">
													<span class="ntv-opacity-val"><?php echo esc_html( (string) $tb_parsed_bg['opacity'] ); ?>%</span>
												</div>
												<input type="hidden" name="ntv_settings[top_bar_bg_color]" id="ntv-top-bar-bg-color" value="<?php echo esc_attr( $settings['top_bar_bg_color'] ?? 'rgba(255, 255, 255, 0.88)' ); ?>">
											</div>
											<div class="ntv-color-row-swatches ntv-inline-swatches">
												<?php self::render_palette_swatches( $tb_site_palette ); ?>
											</div>
										</div>

										<div id="ntv-top-bar-scrolled-bg-row" class="ntv-color-row-inline ntv-color-with-opacity" data-target="ntv-top-bar-scrolled-bg-color" style="<?php echo $tb_is_morph ? '' : 'display:none;'; ?>">
											<div class="ntv-color-row-label">
												<label><?php echo esc_html( self::ui_t( 'رنگ پس‌زمینه پس از اسکرول:', 'Scrolled Background:' ) ); ?></label>
											</div>
											<div class="ntv-color-row-controls">
												<input type="text" class="ntv-color-picker ntv-rgba-base-color" value="<?php echo esc_attr( $tb_parsed_sc_bg['hex'] ); ?>" data-default-color="#FFFFFF">
												<div class="ntv-opacity-control ntv-opacity-slider-inline">
													<span class="ntv-opacity-slider-title"><?php echo esc_html( self::ui_t( 'شفافیت:', 'Opacity:' ) ); ?></span>
													<input type="range" class="ntv-opacity-slider" min="0" max="100" step="1" value="<?php echo esc_attr( (string) $tb_parsed_sc_bg['opacity'] ); ?>">
													<span class="ntv-opacity-val"><?php echo esc_html( (string) $tb_parsed_sc_bg['opacity'] ); ?>%</span>
												</div>
												<input type="hidden" name="ntv_settings[top_bar_scrolled_bg_color]" id="ntv-top-bar-scrolled-bg-color" value="<?php echo esc_attr( $settings['top_bar_scrolled_bg_color'] ?? 'rgba(255, 255, 255, 0.96)' ); ?>">
											</div>
											<div class="ntv-color-row-swatches ntv-inline-swatches">
												<?php self::render_palette_swatches( $tb_site_palette ); ?>
											</div>
										</div>

										<div class="ntv-color-row-inline ntv-color-with-opacity" data-target="ntv-top-bar-icon-color">
											<div class="ntv-color-row-label">
												<label><?php echo esc_html( self::ui_t( 'رنگ آیکون‌ها و متن نوار بالا:', 'Top Bar Icon / Text Color:' ) ); ?></label>
											</div>
											<div class="ntv-color-row-controls">
												<input type="text" class="ntv-color-picker ntv-rgba-base-color" value="<?php echo esc_attr( $tb_parsed_icon['hex'] ); ?>" data-default-color="#111827">
												<div class="ntv-opacity-control ntv-opacity-slider-inline">
													<span class="ntv-opacity-slider-title"><?php echo esc_html( self::ui_t( 'شفافیت:', 'Opacity:' ) ); ?></span>
													<input type="range" class="ntv-opacity-slider" min="0" max="100" step="1" value="<?php echo esc_attr( (string) $tb_parsed_icon['opacity'] ); ?>">
													<span class="ntv-opacity-val"><?php echo esc_html( (string) $tb_parsed_icon['opacity'] ); ?>%</span>
												</div>
												<input type="hidden" name="ntv_settings[top_bar_icon_color]" id="ntv-top-bar-icon-color" value="<?php echo esc_attr( $settings['top_bar_icon_color'] ?? '#111827' ); ?>">
											</div>
											<div class="ntv-color-row-swatches ntv-inline-swatches">
												<?php self::render_palette_swatches( $tb_site_palette ); ?>
											</div>
										</div>

										<div id="ntv-top-bar-scrolled-icon-row" class="ntv-color-row-inline ntv-color-with-opacity" data-target="ntv-top-bar-scrolled-icon-color" style="<?php echo $tb_is_morph ? '' : 'display:none;'; ?>">
											<div class="ntv-color-row-label">
												<label><?php echo esc_html( self::ui_t( 'رنگ آیکون‌ها پس از اسکرول:', 'Scrolled Icon Color:' ) ); ?></label>
											</div>
											<div class="ntv-color-row-controls">
												<input type="text" class="ntv-color-picker ntv-rgba-base-color" value="<?php echo esc_attr( $tb_parsed_sc_icon['hex'] ); ?>" data-default-color="#111827">
												<div class="ntv-opacity-control ntv-opacity-slider-inline">
													<span class="ntv-opacity-slider-title"><?php echo esc_html( self::ui_t( 'شفافیت:', 'Opacity:' ) ); ?></span>
													<input type="range" class="ntv-opacity-slider" min="0" max="100" step="1" value="<?php echo esc_attr( (string) $tb_parsed_sc_icon['opacity'] ); ?>">
													<span class="ntv-opacity-val"><?php echo esc_html( (string) $tb_parsed_sc_icon['opacity'] ); ?>%</span>
												</div>
												<input type="hidden" name="ntv_settings[top_bar_scrolled_icon_color]" id="ntv-top-bar-scrolled-icon-color" value="<?php echo esc_attr( $settings['top_bar_scrolled_icon_color'] ?? '#111827' ); ?>">
											</div>
											<div class="ntv-color-row-swatches ntv-inline-swatches">
												<?php self::render_palette_swatches( $tb_site_palette ); ?>
											</div>
										</div>

										<div id="ntv-top-bar-blur-row" class="ntv-color-row-inline" style="<?php echo $tb_is_logo_only ? 'display:none;' : ''; ?>">
											<div class="ntv-color-row-label">
												<label for="ntv-top-bar-blur"><?php echo esc_html( self::ui_t( 'شدت بلور شیشه‌ای نوار بالا:', 'Top Bar Glass Blur:' ) ); ?></label>
											</div>
											<div class="ntv-color-row-controls">
												<div class="ntv-opacity-control ntv-opacity-slider-inline" style="flex:1;">
													<input type="range" name="ntv_settings[top_bar_blur]" id="ntv-top-bar-blur" class="ntv-opacity-slider" min="0" max="30" step="1" value="<?php echo esc_attr( (string) $tb_blur ); ?>" style="width:100%;">
													<span class="ntv-opacity-val" id="ntv-top-bar-blur-val"><?php echo esc_html( (string) $tb_blur ); ?>px</span>
												</div>
											</div>
										</div>
									</div>

									<!-- Optional Left & Right Minimal Action Slots -->
									<div class="ntv-grid-2 ntv-mt-3">
										<div class="ntv-field-group">
											<label for="ntv-top-bar-left-slot"><?php echo esc_html( self::ui_t( 'اسلات سمت راست / ابتدا (Start Slot):', 'Left / Start Action Slot:' ) ); ?></label>
											<select name="ntv_settings[top_bar_left_slot]" id="ntv-top-bar-left-slot" class="regular-text">
												<option value="none" <?php selected( $tb_left_slot, 'none' ); ?>><?php echo esc_html( self::ui_t( 'خالی (Empty)', 'Empty' ) ); ?></option>
												<option value="back_btn" <?php selected( $tb_left_slot, 'back_btn' ); ?>><?php echo esc_html( self::ui_t( 'دکمه بازگشت (مخفی در صفحه اصلی)', 'Back Button (Auto-hidden on Home)' ) ); ?></option>
												<option value="lang_switcher" <?php selected( $tb_left_slot, 'lang_switcher' ); ?>><?php echo esc_html( self::ui_t( 'سوییچر تغییر زبان (Language Switcher)', 'Language Switcher' ) ); ?></option>
												<option value="search_link" <?php selected( $tb_left_slot, 'search_link' ); ?>><?php echo esc_html( self::ui_t( 'آیکون جستجو (Search)', 'Search Icon' ) ); ?></option>
											</select>
										</div>

										<div class="ntv-field-group">
											<label for="ntv-top-bar-right-slot"><?php echo esc_html( self::ui_t( 'اسلات سمت چپ / انتها (End Slot):', 'Right / End Action Slot:' ) ); ?></label>
											<select name="ntv_settings[top_bar_right_slot]" id="ntv-top-bar-right-slot" class="regular-text">
												<option value="none" <?php selected( $tb_right_slot, 'none' ); ?>><?php echo esc_html( self::ui_t( 'خالی (Empty)', 'Empty' ) ); ?></option>
												<option value="back_btn" <?php selected( $tb_right_slot, 'back_btn' ); ?>><?php echo esc_html( self::ui_t( 'دکمه بازگشت (مخفی در صفحه اصلی)', 'Back Button (Auto-hidden on Home)' ) ); ?></option>
												<option value="lang_switcher" <?php selected( $tb_right_slot, 'lang_switcher' ); ?>><?php echo esc_html( self::ui_t( 'سوییچر تغییر زبان (Language Switcher)', 'Language Switcher' ) ); ?></option>
												<option value="search_link" <?php selected( $tb_right_slot, 'search_link' ); ?>><?php echo esc_html( self::ui_t( 'آیکون جستجو (Search)', 'Search Icon' ) ); ?></option>
											</select>
										</div>
									</div>
								</div>
							</div>

							<!-- Native Experience Enhancements -->
							<div class="ntv-card ntv-mt-4">
								<h3 class="ntv-card-title"><?php esc_html_e( 'بهبودهای تجربه بومی (Native UX)', 'nativly' ); ?></h3>
								<div class="ntv-toggles-list">
									<label class="ntv-switch-label">
										<input type="checkbox" name="ntv_settings[enable_safe_area]" value="1" <?php checked( $settings['enable_safe_area'], 1 ); ?>>
										<span><?php esc_html_e( 'پشتیبانی از Safe Area نوار ناوبری پایین گوشی‌های مدرن (env(safe-area-inset-bottom))', 'nativly' ); ?></span>
									</label>

									<label class="ntv-switch-label">
										<input type="checkbox" name="ntv_settings[enable_overscroll_none]" value="1" <?php checked( $settings['enable_overscroll_none'], 1 ); ?>>
										<span><?php esc_html_e( 'جلوگیری از پرش ارتجاعی هدر در کشیدن صفحه به پایین (overscroll-behavior-y: none)', 'nativly' ); ?></span>
									</label>

									<label class="ntv-switch-label">
										<input type="checkbox" name="ntv_settings[disable_ui_select]" value="1" <?php checked( $settings['disable_ui_select'], 1 ); ?>>
										<span><?php esc_html_e( 'غیرفعال‌سازی هایلایت آبی لمس در المان‌های UI (user-select: none)', 'nativly' ); ?></span>
									</label>

									<label class="ntv-switch-label">
										<input type="checkbox" name="ntv_settings[enable_view_transitions]" value="1" <?php checked( $settings['enable_view_transitions'], 1 ); ?>>
										<span><?php esc_html_e( 'انیمیشن روان جابجایی بین صفحات (View Transitions API در مرورگرهای سازگار)', 'nativly' ); ?></span>
									</label>
								</div>
							</div>

							<!-- Page Targeting & Access Control -->
							<div class="ntv-card ntv-mt-4">
								<h3 class="ntv-card-title"><?php esc_html_e( 'قوانین هدف‌گذاری و استثنائات صفحات', 'nativly' ); ?></h3>

								<div class="ntv-field-group">
									<label><?php esc_html_e( 'نحوه نمایش در صفحات:', 'nativly' ); ?></label>
									<select name="ntv_settings[page_targeting_mode]" class="regular-text">
										<option value="global" <?php selected( $settings['page_targeting_mode'], 'global' ); ?>><?php esc_html_e( 'نمایش در کل سایت (سراسری)', 'nativly' ); ?></option>
										<option value="specific" <?php selected( $settings['page_targeting_mode'], 'specific' ); ?>><?php esc_html_e( 'فقط در برگه/پست‌های مشخص', 'nativly' ); ?></option>
									</select>
								</div>

								<div class="ntv-toggles-list ntv-mt-3">
									<label class="ntv-switch-label">
										<input type="checkbox" name="ntv_settings[exclude_on_cart]" value="1" <?php checked( ! empty( $settings['exclude_on_cart'] ) ); ?>>
										<span><?php esc_html_e( 'مخفی‌سازی نوبار در برگه سبد خرید ووکامرس (تمرکز بر خرید)', 'nativly' ); ?></span>
									</label>

									<label class="ntv-switch-label">
										<input type="checkbox" name="ntv_settings[exclude_on_checkout]" value="1" <?php checked( ! empty( $settings['exclude_on_checkout'] ) ); ?>>
										<span><?php esc_html_e( 'مخفی‌سازی نوبار در برگه تسویه‌حساب ووکامرس (بهبود نرخ تبدیل)', 'nativly' ); ?></span>
									</label>

									<label class="ntv-switch-label">
										<input type="checkbox" name="ntv_settings[hide_cart_for_guests]" value="1" <?php checked( ! empty( $settings['hide_cart_for_guests'] ) ); ?>>
										<span><?php esc_html_e( 'مخفی‌سازی تب سبد خرید برای کاربران واردنشده (مهمان)', 'nativly' ); ?></span>
									</label>
								</div>

								<!-- Excluded URLs Textarea -->
								<div class="ntv-field-group ntv-mt-4">
									<label for="ntv-excluded-urls"><strong><?php esc_html_e( 'استثنا کردن لینک‌ها و لندینگ‌پیج‌ها (Excluded URLs / Paths):', 'nativly' ); ?></strong></label>
									<textarea name="ntv_settings[excluded_urls]" id="ntv-excluded-urls" rows="4" class="large-text code" placeholder="/landing-page&#10;/campaign-*&#10;https://example.com/promo/"><?php echo esc_textarea( $settings['excluded_urls'] ?? '' ); ?></textarea>
									<span class="ntv-hint"><?php esc_html_e( 'هر آدرس، مسیر یا الگوی وایلدکارد (*) را در یک سطر وارد کنید. نوبار در تمام صفحاتی که با این الگوها مطابقت دارند نمایش داده نخواهد شد.', 'nativly' ); ?></span>
								</div>

								<div class="ntv-field-group ntv-mt-3">
									<label><?php esc_html_e( 'محدودیت دسترسی نقش‌های کاربری:', 'nativly' ); ?></label>
									<select name="ntv_settings[user_visibility]" class="regular-text">
										<option value="all" <?php selected( $settings['user_visibility'], 'all' ); ?>><?php esc_html_e( 'همه کاربران (وارد شده و مهمان)', 'nativly' ); ?></option>
										<option value="logged_in" <?php selected( $settings['user_visibility'], 'logged_in' ); ?>><?php esc_html_e( 'فقط کاربران وارد شده به سایت', 'nativly' ); ?></option>
										<option value="guests" <?php selected( $settings['user_visibility'], 'guests' ); ?>><?php esc_html_e( 'فقط کاربران مهمان (وارد نشده)', 'nativly' ); ?></option>
									</select>
								</div>
							</div>
						</div>

						<!-- Tab 4: PWA & Install Prompt -->
						<div id="ntv-tab-pwa" class="ntv-tab-content <?php echo 'pwa' === $active_tab ? 'is-active' : ''; ?>">
							<div class="ntv-card">
								<h3 class="ntv-card-title"><?php esc_html_e( 'تنظیمات اپلیکیشن وب پیش‌رونده (PWA)', 'nativly' ); ?></h3>
								<label class="ntv-switch-label">
									<input type="checkbox" name="ntv_settings[enable_pwa]" value="1" <?php checked( $settings['enable_pwa'], 1 ); ?>>
									<span><?php esc_html_e( 'فعال‌سازی سرویس‌ورکر، مانیفست و قابلیت نصب PWA', 'nativly' ); ?></span>
								</label>

								<div class="ntv-grid-2 ntv-mt-3">
									<div class="ntv-field-group">
										<label><?php esc_html_e( 'نام کامل اپلیکیشن:', 'nativly' ); ?></label>
										<input type="text" name="ntv_settings[app_name]" value="<?php echo esc_attr( $settings['app_name'] ); ?>" class="regular-text">
									</div>
									<div class="ntv-field-group">
										<label><?php esc_html_e( 'نام کوتاه (نمایش زیر آیکون در صفحه اصلی):', 'nativly' ); ?></label>
										<input type="text" name="ntv_settings[app_short_name]" value="<?php echo esc_attr( $settings['app_short_name'] ); ?>" class="regular-text">
									</div>
								</div>

								<div class="ntv-field-group ntv-mt-2">
									<label><?php esc_html_e( 'توضیحات اپلیکیشن:', 'nativly' ); ?></label>
									<textarea name="ntv_settings[app_description]" class="large-text" rows="2"><?php echo esc_textarea( $settings['app_description'] ); ?></textarea>
								</div>

								<?php $pwa_site_palette = self::get_site_palette(); ?>
								<div class="ntv-color-rows-wrap ntv-mt-3">
									<!-- Theme Color -->
									<div class="ntv-color-row-inline" data-target="ntv-pwa-theme-color">
										<div class="ntv-color-row-label">
											<label for="ntv-pwa-theme-color"><?php esc_html_e( 'رنگ نوار مرورگر موبایل (Theme Color):', 'nativly' ); ?></label>
											<p class="ntv-field-desc"><?php esc_html_e( 'رنگ نوار وضعیت مرورگر کروم و اندروید. اگر خالی بگذارید، مرورگر از رنگ پیش‌فرض سیستم استفاده می‌کند و نوار پایین آبی نخواهد شد.', 'nativly' ); ?></p>
										</div>
										<div class="ntv-color-row-controls">
											<input type="text" name="ntv_settings[theme_color]" id="ntv-pwa-theme-color" value="<?php echo esc_attr( $settings['theme_color'] ); ?>" class="ntv-color-picker" data-default-color="">
										</div>
										<div class="ntv-color-row-swatches ntv-inline-swatches">
											<?php self::render_palette_swatches( $pwa_site_palette ); ?>
										</div>
									</div>

									<!-- Background Color -->
									<div class="ntv-color-row-inline" data-target="ntv-pwa-bg-color-field">
										<div class="ntv-color-row-label">
											<label for="ntv-pwa-bg-color-field"><?php esc_html_e( 'رنگ پس‌زمینه اسپلش‌اسکرین (Background Color):', 'nativly' ); ?></label>
											<p class="ntv-field-desc"><?php esc_html_e( 'رنگ پس‌زمینه هنگام باز شدن اپلیکیشن قبل از لود شدن کامل صفحات.', 'nativly' ); ?></p>
										</div>
										<div class="ntv-color-row-controls">
											<input type="text" name="ntv_settings[background_color]" id="ntv-pwa-bg-color-field" value="<?php echo esc_attr( $settings['background_color'] ); ?>" class="ntv-color-picker" data-default-color="#ffffff">
										</div>
										<div class="ntv-color-row-swatches ntv-inline-swatches">
											<?php self::render_palette_swatches( $pwa_site_palette ); ?>
										</div>
									</div>
								</div>

								<div class="ntv-field-group ntv-mt-4">
									<label><?php esc_html_e( 'آیکون بزرگ اپلیکیشن (512x512 پیکسل PNG):', 'nativly' ); ?></label>
									<div class="ntv-media-uploader">
										<div class="ntv-icon-preview-box" id="ntv-icon-512-preview">
											<?php if ( ! empty( $settings['pwa_icon_512'] ) ) : ?>
												<img src="<?php echo esc_url( $settings['pwa_icon_512'] ); ?>" alt="PWA Icon 512">
											<?php else : ?>
												<span class="dashicons dashicons-format-image"></span>
											<?php endif; ?>
										</div>
										<div>
											<button type="button" class="button button-secondary" id="ntv-upload-icon-btn">
												<span class="dashicons dashicons-upload"></span> <?php esc_html_e( 'انتخاب از رسانه / بارگذاری', 'nativly' ); ?>
											</button>
											<input type="hidden" name="ntv_settings[pwa_icon_id]" id="ntv-pwa-icon-id" value="<?php echo esc_attr( (string) $settings['pwa_icon_id'] ); ?>">
											<input type="hidden" name="ntv_settings[pwa_icon_512]" id="ntv-pwa-icon-512" value="<?php echo esc_url( $settings['pwa_icon_512'] ); ?>">
											<input type="hidden" name="ntv_settings[pwa_icon_192]" id="ntv-pwa-icon-192" value="<?php echo esc_url( $settings['pwa_icon_192'] ); ?>">
											<input type="hidden" name="ntv_settings[pwa_icon_180]" id="ntv-pwa-icon-180" value="<?php echo esc_url( $settings['pwa_icon_180'] ); ?>">
											<p class="ntv-hint"><?php esc_html_e( 'با بارگذاری آیکون اصلی، سایر سایزها (192px برای اندروید و 180px برای آیفون) به طور خودکار تولید می‌شوند.', 'nativly' ); ?></p>
										</div>
									</div>
								</div>
							</div>

							<!-- Install Prompt Configuration -->
							<div class="ntv-card ntv-mt-4">
								<h3 class="ntv-card-title"><?php esc_html_e( 'بنر هوشمند نصب اپلیکیشن (Install Prompt)', 'nativly' ); ?></h3>
								<label class="ntv-switch-label">
									<input type="checkbox" name="ntv_settings[enable_install_prompt]" value="1" <?php checked( $settings['enable_install_prompt'], 1 ); ?>>
									<span><?php esc_html_e( 'نمایش پیام هوشمند نصب (شامل بنر پاپ‌آپ سفارشی و راهنمای ۳ مرحله‌ای در iOS Safari)', 'nativly' ); ?></span>
								</label>

								<div class="ntv-grid-3 ntv-mt-3">
									<div class="ntv-field-group">
										<label><?php esc_html_e( 'تاخیر در نمایش (ثانیه):', 'nativly' ); ?></label>
										<input type="number" name="ntv_settings[install_prompt_delay]" value="<?php echo esc_attr( (string) $settings['install_prompt_delay'] ); ?>" min="0" max="60" class="small-text">
									</div>
									<div class="ntv-field-group">
										<label><?php esc_html_e( 'حداقل بازدید از صفحات:', 'nativly' ); ?></label>
										<input type="number" name="ntv_settings[install_prompt_min_views]" value="<?php echo esc_attr( (string) $settings['install_prompt_min_views'] ); ?>" min="1" max="20" class="small-text">
									</div>
									<div class="ntv-field-group">
										<label><?php esc_html_e( 'توقف نمایش پس از رد کردن (روز):', 'nativly' ); ?></label>
										<input type="number" name="ntv_settings[install_prompt_cooldown_days]" value="<?php echo esc_attr( (string) $settings['install_prompt_cooldown_days'] ); ?>" min="1" max="90" class="small-text">
									</div>
								</div>

								<!-- Per-Language PWA Install Prompt Texts (v3.0.0) -->
								<div class="ntv-divider ntv-mt-4"></div>
								<div class="ntv-mt-3">
									<h4 style="margin:0 0 6px; font-size:14px; font-weight:700; color:#0F172A;"><?php echo esc_html( self::ui_t( 'متن‌های بنر نصب PWA به ازای هر زبان (اختیاری)', 'Per-Language PWA Install Prompt Texts (Optional)' ) ); ?></h4>
									<p class="ntv-hint" style="margin-bottom:12px;"><?php echo esc_html( self::ui_t( 'در صورت خالی گذاشتن، متن‌های استاندارد فارسی یا انگلیسی به صورت خودکار بر اساس زبان فعلی کاربر نمایش داده می‌شوند.', 'Leave blank to automatically use crisp Persian or English defaults matching the active frontend language.' ) ); ?></p>
									<?php
									$pwa_lang_list  = ! empty( $languages ) ? $languages : array( array( 'code' => $default_lang, 'name' => strtoupper( $default_lang ), 'short_code' => strtoupper( $default_lang ), 'flag_emoji' => '🌐' ) );
									$pwa_texts_saved = isset( $settings['pwa_texts_by_lang'] ) && is_array( $settings['pwa_texts_by_lang'] ) ? $settings['pwa_texts_by_lang'] : array();
									?>
									<div class="ntv-pwa-lang-grid">
										<?php foreach ( $pwa_lang_list as $p_lang_info ) :
											$p_code = (string) $p_lang_info['code'];
											$p_vals = isset( $pwa_texts_saved[ $p_code ] ) && is_array( $pwa_texts_saved[ $p_code ] ) ? $pwa_texts_saved[ $p_code ] : array();
											?>
											<div class="ntv-pwa-lang-card">
												<strong class="ntv-pwa-lang-heading"><?php echo esc_html( ( $p_lang_info['flag_emoji'] ?? '🌐' ) . ' ' . $p_lang_info['name'] . ' (' . $p_lang_info['short_code'] . ')' ); ?></strong>
												<div class="ntv-grid-2 ntv-mt-2">
													<div class="ntv-field-group">
														<label><?php echo esc_html( self::ui_t( 'عنوان بنر نصب:', 'Prompt Title:' ) ); ?></label>
														<input type="text" name="ntv_settings[pwa_texts_by_lang][<?php echo esc_attr( $p_code ); ?>][install_prompt_title]" value="<?php echo esc_attr( $p_vals['install_prompt_title'] ?? '' ); ?>" class="regular-text" placeholder="<?php echo esc_attr( 'fa' === $p_code ? 'نصب اپلیکیشن' : 'Install App' ); ?>">
													</div>
													<div class="ntv-field-group">
														<label><?php echo esc_html( self::ui_t( 'متن دکمه نصب:', 'Install Button Label:' ) ); ?></label>
														<input type="text" name="ntv_settings[pwa_texts_by_lang][<?php echo esc_attr( $p_code ); ?>][install_btn_label]" value="<?php echo esc_attr( $p_vals['install_btn_label'] ?? '' ); ?>" class="regular-text" placeholder="<?php echo esc_attr( 'fa' === $p_code ? 'نصب اپلیکیشن' : 'Install App' ); ?>">
													</div>
												</div>
												<div class="ntv-grid-2">
													<div class="ntv-field-group">
														<label><?php echo esc_html( self::ui_t( 'توضیحات بنر نصب:', 'Prompt Description:' ) ); ?></label>
														<input type="text" name="ntv_settings[pwa_texts_by_lang][<?php echo esc_attr( $p_code ); ?>][install_prompt_desc]" value="<?php echo esc_attr( $p_vals['install_prompt_desc'] ?? '' ); ?>" class="regular-text" placeholder="<?php echo esc_attr( 'fa' === $p_code ? 'برای دسترسی سریع‌تر این اپلیکیشن را نصب کنید.' : 'Install this app on your home screen for faster access.' ); ?>">
													</div>
													<div class="ntv-field-group">
														<label><?php echo esc_html( self::ui_t( 'متن دکمه رد کردن:', 'Dismiss Button Label:' ) ); ?></label>
														<input type="text" name="ntv_settings[pwa_texts_by_lang][<?php echo esc_attr( $p_code ); ?>][dismiss_btn_label]" value="<?php echo esc_attr( $p_vals['dismiss_btn_label'] ?? '' ); ?>" class="regular-text" placeholder="<?php echo esc_attr( 'fa' === $p_code ? 'بعداً' : 'Later' ); ?>">
													</div>
												</div>
											</div>
										<?php endforeach; ?>
									</div>
								</div>

								<!-- PWA Custom Style Toggle & Controls -->
								<div class="ntv-divider ntv-mt-4"></div>
								<label class="ntv-switch-label ntv-mt-3">
									<input type="checkbox" name="ntv_settings[pwa_custom_style_enable]" id="ntv-pwa-custom-style-enable" value="1" <?php checked( $settings['pwa_custom_style_enable'], 1 ); ?>>
									<span><?php esc_html_e( 'شخصی‌سازی دستی رنگ و استایل کادر نصب و راهنمای وب‌اپلیکیشن', 'nativly' ); ?></span>
								</label>

								<div id="ntv-pwa-custom-style-box" class="ntv-color-rows-wrap ntv-mt-3" style="display: <?php echo ! empty( $settings['pwa_custom_style_enable'] ) ? 'block' : 'none'; ?>;">
									<p class="ntv-field-desc" style="margin-bottom: 14px;"><?php esc_html_e( 'در صورت فعال‌سازی، رنگ‌بندی و شفافیت بنر نصب و پاپ‌آپ راهنمای iOS از این تنظیمات پیروی خواهد کرد و در غیر این صورت از رنگ شیشه نوبار ارث‌بری می‌کند.', 'nativly' ); ?></p>

									<?php
									$parsed_pwa_bg       = self::parse_color_and_opacity( $settings['pwa_bg_color'], '#12141C', 95 );
									$parsed_pwa_text     = self::parse_color_and_opacity( $settings['pwa_text_color'], '#FFFFFF', 100 );
									$parsed_pwa_btn_bg   = self::parse_color_and_opacity( $settings['pwa_btn_bg'], '#00A8E8', 100 );
									$parsed_pwa_btn_text = self::parse_color_and_opacity( $settings['pwa_btn_text'], '#FFFFFF', 100 );
									$pwa_blur_val        = isset( $settings['pwa_blur'] ) ? (int) $settings['pwa_blur'] : 50;
									?>

									<!-- PWA Control 1: Background -->
									<div class="ntv-color-row-inline ntv-color-with-opacity" data-target="ntv-pwa-bg-color">
										<div class="ntv-color-row-label">
											<label><?php esc_html_e( 'رنگ پس‌زمینه کادر نصب و مودال iOS:', 'nativly' ); ?></label>
										</div>
										<div class="ntv-color-row-controls">
											<input type="text" class="ntv-color-picker ntv-rgba-base-color" value="<?php echo esc_attr( $parsed_pwa_bg['hex'] ); ?>" data-default-color="#12141C">
											<div class="ntv-opacity-control ntv-opacity-slider-inline">
												<span class="ntv-opacity-slider-title"><?php esc_html_e( 'شفافیت:', 'nativly' ); ?></span>
												<input type="range" class="ntv-opacity-slider" min="0" max="100" step="1" value="<?php echo esc_attr( (string) $parsed_pwa_bg['opacity'] ); ?>">
												<span class="ntv-opacity-val" id="ntv-pwa-bg-opacity-val"><?php echo esc_html( (string) $parsed_pwa_bg['opacity'] ); ?>%</span>
											</div>
											<input type="hidden" name="ntv_settings[pwa_bg_color]" id="ntv-pwa-bg-color" value="<?php echo esc_attr( $settings['pwa_bg_color'] ); ?>">
										</div>
										<div class="ntv-color-row-swatches ntv-inline-swatches">
											<?php self::render_palette_swatches( $pwa_site_palette ); ?>
										</div>
									</div>

									<!-- PWA Control 2: Text Color -->
									<div class="ntv-color-row-inline ntv-color-with-opacity" data-target="ntv-pwa-text-color">
										<div class="ntv-color-row-label">
											<label><?php esc_html_e( 'رنگ متن و عنوان‌ها:', 'nativly' ); ?></label>
										</div>
										<div class="ntv-color-row-controls">
											<input type="text" class="ntv-color-picker ntv-rgba-base-color" value="<?php echo esc_attr( $parsed_pwa_text['hex'] ); ?>" data-default-color="#FFFFFF">
											<div class="ntv-opacity-control ntv-opacity-slider-inline">
												<span class="ntv-opacity-slider-title"><?php esc_html_e( 'شفافیت:', 'nativly' ); ?></span>
												<input type="range" class="ntv-opacity-slider" min="0" max="100" step="1" value="<?php echo esc_attr( (string) $parsed_pwa_text['opacity'] ); ?>">
												<span class="ntv-opacity-val" id="ntv-pwa-text-opacity-val"><?php echo esc_html( (string) $parsed_pwa_text['opacity'] ); ?>%</span>
											</div>
											<input type="hidden" name="ntv_settings[pwa_text_color]" id="ntv-pwa-text-color" value="<?php echo esc_attr( $settings['pwa_text_color'] ); ?>">
										</div>
										<div class="ntv-color-row-swatches ntv-inline-swatches">
											<?php self::render_palette_swatches( $pwa_site_palette ); ?>
										</div>
									</div>

									<!-- PWA Control 3: Button Background -->
									<div class="ntv-color-row-inline ntv-color-with-opacity" data-target="ntv-pwa-btn-bg">
										<div class="ntv-color-row-label">
											<label><?php esc_html_e( 'رنگ پس‌زمینه دکمه اقدام اصلی:', 'nativly' ); ?></label>
										</div>
										<div class="ntv-color-row-controls">
											<input type="text" class="ntv-color-picker ntv-rgba-base-color" value="<?php echo esc_attr( $parsed_pwa_btn_bg['hex'] ); ?>" data-default-color="#00A8E8">
											<div class="ntv-opacity-control ntv-opacity-slider-inline">
												<span class="ntv-opacity-slider-title"><?php esc_html_e( 'شفافیت:', 'nativly' ); ?></span>
												<input type="range" class="ntv-opacity-slider" min="0" max="100" step="1" value="<?php echo esc_attr( (string) $parsed_pwa_btn_bg['opacity'] ); ?>">
												<span class="ntv-opacity-val" id="ntv-pwa-btn-bg-opacity-val"><?php echo esc_html( (string) $parsed_pwa_btn_bg['opacity'] ); ?>%</span>
											</div>
											<input type="hidden" name="ntv_settings[pwa_btn_bg]" id="ntv-pwa-btn-bg" value="<?php echo esc_attr( $settings['pwa_btn_bg'] ); ?>">
										</div>
										<div class="ntv-color-row-swatches ntv-inline-swatches">
											<?php self::render_palette_swatches( $pwa_site_palette ); ?>
										</div>
									</div>

									<!-- PWA Control 4: Button Text -->
									<div class="ntv-color-row-inline ntv-color-with-opacity" data-target="ntv-pwa-btn-text">
										<div class="ntv-color-row-label">
											<label><?php esc_html_e( 'رنگ متن دکمه اقدام اصلی:', 'nativly' ); ?></label>
										</div>
										<div class="ntv-color-row-controls">
											<input type="text" class="ntv-color-picker ntv-rgba-base-color" value="<?php echo esc_attr( $parsed_pwa_btn_text['hex'] ); ?>" data-default-color="#FFFFFF">
											<div class="ntv-opacity-control ntv-opacity-slider-inline">
												<span class="ntv-opacity-slider-title"><?php esc_html_e( 'شفافیت:', 'nativly' ); ?></span>
												<input type="range" class="ntv-opacity-slider" min="0" max="100" step="1" value="<?php echo esc_attr( (string) $parsed_pwa_btn_text['opacity'] ); ?>">
												<span class="ntv-opacity-val" id="ntv-pwa-btn-text-opacity-val"><?php echo esc_html( (string) $parsed_pwa_btn_text['opacity'] ); ?>%</span>
											</div>
											<input type="hidden" name="ntv_settings[pwa_btn_text]" id="ntv-pwa-btn-text" value="<?php echo esc_attr( $settings['pwa_btn_text'] ); ?>">
										</div>
										<div class="ntv-color-row-swatches ntv-inline-swatches">
											<?php self::render_palette_swatches( $pwa_site_palette ); ?>
										</div>
									</div>

									<!-- PWA Control 5: Blur Slider -->
									<div class="ntv-color-row-inline">
										<div class="ntv-color-row-label">
											<label for="ntv-pwa-blur"><?php esc_html_e( 'شدت بلور شیشه‌ای پس‌زمینه کادر:', 'nativly' ); ?></label>
										</div>
										<div class="ntv-color-row-controls">
											<div class="ntv-opacity-control ntv-opacity-slider-inline" style="flex: 1;">
												<input type="range" name="ntv_settings[pwa_blur]" id="ntv-pwa-blur" class="ntv-opacity-slider" min="0" max="100" step="1" value="<?php echo esc_attr( (string) $pwa_blur_val ); ?>" style="width: 100%;">
												<span class="ntv-opacity-val" id="ntv-pwa-blur-val"><?php echo esc_html( (string) $pwa_blur_val ); ?>%</span>
											</div>
										</div>
									</div>
								</div>
							</div>
						</div>

					<!-- Tab 5: Tools & Cache -->
					<div id="ntv-tab-tools" class="ntv-tab-content <?php echo 'tools' === $active_tab ? 'is-active' : ''; ?>">
						<div class="ntv-card">
							<h3 class="ntv-card-title"><?php esc_html_e( 'مدیریت و پاک‌سازی کش', 'nativly' ); ?></h3>
							<p class="ntv-card-subtitle"><?php esc_html_e( 'در صورتی که تغییری در صفحات یا کدهای سایت ایجاد کرده‌اید، با این دکمه کش سرویس‌ورکر کلاینت‌ها را فورس‌آپدیت کنید:', 'nativly' ); ?></p>
							<button type="button" id="ntv-tools-purge-btn" class="ntv-btn ntv-btn-primary">
								<span class="dashicons dashicons-update"></span> <?php esc_html_e( 'پاک‌سازی فوری کش', 'nativly' ); ?>
							</button>
						</div>

						<div class="ntv-card ntv-mt-4">
							<h3 class="ntv-card-title"><?php esc_html_e( 'درون‌ریزی و برون‌بری تنظیمات (JSON)', 'nativly' ); ?></h3>
							<div class="ntv-grid-2">
								<div>
									<h4><?php esc_html_e( 'برون‌بری تنظیمات', 'nativly' ); ?></h4>
									<p class="ntv-hint"><?php esc_html_e( 'دانلود یک نسخه پشتیبان کامل از تمامی آیتم‌ها و استایل‌ها به صورت فایل JSON.', 'nativly' ); ?></p>
									<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=nativly&action=export_settings' ), 'ntv_export_action', 'ntv_export_nonce' ) ); ?>" class="button button-secondary">
										<span class="dashicons dashicons-download"></span> <?php esc_html_e( 'دانلود فایل تنظیمات', 'nativly' ); ?>
									</a>
								</div>
								<div>
									<h4><?php esc_html_e( 'درون‌ریزی تنظیمات', 'nativly' ); ?></h4>
									<p class="ntv-hint"><?php esc_html_e( 'بارگذاری فایل تنظیمات JSON از پیش ذخیره شده.', 'nativly' ); ?></p>
									<div class="ntv-import-fields-wrap">
										<input type="file" name="ntv_import_file" id="ntv-import-file-input" accept=".json" form="ntv-standalone-import-form" required>
										<button type="submit" name="ntv_import_settings_submit" form="ntv-standalone-import-form" class="button button-secondary ntv-mt-2">
											<span class="dashicons dashicons-upload"></span> <?php esc_html_e( 'درون‌ریزی فایل', 'nativly' ); ?>
										</button>
									</div>
								</div>
							</div>
						</div>

						<div class="ntv-card ntv-mt-4 ntv-danger-card">
							<h3 class="ntv-card-title"><?php esc_html_e( 'بازنشانی به حالت کارخانه', 'nativly' ); ?></h3>
							<p class="ntv-card-subtitle"><?php esc_html_e( 'بازگردانی تمامی رنگ‌ها، آیتم‌ها و تنظیمات به مقادیر اولیه افزونه:', 'nativly' ); ?></p>
							<button type="button" id="ntv-reset-settings-btn" class="button button-link-delete">
								<?php esc_html_e( 'بازنشانی کلیه تنظیمات به حالت اولیه', 'nativly' ); ?>
							</button>
						</div>
					</div>

					<!-- Tab 6: Diagnostics -->
					<div id="ntv-tab-diagnostics" class="ntv-tab-content <?php echo 'diagnostics' === $active_tab ? 'is-active' : ''; ?>">
						<?php
						if ( class_exists( 'NTV_Diagnostics' ) ) {
							NTV_Diagnostics::render_tab_content();
						}
						?>
					</div>

					<!-- Prominent Sticky Bottom Save Bar (Inside Settings Form) -->
					<div class="ntv-form-footer-sticky ntv-save-bar">
						<div class="ntv-footer-sticky-info">
							<span class="dashicons dashicons-saved"></span>
							<span class="ntv-save-status-hint"><?php echo esc_html( self::ui_t( 'تغییرات شما پس از ذخیره، فوراً در پیش‌نمایش زنده و سایت اعمال خواهند شد.', 'Changes apply immediately to the live preview and frontend after saving.' ) ); ?></span>
						</div>
						<button type="submit" id="ntv-save-settings-btn" class="button button-primary ntv-btn-primary button-hero ntv-save-submit-btn ntv-save-btn">
							<span class="dashicons dashicons-saved"></span>
							<?php echo esc_html( self::ui_t( 'ذخیره تغییرات', 'Save Changes' ) ); ?>
						</button>
					</div>
				</form>

				<!-- Standalone JSON Import Form (outside main settings form) -->
				<form id="ntv-standalone-import-form" method="post" enctype="multipart/form-data" action="" style="display:none;">
					<?php wp_nonce_field( 'ntv_import_action', 'ntv_import_nonce' ); ?>
				</form>
			</div>

				<!-- Live Interactive Mobile Preview Column -->
				<div class="ntv-preview-col">
					<div class="ntv-sticky-preview">
						<div class="ntv-phone-mockup">
							<div class="ntv-phone-speaker"></div>
							<div class="ntv-phone-screen">
								<div class="ntv-screen-status-bar">
									<span>9:41</span>
									<span>⚡ 5G</span>
								</div>
								<div class="ntv-screen-content">
									<div class="ntv-dummy-app-header">
										<div class="ntv-dummy-avatar"></div>
										<div class="ntv-dummy-title-line"></div>
									</div>
									<div class="ntv-dummy-banner"></div>
									<div class="ntv-dummy-grid">
										<div class="ntv-dummy-card"></div>
										<div class="ntv-dummy-card"></div>
									</div>
									<div class="ntv-dummy-text-lines">
										<div class="ntv-dummy-line" style="width:85%;"></div>
										<div class="ntv-dummy-line" style="width:65%;"></div>
									</div>
								</div>

								<!-- Bubble Popover in Mockup -->
								<div id="ntv-mockup-bubble-popover" class="ntv-bubble-popover ntv-mockup-bubble-popover" style="display:none;" aria-hidden="true">
									<div class="ntv-bubble-glass-card">
										<div class="ntv-bubble-grid" id="ntv-mockup-bubble-grid">
											<!-- Injected dynamically via ntv-admin.js -->
										</div>
									</div>
								</div>

								<!-- Live Expanding Navbar Inside Phone Mockup -->
								<svg id="ntv-liquid-svg-defs" style="position:absolute;width:0;height:0;pointer-events:none;" aria-hidden="true">
									<defs>
										<filter id="ntv-liquid-refract">
											<feTurbulence type="fractalNoise" baseFrequency="0.012" numOctaves="2" seed="2" result="noise"/>
											<feDisplacementMap in="SourceGraphic" in2="noise" scale="4" xChannelSelector="R" yChannelSelector="G"/>
										</filter>
									</defs>
								</svg>
								<div id="ntv-preview-nav-root" class="ntv-mockup-nav-container ntv-glass-nav-container">
									<nav class="ntv-glass-nav" role="navigation">
										<div class="ntv-nav-list" id="ntv-preview-nav-list">
											<!-- Injected dynamically via ntv-admin.js -->
										</div>
									</nav>
								</div>
							</div>
							<div class="ntv-phone-home-indicator"></div>
						</div>
						<div class="ntv-preview-caption">
							<span class="dashicons dashicons-visibility"></span>
							<span><?php esc_html_e( 'پیش‌نمایش زنده تعاملی (برای تست انیمیشن روی تب‌ها کلیک کنید)', 'nativly' ); ?></span>
						</div>
					</div>
				</div>
			</div>
		</div>

		<!-- Lucide Icon Picker Modal -->
		<div id="ntv-icon-picker-modal" class="ntv-modal-backdrop" style="display:none;">
			<div class="ntv-modal-box">
				<div class="ntv-modal-header">
					<h3><?php esc_html_e( 'انتخاب آیکون مدرن (Lucide Icons)', 'nativly' ); ?></h3>
					<button type="button" class="ntv-modal-close-btn">&times;</button>
				</div>
				<div class="ntv-modal-search">
					<input type="text" id="ntv-icon-search-input" placeholder="<?php esc_attr_e( 'جستجوی نام آیکون...', 'nativly' ); ?>">
				</div>
				<div class="ntv-modal-upload-bar">
					<button type="button" id="ntv-modal-upload-icon-btn" class="button button-secondary">
						<span class="dashicons dashicons-upload"></span> <?php esc_html_e( 'آپلود آیکون سفارشی / رسانه', 'nativly' ); ?>
					</button>
				</div>
				<div class="ntv-modal-icons-grid" id="ntv-modal-icons-grid">
					<!-- Icon Cards Injected via JS -->
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render a single regular menu item repeater row.
	 *
	 * @param int|string $idx          Row index.
	 * @param array      $item         Item data.
	 * @param string     $field_prefix Form field array prefix (e.g. 'ntv_settings[menu_items]' or 'ntv_settings[nav_items_by_lang][en]').
	 * @return void
	 */
	public function render_menu_item_row( $idx, $item, $field_prefix = 'ntv_settings[menu_items]' ) {
		$item_id    = ! empty( $item['id'] ) ? $item['id'] : 'ntv-item-' . $idx;
		$title      = ! empty( $item['title'] ) ? $item['title'] : '';
		$url        = ! empty( $item['url'] ) ? $item['url'] : '';
		$icon       = ! empty( $item['icon'] ) ? $item['icon'] : 'home';
		$custom_svg = ! empty( $item['custom_svg'] ) ? $item['custom_svg'] : '';
		$icon_type  = ! empty( $item['icon_type'] ) ? $item['icon_type'] : 'lucide';
		$badge_type = ! empty( $item['badge_type'] ) ? $item['badge_type'] : 'none';
		$badge_text = ! empty( $item['badge_text'] ) ? $item['badge_text'] : '';
		$visibility = ! empty( $item['visibility'] ) ? $item['visibility'] : 'all';
		$roles      = ! empty( $item['roles'] ) && is_array( $item['roles'] ) ? $item['roles'] : array();
		$name_base  = $field_prefix . '[' . $idx . ']';

		$svg_markup = ( 'custom' === $icon_type && ! empty( $custom_svg ) )
			? NTV_Icons::get_icon_svg( $custom_svg )
			: NTV_Icons::get_icon_svg( $icon );

		if ( empty( $svg_markup ) ) {
			$svg_markup = NTV_Icons::get_icon_svg( 'home' );
		}
		?>
		<div class="ntv-menu-item-row" data-index="<?php echo esc_attr( (string) $idx ); ?>">
			<div class="ntv-row-drag-handle" title="<?php esc_attr_e( 'جابجایی آیتم', 'nativly' ); ?>">
				<span class="dashicons dashicons-menu"></span>
			</div>

			<div class="ntv-row-preview-icon">
				<button type="button" class="ntv-row-icon-trigger" title="<?php esc_attr_e( 'انتخاب آیکون', 'nativly' ); ?>">
					<span class="ntv-row-current-icon">
						<?php echo $svg_markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</span>
				</button>
				<input type="hidden" name="<?php echo esc_attr( $name_base ); ?>[icon]" class="ntv-item-icon-input" value="<?php echo esc_attr( $icon ); ?>">
				<input type="hidden" name="<?php echo esc_attr( $name_base ); ?>[icon_type]" class="ntv-item-icon-type-input" value="<?php echo esc_attr( $icon_type ); ?>">
				<input type="hidden" name="<?php echo esc_attr( $name_base ); ?>[custom_svg]" class="ntv-item-custom-svg-input" value="<?php echo esc_attr( $custom_svg ); ?>">
				<input type="hidden" name="<?php echo esc_attr( $name_base ); ?>[id]" value="<?php echo esc_attr( $item_id ); ?>">
			</div>

			<div class="ntv-row-fields">
				<div class="ntv-row-main-inputs">
					<input type="text" name="<?php echo esc_attr( $name_base ); ?>[title]" class="regular-text ntv-item-title-input" value="<?php echo esc_attr( $title ); ?>" placeholder="<?php echo esc_attr( self::ui_t( 'عنوان آیتم (مثلاً: فروشگاه)', 'Item Title (e.g. Shop)' ) ); ?>" required>
					<input type="url" name="<?php echo esc_attr( $name_base ); ?>[url]" class="regular-text ntv-item-url-input" value="<?php echo esc_attr( $url ); ?>" placeholder="<?php echo esc_attr( self::ui_t( 'لینک مقصد (مثلاً: /shop)', 'Target URL (e.g. /shop)' ) ); ?>" required>
				</div>

				<div class="ntv-row-options-toggle">
					<button type="button" class="ntv-toggle-options-btn">
						<span class="dashicons dashicons-arrow-down-alt2"></span> <?php echo esc_html( self::ui_t( 'گزینه‌های پیشرفته (نشان، آیکون سفارشی و دسترسی)', 'Advanced Options (Badge, Custom Icon & Access)' ) ); ?>
					</button>
				</div>

				<div class="ntv-row-extra-options" style="display:none;">
					<div class="ntv-grid-2">
						<div class="ntv-field-group">
							<label><?php echo esc_html( self::ui_t( 'نوع نشان (Badge):', 'Badge Type:' ) ); ?></label>
							<select name="<?php echo esc_attr( $name_base ); ?>[badge_type]" class="ntv-item-badge-type-select">
								<option value="none" <?php selected( $badge_type, 'none' ); ?>><?php echo esc_html( self::ui_t( 'بدون نشان', 'None' ) ); ?></option>
								<option value="wc_cart_count" <?php selected( $badge_type, 'wc_cart_count' ); ?>><?php echo esc_html( self::ui_t( 'تعداد سبد خرید ووکامرس (همگام زنده)', 'WooCommerce Cart Count (Live)' ) ); ?></option>
								<option value="custom" <?php selected( $badge_type, 'custom' ); ?>><?php echo esc_html( self::ui_t( 'متن یا عدد سفارشی', 'Custom Text / Number' ) ); ?></option>
							</select>
						</div>

						<div class="ntv-field-group ntv-custom-badge-text-wrap" style="<?php echo 'custom' === $badge_type ? '' : 'display:none;'; ?>">
							<label><?php echo esc_html( self::ui_t( 'متن نشان:', 'Badge Text:' ) ); ?></label>
							<input type="text" name="<?php echo esc_attr( $name_base ); ?>[badge_text]" class="ntv-item-badge-text-input" value="<?php echo esc_attr( $badge_text ); ?>" placeholder="<?php echo esc_attr( self::ui_t( 'مثال: جدید یا 5', 'e.g. New or 5' ) ); ?>">
						</div>
					</div>

					<div class="ntv-field-group ntv-mt-2">
						<label><?php echo esc_html( self::ui_t( 'کد SVG سفارشی (جایگزین آیکون‌های پیش‌فرض):', 'Custom SVG Code (overrides default icon):' ) ); ?></label>
						<textarea name="<?php echo esc_attr( $name_base ); ?>[custom_svg]" class="large-text ntv-item-custom-svg-textarea" rows="2" placeholder="<svg viewBox='0 0 24 24'>...</svg>"><?php echo esc_textarea( $custom_svg ); ?></textarea>
					</div>

					<div class="ntv-field-group ntv-mt-2">
						<label><?php echo esc_html( self::ui_t( 'سطح دسترسی نمایش:', 'Visibility:' ) ); ?></label>
						<select name="<?php echo esc_attr( $name_base ); ?>[visibility]" class="ntv-item-visibility-select">
							<option value="all" <?php selected( $visibility, 'all' ); ?>><?php echo esc_html( self::ui_t( 'نمایش برای همه کاربران', 'All Users' ) ); ?></option>
							<option value="logged_in" <?php selected( $visibility, 'logged_in' ); ?>><?php echo esc_html( self::ui_t( 'فقط کاربران وارد شده', 'Logged-in Users Only' ) ); ?></option>
							<option value="guests" <?php selected( $visibility, 'guests' ); ?>><?php echo esc_html( self::ui_t( 'فقط کاربران مهمان', 'Guests Only' ) ); ?></option>
						</select>
					</div>
				</div>
			</div>

			<div class="ntv-row-actions">
				<button type="button" class="ntv-delete-item-btn" title="<?php echo esc_attr( self::ui_t( 'حذف آیتم', 'Delete Item' ) ); ?>">
					<span class="dashicons dashicons-trash"></span>
				</button>
			</div>
		</div>
		<?php
	}

	/**
	 * Render a single bubble menu item repeater row.
	 *
	 * @param int|string $idx  Row index.
	 * @param array      $item Item data.
	 * @return void
	 */
	public function render_bubble_menu_item_row( $idx, $item ) {
		$item_id    = ! empty( $item['id'] ) ? $item['id'] : 'ntv-bubble-item-' . $idx;
		$title      = ! empty( $item['title'] ) ? $item['title'] : '';
		$url        = ! empty( $item['url'] ) ? $item['url'] : '';
		$icon       = ! empty( $item['icon'] ) ? $item['icon'] : 'compass';
		$custom_svg = ! empty( $item['custom_svg'] ) ? $item['custom_svg'] : '';
		$icon_type  = ! empty( $item['icon_type'] ) ? $item['icon_type'] : 'lucide';
		$visibility = ! empty( $item['visibility'] ) ? $item['visibility'] : 'all';

		$svg_markup = ( 'custom' === $icon_type && ! empty( $custom_svg ) )
			? NTV_Icons::get_icon_svg( $custom_svg )
			: NTV_Icons::get_icon_svg( $icon );

		if ( empty( $svg_markup ) ) {
			$svg_markup = NTV_Icons::get_icon_svg( 'compass' );
		}
		?>
		<div class="ntv-menu-item-row ntv-bubble-item-row" data-index="<?php echo esc_attr( (string) $idx ); ?>">
			<div class="ntv-row-drag-handle" title="<?php esc_attr_e( 'جابجایی آیتم', 'nativly' ); ?>">
				<span class="dashicons dashicons-menu"></span>
			</div>

			<div class="ntv-row-preview-icon">
				<button type="button" class="ntv-row-icon-trigger" title="<?php esc_attr_e( 'انتخاب آیکون', 'nativly' ); ?>">
					<span class="ntv-row-current-icon">
						<?php echo $svg_markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</span>
				</button>
				<input type="hidden" name="ntv_settings[more_menu_items][<?php echo esc_attr( (string) $idx ); ?>][icon]" class="ntv-item-icon-input" value="<?php echo esc_attr( $icon ); ?>">
				<input type="hidden" name="ntv_settings[more_menu_items][<?php echo esc_attr( (string) $idx ); ?>][icon_type]" class="ntv-item-icon-type-input" value="<?php echo esc_attr( $icon_type ); ?>">
				<input type="hidden" name="ntv_settings[more_menu_items][<?php echo esc_attr( (string) $idx ); ?>][custom_svg]" class="ntv-item-custom-svg-input" value="<?php echo esc_attr( $custom_svg ); ?>">
				<input type="hidden" name="ntv_settings[more_menu_items][<?php echo esc_attr( (string) $idx ); ?>][id]" value="<?php echo esc_attr( $item_id ); ?>">
			</div>

			<div class="ntv-row-fields">
				<div class="ntv-row-main-inputs">
					<input type="text" name="ntv_settings[more_menu_items][<?php echo esc_attr( (string) $idx ); ?>][title]" class="regular-text ntv-item-title-input" value="<?php echo esc_attr( $title ); ?>" placeholder="<?php esc_attr_e( 'عنوان آیتم (مثلاً: درباره ما)', 'nativly' ); ?>" required>
					<input type="url" name="ntv_settings[more_menu_items][<?php echo esc_attr( (string) $idx ); ?>][url]" class="regular-text ntv-item-url-input" value="<?php echo esc_attr( $url ); ?>" placeholder="<?php esc_attr_e( 'لینک مقصد (مثلاً: /about)', 'nativly' ); ?>" required>
				</div>

				<div class="ntv-row-options-toggle">
					<button type="button" class="ntv-toggle-options-btn">
						<span class="dashicons dashicons-arrow-down-alt2"></span> <?php esc_html_e( 'گزینه‌های پیشرفته (آیکون سفارشی و دسترسی)', 'nativly' ); ?>
					</button>
				</div>

				<div class="ntv-row-extra-options" style="display:none;">
					<div class="ntv-field-group">
						<label><?php esc_html_e( 'سطح دسترسی نمایش:', 'nativly' ); ?></label>
						<select name="ntv_settings[more_menu_items][<?php echo esc_attr( (string) $idx ); ?>][visibility]" class="ntv-item-visibility-select">
							<option value="all" <?php selected( $visibility, 'all' ); ?>><?php esc_html_e( 'نمایش برای همه کاربران', 'nativly' ); ?></option>
							<option value="logged_in" <?php selected( $visibility, 'logged_in' ); ?>><?php esc_html_e( 'فقط کاربران وارد شده', 'nativly' ); ?></option>
							<option value="guests" <?php selected( $visibility, 'guests' ); ?>><?php esc_html_e( 'فقط کاربران مهمان', 'nativly' ); ?></option>
						</select>
					</div>
					<div class="ntv-field-group ntv-mt-2">
						<label><?php esc_html_e( 'کد SVG سفارشی یا آدرس آیکون تصویر:', 'nativly' ); ?></label>
						<div style="display:flex; gap:8px; align-items:flex-start;">
							<textarea name="ntv_settings[more_menu_items][<?php echo esc_attr( (string) $idx ); ?>][custom_svg]" class="large-text ntv-item-custom-svg-textarea" rows="2" placeholder="<?php esc_attr_e( '<svg viewBox=\'0 0 24 24\'>...</svg> یا https://.../icon.png', 'nativly' ); ?>"><?php echo esc_textarea( $custom_svg ); ?></textarea>
							<button type="button" class="button button-secondary ntv-upload-custom-icon-btn" title="<?php esc_attr_e( 'آپلود / انتخاب آیکون از رسانه', 'nativly' ); ?>" style="white-space:nowrap; height:42px; display:inline-flex; align-items:center; gap:6px;">
								<span class="dashicons dashicons-admin-media"></span>
								<?php esc_html_e( 'انتخاب رسانه', 'nativly' ); ?>
							</button>
						</div>
					</div>
				</div>
			</div>

			<div class="ntv-row-actions">
				<button type="button" class="ntv-delete-item-btn" title="<?php esc_attr_e( 'حذف آیتم', 'nativly' ); ?>">
					<span class="dashicons dashicons-trash"></span>
				</button>
			</div>
		</div>
		<?php
	}
}
