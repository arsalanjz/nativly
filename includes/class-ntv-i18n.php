<?php
/**
 * Nativly Multilingual Integration Engine (WPML, Polylang, TranslatePress, Weglot, Manual)
 *
 * @package Nativly
 * @author  Arsalan Jabarzare
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class NTV_I18n
 *
 * Unified multilingual detection, language listing, current-page URL translation,
 * RTL/LTR direction detection, and menu auto-sync resolution.
 */
class NTV_I18n {

	/**
	 * Cached detected provider slug.
	 *
	 * @var string|null
	 */
	private static $provider_cache = null;

	/**
	 * Reset internal static caches (useful after settings updates).
	 *
	 * @return void
	 */
	public static function reset_cache() {
		self::$provider_cache = null;
	}

	/**
	 * Auto-detect active multilingual plugin or manual multilingual mode.
	 *
	 * @return string One of 'wpml', 'polylang', 'translatepress', 'weglot', 'manual', or 'none'.
	 */
	public static function detect_provider() {
		if ( null !== self::$provider_cache ) {
			return self::$provider_cache;
		}

		if ( defined( 'ICL_SITEPRESS_VERSION' ) ) {
			self::$provider_cache = 'wpml';
		} elseif ( defined( 'POLYLANG_VERSION' ) || function_exists( 'pll_languages_list' ) ) {
			self::$provider_cache = 'polylang';
		} elseif ( defined( 'TRP_PLUGIN_VERSION' ) ) {
			self::$provider_cache = 'translatepress';
		} elseif ( defined( 'WEGLOT_VERSION' ) ) {
			self::$provider_cache = 'weglot';
		} else {
			$settings = class_exists( 'NTV_Core' ) ? NTV_Core::get_settings() : array();
			if ( ! empty( $settings['manual_multilingual_enable'] ) ) {
				self::$provider_cache = 'manual';
			} else {
				self::$provider_cache = 'none';
			}
		}

		return self::$provider_cache;
	}

	/**
	 * Get human-readable provider label.
	 *
	 * @param string|null $provider Optional provider slug.
	 * @return string
	 */
	public static function get_provider_label( $provider = null ) {
		if ( null === $provider ) {
			$provider = self::detect_provider();
		}

		$map = array(
			'wpml'           => 'WPML',
			'polylang'       => 'Polylang',
			'translatepress' => 'TranslatePress',
			'weglot'         => 'Weglot',
			'manual'         => __( 'حالت دوزبانه دستی (Manual)', 'nativly' ),
			'none'           => __( 'تک‌زبانه (Single Language)', 'nativly' ),
		);

		return isset( $map[ $provider ] ) ? $map[ $provider ] : $map['none'];
	}

	/**
	 * Check whether a language code is Right-to-Left (RTL).
	 *
	 * @param string $code Language code or locale (e.g., 'fa', 'fa_IR', 'ar', 'en').
	 * @return bool
	 */
	public static function is_rtl_language( $code ) {
		$short = strtolower( substr( preg_replace( '/[^a-zA-Z_-]/', '', (string) $code ), 0, 2 ) );
		return in_array( $short, array( 'fa', 'ar', 'he', 'ur', 'ps', 'ku', 'sd', 'ug', 'yi' ), true );
	}

	/**
	 * Get crisp country/region flag emoji fallback for a language code or locale.
	 *
	 * @param string $code   Short language code (e.g., 'fa', 'en').
	 * @param string $locale Optional full locale (e.g., 'en_US', 'en_GB').
	 * @return string
	 */
	public static function get_flag_emoji( $code, $locale = '' ) {
		$locale_norm = strtolower( str_replace( '-', '_', (string) $locale ) );
		$code_norm   = strtolower( substr( preg_replace( '/[^a-zA-Z]/', '', (string) $code ), 0, 2 ) );

		$locale_map = array(
			'en_us' => '🇺🇸',
			'en_gb' => '🇬🇧',
			'en_au' => '🇦🇺',
			'en_ca' => '🇨🇦',
			'fa_ir' => '🇮🇷',
			'fa_af' => '🇦🇫',
			'ar_sa' => '🇸🇦',
			'ar_ae' => '🇦🇪',
			'ar_eg' => '🇪🇬',
			'pt_br' => '🇧🇷',
			'pt_pt' => '🇵🇹',
			'zh_cn' => '🇨🇳',
			'zh_tw' => '🇹🇼',
			'es_mx' => '🇲🇽',
			'es_es' => '🇪🇸',
		);

		if ( '' !== $locale_norm && isset( $locale_map[ $locale_norm ] ) ) {
			return $locale_map[ $locale_norm ];
		}

		$code_map = array(
			'fa' => '🇮🇷',
			'en' => '🇬🇧',
			'ar' => '🇦🇪',
			'tr' => '🇹🇷',
			'fr' => '🇫🇷',
			'de' => '🇩🇪',
			'es' => '🇪🇸',
			'it' => '🇮🇹',
			'ru' => '🇷🇺',
			'zh' => '🇨🇳',
			'ja' => '🇯🇵',
			'ko' => '🇰🇷',
			'pt' => '🇵🇹',
			'nl' => '🇳🇱',
			'hi' => '🇮🇳',
			'az' => '🇦🇿',
			'ku' => '🇮🇶',
			'ur' => '🇵🇰',
			'he' => '🇮🇱',
			'sv' => '🇸🇪',
			'pl' => '🇵🇱',
			'uk' => '🇺🇦',
		);

		return isset( $code_map[ $code_norm ] ) ? $code_map[ $code_norm ] : '🌐';
	}

	/**
	 * Get human-readable native language name for a short code.
	 *
	 * @param string $code Short language code.
	 * @return string
	 */
	public static function get_native_language_name( $code ) {
		$short = strtolower( substr( preg_replace( '/[^a-zA-Z]/', '', (string) $code ), 0, 2 ) );
		$names = array(
			'fa' => 'فارسی',
			'en' => 'English',
			'ar' => 'العربية',
			'tr' => 'Türkçe',
			'fr' => 'Français',
			'de' => 'Deutsch',
			'es' => 'Español',
			'it' => 'Italiano',
			'ru' => 'Русский',
			'zh' => '中文',
			'ja' => '日本語',
			'ko' => '한국어',
			'pt' => 'Português',
			'nl' => 'Nederlands',
			'az' => 'Azərbaycanca',
			'ku' => 'کوردی',
		);

		return isset( $names[ $short ] ) ? $names[ $short ] : strtoupper( $short );
	}

	/**
	 * Retrieve the site's primary/default language code (2-letter lowercase).
	 *
	 * @return string
	 */
	public static function get_default_language() {
		$provider = self::detect_provider();

		if ( 'wpml' === $provider ) {
			$def = apply_filters( 'wpml_default_language', null );
			if ( is_string( $def ) && '' !== $def ) {
				return strtolower( sanitize_key( $def ) );
			}
		}

		if ( 'polylang' === $provider && function_exists( 'pll_default_language' ) ) {
			$def = pll_default_language( 'slug' );
			if ( is_string( $def ) && '' !== $def ) {
				return strtolower( sanitize_key( $def ) );
			}
		}

		if ( 'translatepress' === $provider ) {
			$trp = get_option( 'trp_settings', array() );
			if ( is_array( $trp ) && ! empty( $trp['default-language'] ) ) {
				return strtolower( substr( (string) $trp['default-language'], 0, 2 ) );
			}
		}

		if ( 'manual' === $provider ) {
			$settings = class_exists( 'NTV_Core' ) ? NTV_Core::get_settings() : array();
			if ( ! empty( $settings['manual_primary_code'] ) ) {
				return strtolower( sanitize_key( $settings['manual_primary_code'] ) );
			}
		}

		$locale = function_exists( 'get_locale' ) ? (string) get_locale() : 'fa_IR';
		$code   = strtolower( substr( $locale, 0, 2 ) );
		return '' !== $code ? $code : 'fa';
	}

	/**
	 * Retrieve the currently active frontend language code (e.g., 'fa', 'en').
	 *
	 * @return string
	 */
	public static function get_current_language() {
		$provider = self::detect_provider();

		if ( 'wpml' === $provider ) {
			$curr = apply_filters( 'wpml_current_language', null );
			if ( is_string( $curr ) && '' !== $curr && 'all' !== $curr ) {
				return strtolower( sanitize_key( $curr ) );
			}
		}

		if ( 'polylang' === $provider && function_exists( 'pll_current_language' ) ) {
			$curr = pll_current_language( 'slug' );
			if ( is_string( $curr ) && '' !== $curr ) {
				return strtolower( sanitize_key( $curr ) );
			}
		}

		if ( 'translatepress' === $provider ) {
			global $TRP_LANGUAGE;
			if ( ! empty( $TRP_LANGUAGE ) && is_string( $TRP_LANGUAGE ) ) {
				return strtolower( substr( $TRP_LANGUAGE, 0, 2 ) );
			}
		}

		if ( 'weglot' === $provider && function_exists( 'weglot_get_current_language' ) ) {
			$curr = weglot_get_current_language();
			if ( is_string( $curr ) && '' !== $curr ) {
				return strtolower( sanitize_key( $curr ) );
			}
		}

		if ( 'manual' === $provider ) {
			$settings   = class_exists( 'NTV_Core' ) ? NTV_Core::get_settings() : array();
			$sec_code   = ! empty( $settings['manual_secondary_code'] ) ? strtolower( sanitize_key( $settings['manual_secondary_code'] ) ) : 'en';
			$sec_prefix = ! empty( $settings['manual_secondary_prefix'] ) ? trim( (string) $settings['manual_secondary_prefix'], '/' ) : $sec_code;
			$req_path   = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : '/';
			$home_path  = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
			$rel_path   = ltrim( $req_path, '/' );
			if ( '' !== $home_path && 0 === strpos( $rel_path, $home_path ) ) {
				$rel_path = ltrim( substr( $rel_path, strlen( $home_path ) ), '/' );
			}
			if ( '' !== $sec_prefix && ( $rel_path === $sec_prefix || 0 === strpos( $rel_path, $sec_prefix . '/' ) ) ) {
				return $sec_code;
			}
			return ! empty( $settings['manual_primary_code'] ) ? strtolower( sanitize_key( $settings['manual_primary_code'] ) ) : self::get_default_language();
		}

		$locale = function_exists( 'determine_locale' ) ? (string) determine_locale() : ( function_exists( 'get_locale' ) ? (string) get_locale() : 'fa_IR' );
		$code   = strtolower( substr( $locale, 0, 2 ) );
		return '' !== $code ? $code : 'fa';
	}

	/**
	 * Determine if the current frontend language is Right-to-Left (RTL).
	 *
	 * @return bool
	 */
	public static function is_current_rtl() {
		$provider = self::detect_provider();
		$current  = self::get_current_language();

		if ( 'manual' === $provider ) {
			$settings = class_exists( 'NTV_Core' ) ? NTV_Core::get_settings() : array();
			$sec_code = ! empty( $settings['manual_secondary_code'] ) ? strtolower( sanitize_key( $settings['manual_secondary_code'] ) ) : 'en';
			if ( $current === $sec_code ) {
				$sec_dir = ! empty( $settings['manual_secondary_dir'] ) ? strtolower( (string) $settings['manual_secondary_dir'] ) : 'ltr';
				return ( 'rtl' === $sec_dir );
			}
			$pri_dir = ! empty( $settings['manual_primary_dir'] ) ? strtolower( (string) $settings['manual_primary_dir'] ) : ( self::is_rtl_language( $current ) ? 'rtl' : 'ltr' );
			return ( 'rtl' === $pri_dir );
		}

		if ( 'none' === $provider ) {
			return function_exists( 'is_rtl' ) ? (bool) is_rtl() : self::is_rtl_language( $current );
		}

		return self::is_rtl_language( $current );
	}

	/**
	 * Retrieve all active site languages in a unified normalized schema.
	 *
	 * Each entry contains:
	 *   code, locale, name, short_code, is_rtl, flag_emoji, flag_url, url, home_url, is_current
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_languages() {
		$provider = self::detect_provider();
		$current  = self::get_current_language();
		$langs    = array();

		if ( 'wpml' === $provider ) {
			$wpml_langs = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) );
			if ( is_array( $wpml_langs ) && ! empty( $wpml_langs ) ) {
				foreach ( $wpml_langs as $slug => $info ) {
					$code   = strtolower( sanitize_key( $info['language_code'] ?? $slug ) );
					$locale = (string) ( $info['default_locale'] ?? $code );
					$home   = apply_filters( 'wpml_home_url', home_url( '/' ), $code );
					$url    = ! empty( $info['url'] ) ? (string) $info['url'] : (string) $home;
					$langs[] = array(
						'code'       => $code,
						'locale'     => $locale,
						'name'       => (string) ( $info['native_name'] ?? $info['translated_name'] ?? self::get_native_language_name( $code ) ),
						'short_code' => strtoupper( substr( $code, 0, 2 ) ),
						'is_rtl'     => self::is_rtl_language( $code ),
						'flag_emoji' => self::get_flag_emoji( $code, $locale ),
						'flag_url'   => ! empty( $info['country_flag_url'] ) ? esc_url_raw( (string) $info['country_flag_url'] ) : '',
						'url'        => esc_url_raw( $url ),
						'home_url'   => esc_url_raw( (string) $home ),
						'is_current' => ! empty( $info['active'] ) || ( $code === $current ),
					);
				}
			}
		} elseif ( 'polylang' === $provider && function_exists( 'pll_the_languages' ) ) {
			$pll_langs = pll_the_languages( array( 'raw' => 1 ) );
			if ( is_array( $pll_langs ) && ! empty( $pll_langs ) ) {
				foreach ( $pll_langs as $slug => $info ) {
					$code   = strtolower( sanitize_key( $info['slug'] ?? $slug ) );
					$locale = (string) ( $info['locale'] ?? $code );
					$home   = function_exists( 'pll_home_url' ) ? (string) pll_home_url( $code ) : home_url( '/' );
					$url    = ! empty( $info['url'] ) ? (string) $info['url'] : $home;
					$langs[] = array(
						'code'       => $code,
						'locale'     => $locale,
						'name'       => (string) ( $info['name'] ?? self::get_native_language_name( $code ) ),
						'short_code' => strtoupper( substr( $code, 0, 2 ) ),
						'is_rtl'     => self::is_rtl_language( $code ),
						'flag_emoji' => self::get_flag_emoji( $code, $locale ),
						'flag_url'   => ! empty( $info['flag'] ) && 0 === strpos( (string) $info['flag'], 'http' ) ? esc_url_raw( (string) $info['flag'] ) : '',
						'url'        => esc_url_raw( $url ),
						'home_url'   => esc_url_raw( $home ),
						'is_current' => ! empty( $info['current_lang'] ) || ( $code === $current ),
					);
				}
			}
		} elseif ( 'translatepress' === $provider ) {
			$trp      = get_option( 'trp_settings', array() );
			$pub_list = ( is_array( $trp ) && ! empty( $trp['publish-languages'] ) && is_array( $trp['publish-languages'] ) )
				? $trp['publish-languages']
				: array();
			$def_loc  = ( is_array( $trp ) && ! empty( $trp['default-language'] ) ) ? (string) $trp['default-language'] : get_locale();
			$slugs    = ( is_array( $trp ) && ! empty( $trp['url-slugs'] ) && is_array( $trp['url-slugs'] ) ) ? $trp['url-slugs'] : array();
			$curr_url = self::get_current_url_clean();

			$url_converter = null;
			if ( class_exists( 'TRP_Translate_Press' ) && method_exists( 'TRP_Translate_Press', 'get_trp_instance' ) ) {
				$trp_inst = TRP_Translate_Press::get_trp_instance();
				if ( is_object( $trp_inst ) && method_exists( $trp_inst, 'get_component' ) ) {
					$url_converter = $trp_inst->get_component( 'url_converter' );
				}
			}

			foreach ( $pub_list as $locale ) {
				$code = strtolower( substr( (string) $locale, 0, 2 ) );
				$slug = ! empty( $slugs[ $locale ] ) ? trim( (string) $slugs[ $locale ], '/' ) : $code;
				$home = ( $locale === $def_loc ) ? home_url( '/' ) : home_url( '/' . $slug . '/' );
				$url  = $home;

				if ( is_object( $url_converter ) && method_exists( $url_converter, 'get_url_for_language' ) ) {
					$converted = $url_converter->get_url_for_language( $locale, $curr_url, '' );
					if ( ! empty( $converted ) ) {
						$url = (string) $converted;
					}
				} else {
					$url = self::build_prefixed_url( $curr_url, ( $locale === $def_loc ) ? '' : $slug, array_values( $slugs ) );
				}

				$langs[] = array(
					'code'       => $code,
					'locale'     => (string) $locale,
					'name'       => self::get_native_language_name( $code ),
					'short_code' => strtoupper( substr( $code, 0, 2 ) ),
					'is_rtl'     => self::is_rtl_language( $code ),
					'flag_emoji' => self::get_flag_emoji( $code, (string) $locale ),
					'flag_url'   => '',
					'url'        => esc_url_raw( $url ),
					'home_url'   => esc_url_raw( $home ),
					'is_current' => ( $code === $current ),
				);
			}
		} elseif ( 'weglot' === $provider ) {
			$orig  = function_exists( 'weglot_get_original_language' ) ? strtolower( (string) weglot_get_original_language() ) : self::get_default_language();
			$dests = function_exists( 'weglot_get_destination_languages' ) ? (array) weglot_get_destination_languages() : array();
			$codes = array( $orig );
			foreach ( $dests as $d ) {
				if ( is_array( $d ) && ! empty( $d['language_to'] ) ) {
					$codes[] = strtolower( (string) $d['language_to'] );
				} elseif ( is_string( $d ) && '' !== $d ) {
					$codes[] = strtolower( $d );
				}
			}
			$codes    = array_values( array_unique( array_filter( $codes ) ) );
			$curr_url = self::get_current_url_clean();

			foreach ( $codes as $code ) {
				$home = ( $code === $orig ) ? home_url( '/' ) : home_url( '/' . $code . '/' );
				$url  = self::build_prefixed_url( $curr_url, ( $code === $orig ) ? '' : $code, $codes );
				$langs[] = array(
					'code'       => $code,
					'locale'     => $code,
					'name'       => self::get_native_language_name( $code ),
					'short_code' => strtoupper( substr( $code, 0, 2 ) ),
					'is_rtl'     => self::is_rtl_language( $code ),
					'flag_emoji' => self::get_flag_emoji( $code ),
					'flag_url'   => '',
					'url'        => esc_url_raw( $url ),
					'home_url'   => esc_url_raw( $home ),
					'is_current' => ( $code === $current ),
				);
			}
		} elseif ( 'manual' === $provider ) {
			$settings = class_exists( 'NTV_Core' ) ? NTV_Core::get_settings() : array();
			$p_code   = ! empty( $settings['manual_primary_code'] ) ? strtolower( sanitize_key( $settings['manual_primary_code'] ) ) : 'fa';
			$p_label  = ! empty( $settings['manual_primary_label'] ) ? (string) $settings['manual_primary_label'] : self::get_native_language_name( $p_code );
			$p_rtl    = isset( $settings['manual_primary_dir'] ) ? ( 'rtl' === strtolower( (string) $settings['manual_primary_dir'] ) ) : self::is_rtl_language( $p_code );

			$s_code   = ! empty( $settings['manual_secondary_code'] ) ? strtolower( sanitize_key( $settings['manual_secondary_code'] ) ) : 'en';
			$s_label  = ! empty( $settings['manual_secondary_label'] ) ? (string) $settings['manual_secondary_label'] : self::get_native_language_name( $s_code );
			$s_rtl    = isset( $settings['manual_secondary_dir'] ) ? ( 'rtl' === strtolower( (string) $settings['manual_secondary_dir'] ) ) : self::is_rtl_language( $s_code );
			$s_prefix = ! empty( $settings['manual_secondary_prefix'] ) ? trim( (string) $settings['manual_secondary_prefix'], '/' ) : $s_code;

			$curr_url = self::get_current_url_clean();
			$p_home   = home_url( '/' );
			$s_home   = ( 0 === strpos( (string) ( $settings['manual_secondary_prefix'] ?? '' ), 'http' ) )
				? trailingslashit( (string) $settings['manual_secondary_prefix'] )
				: home_url( '/' . $s_prefix . '/' );

			$p_url = self::build_prefixed_url( $curr_url, '', array( $s_prefix ) );
			$s_url = ( 0 === strpos( (string) ( $settings['manual_secondary_prefix'] ?? '' ), 'http' ) )
				? $s_home
				: self::build_prefixed_url( $curr_url, $s_prefix, array( $s_prefix ) );

			$langs[] = array(
				'code'       => $p_code,
				'locale'     => $p_code,
				'name'       => $p_label,
				'short_code' => strtoupper( substr( $p_code, 0, 2 ) ),
				'is_rtl'     => $p_rtl,
				'flag_emoji' => self::get_flag_emoji( $p_code ),
				'flag_url'   => '',
				'url'        => esc_url_raw( $p_url ),
				'home_url'   => esc_url_raw( $p_home ),
				'is_current' => ( $p_code === $current ),
			);

			if ( $s_code !== $p_code ) {
				$langs[] = array(
					'code'       => $s_code,
					'locale'     => $s_code,
					'name'       => $s_label,
					'short_code' => strtoupper( substr( $s_code, 0, 2 ) ),
					'is_rtl'     => $s_rtl,
					'flag_emoji' => self::get_flag_emoji( $s_code ),
					'flag_url'   => '',
					'url'        => esc_url_raw( $s_url ),
					'home_url'   => esc_url_raw( $s_home ),
					'is_current' => ( $s_code === $current ),
				);
			}
		}

		// Single-language fallback.
		if ( empty( $langs ) ) {
			$locale = function_exists( 'get_locale' ) ? (string) get_locale() : 'fa_IR';
			$code   = strtolower( substr( $locale, 0, 2 ) );
			$home   = home_url( '/' );
			$langs[] = array(
				'code'       => $code,
				'locale'     => $locale,
				'name'       => self::get_native_language_name( $code ),
				'short_code' => strtoupper( substr( $code, 0, 2 ) ),
				'is_rtl'     => self::is_rtl_language( $code ),
				'flag_emoji' => self::get_flag_emoji( $code, $locale ),
				'flag_url'   => '',
				'url'        => esc_url_raw( $home ),
				'home_url'   => esc_url_raw( $home ),
				'is_current' => true,
			);
		}

		return $langs;
	}

	/**
	 * Check whether multiple languages are active on the site.
	 *
	 * @return bool
	 */
	public static function is_multilingual() {
		return count( self::get_languages() ) > 1;
	}

	/**
	 * Retrieve all normalized home paths across active languages (e.g. '/', '/en/', '/fa/').
	 *
	 * Used by NTV_Navbar::is_item_active() to prevent language-prefixed homepages
	 * from falsely matching subpages like /en/shop/.
	 *
	 * @return array<int, string>
	 */
	public static function get_home_paths() {
		$paths = array(
			trailingslashit( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) ?: '/' ),
			'/',
		);

		foreach ( self::get_languages() as $lang ) {
			if ( ! empty( $lang['home_url'] ) ) {
				$hp = (string) wp_parse_url( $lang['home_url'], PHP_URL_PATH );
				if ( '' !== $hp ) {
					$paths[] = trailingslashit( $hp );
				}
			}
			if ( ! empty( $lang['code'] ) ) {
				$paths[] = '/' . trim( (string) $lang['code'], '/' ) . '/';
			}
		}

		return array_values( array_unique( $paths ) );
	}

	/**
	 * Resolve translated URL and title for a given page URL into a target language.
	 *
	 * Powers the Tab 1 "Auto-Sync from Primary Language" feature.
	 *
	 * @param string $url         Original URL in primary language.
	 * @param string $target_lang Target language code (e.g. 'en', 'ar').
	 * @return array{url: string, title: string}
	 */
	public static function get_translated_url( $url, $target_lang ) {
		$url         = trim( (string) $url );
		$target_lang = strtolower( sanitize_key( $target_lang ) );
		$result      = array(
			'url'   => $url,
			'title' => '',
		);

		if ( '' === $url || '' === $target_lang ) {
			return $result;
		}

		$provider = self::detect_provider();

		// Check if URL is the site homepage.
		$norm_url  = trailingslashit( strtok( $url, '?' ) );
		$norm_home = trailingslashit( home_url( '/' ) );
		if ( $norm_url === $norm_home ) {
			foreach ( self::get_languages() as $lang ) {
				if ( $lang['code'] === $target_lang && ! empty( $lang['home_url'] ) ) {
					$result['url'] = $lang['home_url'];
					return $result;
				}
			}
		}

		// Resolve WordPress post/page ID from URL.
		$post_id = function_exists( 'url_to_postid' ) ? (int) url_to_postid( $url ) : 0;

		if ( $post_id > 0 ) {
			$post_type = get_post_type( $post_id ) ?: 'page';

			if ( 'wpml' === $provider ) {
				$translated_id = (int) apply_filters( 'wpml_object_id', $post_id, $post_type, true, $target_lang );
				if ( $translated_id > 0 ) {
					$permalink = get_permalink( $translated_id );
					if ( $permalink ) {
						$result['url']   = (string) $permalink;
						$result['title'] = (string) get_the_title( $translated_id );
						return $result;
					}
				}
			} elseif ( 'polylang' === $provider && function_exists( 'pll_get_post' ) ) {
				$translated_id = (int) pll_get_post( $post_id, $target_lang );
				if ( $translated_id > 0 ) {
					$permalink = get_permalink( $translated_id );
					if ( $permalink ) {
						$result['url']   = (string) $permalink;
						$result['title'] = (string) get_the_title( $translated_id );
						return $result;
					}
				}
			}
		}

		// Fallback for TranslatePress / Weglot / Manual prefix mode.
		$all_prefixes = array();
		$target_pref  = '';
		$default_lang = self::get_default_language();
		foreach ( self::get_languages() as $lang ) {
			$hp   = trim( (string) wp_parse_url( $lang['home_url'], PHP_URL_PATH ), '/' );
			$root = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
			if ( '' !== $root && 0 === strpos( $hp, $root ) ) {
				$hp = trim( substr( $hp, strlen( $root ) ), '/' );
			}
			if ( '' !== $hp ) {
				$all_prefixes[] = $hp;
				if ( $lang['code'] === $target_lang ) {
					$target_pref = $hp;
				}
			}
		}

		if ( $target_lang === $default_lang ) {
			$result['url'] = self::build_prefixed_url( $url, '', $all_prefixes );
		} elseif ( '' !== $target_pref ) {
			$result['url'] = self::build_prefixed_url( $url, $target_pref, $all_prefixes );
		}

		return $result;
	}

	/**
	 * Build a clean current request URL for language switching.
	 *
	 * @return string
	 */
	private static function get_current_url_clean() {
		if ( is_admin() ) {
			return home_url( '/' );
		}
		if ( class_exists( 'NTV_Navbar' ) && method_exists( 'NTV_Navbar', 'get_current_request_url' ) ) {
			return NTV_Navbar::get_current_request_url();
		}
		$req_uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		return home_url( $req_uri );
	}

	/**
	 * Swap or add a language path prefix (e.g. 'en') cleanly on a same-site URL.
	 *
	 * @param string             $url           Source URL.
	 * @param string             $target_prefix Target path prefix (empty string for default language root).
	 * @param array<int, string> $known_prefixes Known language prefixes to strip first.
	 * @return string
	 */
	private static function build_prefixed_url( $url, $target_prefix, array $known_prefixes = array() ) {
		$parsed = wp_parse_url( $url );
		if ( ! is_array( $parsed ) ) {
			return '' !== $target_prefix ? home_url( '/' . trim( $target_prefix, '/' ) . '/' ) : home_url( '/' );
		}

		$home_path = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
		$path      = isset( $parsed['path'] ) ? trim( (string) $parsed['path'], '/' ) : '';

		if ( '' !== $home_path && 0 === strpos( $path, $home_path ) ) {
			$path = trim( substr( $path, strlen( $home_path ) ), '/' );
		}

		// Strip any known existing language prefix from the start of the relative path.
		foreach ( $known_prefixes as $pref ) {
			$pref = trim( (string) $pref, '/' );
			if ( '' === $pref ) {
				continue;
			}
			if ( $path === $pref ) {
				$path = '';
				break;
			}
			if ( 0 === strpos( $path, $pref . '/' ) ) {
				$path = substr( $path, strlen( $pref ) + 1 );
				break;
			}
		}

		$new_rel = '';
		$target  = trim( (string) $target_prefix, '/' );
		if ( '' !== $target ) {
			$new_rel .= $target . '/';
		}
		if ( '' !== $path ) {
			$new_rel .= ltrim( $path, '/' );
		}

		$final = home_url( '/' . $new_rel );
		if ( '' === $path || '/' === substr( (string) ( $parsed['path'] ?? '' ), -1 ) ) {
			$final = trailingslashit( $final );
		}
		if ( ! empty( $parsed['query'] ) ) {
			$final .= '?' . $parsed['query'];
		}

		return $final;
	}
}
