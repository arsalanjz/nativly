<?php
/**
 * System Diagnostics, Cache Compatibility & Environment Health Checks
 *
 * @package Nativly
 * @author  Arsalan Jabarzare
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class NTV_Diagnostics
 *
 * Provides real-time compatibility checks, automated LiteSpeed/WP Rocket cache exclusions,
 * and detailed system health reporting for PWA and glassmorphic navbar operations.
 */
class NTV_Diagnostics {

	/**
	 * Singleton instance.
	 *
	 * @var NTV_Diagnostics|null
	 */
	private static $instance = null;

	/**
	 * Retrieve singleton instance.
	 *
	 * @return NTV_Diagnostics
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
		$this->init_cache_exclusions();
	}

	/**
	 * Register programmatic exclusions for third-party caching and optimization plugins.
	 *
	 * Prevents LiteSpeed, WP Rocket, and Autoptimize from delaying, minifying, or breaking
	 * the instant rendering of Nativly navbar scripts, inline CSS, and PWA Service Workers.
	 *
	 * @return void
	 */
	private function init_cache_exclusions() {
		// LiteSpeed Cache: JS Delay, Defer, and Optimize Exclusions.
		add_filter( 'litespeed_optm_js_delay_exc', array( $this, 'exclude_litespeed_js' ) );
		add_filter( 'litespeed_optm_js_defer_exc', array( $this, 'exclude_litespeed_js' ) );
		add_filter( 'litespeed_optimize_js_excludes', array( $this, 'exclude_litespeed_js' ) );

		// LiteSpeed Cache: CSS and Unique CSS (UCSS) Exclusions.
		add_filter( 'litespeed_optm_css_exc', array( $this, 'exclude_litespeed_css' ) );
		add_filter( 'litespeed_optm_ucss_exc', array( $this, 'exclude_litespeed_ucss' ) );

		// LiteSpeed Cache: Guest Mode JS Optimization Exclusion.
		add_filter( 'litespeed_optm_gm_js_exc', array( $this, 'exclude_litespeed_js' ) );

		// WP Rocket: JS Defer & Delay Exclusions.
		add_filter( 'rocket_exclude_js', array( $this, 'exclude_rocket_js' ) );
		add_filter( 'rocket_cache_reject_uri', array( $this, 'exclude_rocket_uris' ) );

		// Autoptimize: JS Exclusions.
		add_filter( 'autoptimize_filter_js_exclude', array( $this, 'exclude_autoptimize_js' ) );

		// Perfmatters: RUCSS & JS Delay/Defer Exclusions.
		add_filter( 'perfmatters_rucss_excluded_stylesheets', array( $this, 'exclude_perfmatters_css' ) );
		add_filter( 'perfmatters_rucss_excluded_selectors', array( $this, 'exclude_perfmatters_selectors' ) );
		add_filter( 'perfmatters_delay_js_exclusions', array( $this, 'exclude_perfmatters_js' ) );
		add_filter( 'perfmatters_defer_js_exclusions', array( $this, 'exclude_perfmatters_js' ) );
	}

	/**
	 * Exclude Nativly scripts and handlers from LiteSpeed optimization.
	 *
	 * @param array<int,string>|mixed $excludes Existing exclusions.
	 * @return array<int,string> Modified exclusions.
	 */
	public function exclude_litespeed_js( $excludes ) {
		$excludes = is_array( $excludes ) ? $excludes : array();
		$nativly_items = array(
			'ntv-frontend',
			'ntv-install-prompt',
			'ntvFrontendData',
			'ntv_sw',
			'ntv-sw.js',
			'ntv-manifest.json',
			'ntv-critical-inline-css',
		);
		return array_values( array_unique( array_merge( $excludes, $nativly_items ) ) );
	}

	/**
	 * Exclude Nativly stylesheets and critical inline CSS from LiteSpeed CSS combine/delay.
	 *
	 * @param array<int,string>|mixed $excludes Existing exclusions.
	 * @return array<int,string> Modified exclusions.
	 */
	public function exclude_litespeed_css( $excludes ) {
		$excludes = is_array( $excludes ) ? $excludes : array();
		$nativly_items = array(
			'ntv-frontend',
			'ntv-critical-inline-css',
			'ntv-theme-header-hiding',
			'assets/css/ntv-frontend.css',
		);
		return array_values( array_unique( array_merge( $excludes, $nativly_items ) ) );
	}

	/**
	 * Exclude Nativly selectors from LiteSpeed UCSS (Unique CSS generation).
	 *
	 * @param array<int,string>|mixed $excludes Existing exclusions.
	 * @return array<int,string> Modified exclusions.
	 */
	public function exclude_litespeed_ucss( $excludes ) {
		$excludes = is_array( $excludes ) ? $excludes : array();
		$nativly_selectors = array(
			'.ntv-glass-nav-container',
			'.ntv-glass-nav',
			'.ntv-nav-item',
			'.ntv-nav-link',
			'.is-loading',
			'#ntv-top-loader',
			'.ntv-bubble-popover',
			'.ntv-bubble-grid',
			'.ntv-bubble-item',
			'#ntv-navbar-root',
		);
		return array_values( array_unique( array_merge( $excludes, $nativly_selectors ) ) );
	}

	/**
	 * Exclude Nativly JS files from WP Rocket delay / defer.
	 *
	 * @param array<int,string>|mixed $excludes Existing exclusions.
	 * @return array<int,string> Modified exclusions.
	 */
	public function exclude_rocket_js( $excludes ) {
		$excludes = is_array( $excludes ) ? $excludes : array();
		$excludes[] = 'assets/js/ntv-frontend.js';
		$excludes[] = 'assets/js/ntv-install-prompt.js';
		return array_values( array_unique( $excludes ) );
	}

	/**
	 * Exclude Nativly PWA virtual endpoints from WP Rocket caching.
	 *
	 * @param array<int,string>|mixed $uris Excluded URIs.
	 * @return array<int,string> Modified URIs.
	 */
	public function exclude_rocket_uris( $uris ) {
		$uris = is_array( $uris ) ? $uris : array();
		$uris[] = '/ntv-sw.js';
		$uris[] = '/ntv-manifest.json';
		return array_values( array_unique( $uris ) );
	}

	/**
	 * Exclude Nativly JS from Autoptimize aggregation.
	 *
	 * @param string $exclude_string Comma-separated list.
	 * @return string Modified list.
	 */
	public function exclude_autoptimize_js( $exclude_string ) {
		return $exclude_string . ', ntv-frontend.js, ntv-install-prompt.js';
	}

	/**
	 * Exclude Nativly stylesheets from Perfmatters Remove Unused CSS (RUCSS).
	 *
	 * @param array<int,string>|mixed $excludes Existing exclusions.
	 * @return array<int,string> Modified exclusions.
	 */
	public function exclude_perfmatters_css( $excludes ) {
		$excludes   = is_array( $excludes ) ? $excludes : array();
		$excludes[] = 'ntv-frontend.css';
		$excludes[] = 'assets/css/ntv-frontend.css';
		return array_values( array_unique( $excludes ) );
	}

	/**
	 * Exclude Nativly selectors from Perfmatters RUCSS removal.
	 *
	 * @param array<int,string>|mixed $selectors Existing selectors.
	 * @return array<int,string> Modified selectors.
	 */
	public function exclude_perfmatters_selectors( $selectors ) {
		$selectors = is_array( $selectors ) ? $selectors : array();
		$nativly_selectors = array(
			'.ntv-glass-nav-container',
			'#ntv-glass-navbar',
			'.ntv-nav-list',
			'.ntv-nav-item',
			'.ntv-nav-link',
			'.is-loading',
			'#ntv-top-loader',
			'.ntv-glass-bubble-popover',
			'.ntv-bubble-popover',
			'.ntv-cart-badge',
			'#ntv-navbar-root',
		);
		return array_values( array_unique( array_merge( $selectors, $nativly_selectors ) ) );
	}

	/**
	 * Exclude Nativly scripts from Perfmatters Delay & Defer JS.
	 *
	 * @param array<int,string>|mixed $excludes Existing exclusions.
	 * @return array<int,string> Modified exclusions.
	 */
	public function exclude_perfmatters_js( $excludes ) {
		$excludes = is_array( $excludes ) ? $excludes : array();
		$items    = array(
			'ntv-frontend.js',
			'ntv-install-prompt.js',
			'ntvFrontendData',
		);
		return array_values( array_unique( array_merge( $excludes, $items ) ) );
	}

	/**
	 * Reliable helper to check if Elementor is active.
	 *
	 * @return bool
	 */
	public static function is_elementor_active() {
		return defined( 'ELEMENTOR_VERSION' ) || did_action( 'elementor/loaded' ) || class_exists( '\Elementor\Plugin' );
	}

	/**
	 * Reliable helper to check if Elementor Pro is active.
	 *
	 * @return bool
	 */
	public static function is_elementor_pro_active() {
		return defined( 'ELEMENTOR_PRO_VERSION' ) || did_action( 'elementor_pro/init' ) || class_exists( '\ElementorPro\Plugin' );
	}

	/**
	 * Detect active WordPress Theme and Page Builder stack.
	 *
	 * @return array{theme_label: string, builder_label: string, has_elementor: bool, has_elementor_pro: bool, kit_id: int}
	 */
	public static function get_theme_and_builder_info() {
		$theme        = wp_get_theme();
		$theme_name   = (string) $theme->get( 'Name' );
		$theme_ver    = (string) $theme->get( 'Version' );
		$parent_theme = $theme->parent();

		$theme_label = trim( $theme_name . ( $theme_ver ? ' v' . $theme_ver : '' ) );
		if ( $parent_theme instanceof \WP_Theme ) {
			$theme_label .= ' (' . sprintf(
				/* translators: %s: Parent theme name */
				__( 'پوسته فرزند %s', 'nativly' ),
				(string) $parent_theme->get( 'Name' )
			) . ')';
		}

		$has_elementor     = self::is_elementor_active();
		$has_elementor_pro = self::is_elementor_pro_active();
		$has_ehf           = defined( 'HFE_VER' ) || class_exists( 'Header_Footer_Elementor' ) || function_exists( 'hfe_header_enabled' );
		$kit_id            = $has_elementor ? (int) get_option( 'elementor_active_kit', 0 ) : 0;

		$builders = array();
		if ( $has_elementor_pro ) {
			$pro_ver    = defined( 'ELEMENTOR_PRO_VERSION' ) ? ' v' . ELEMENTOR_PRO_VERSION : '';
			$builders[] = 'Elementor Pro' . $pro_ver;
		} elseif ( $has_elementor ) {
			$el_ver     = defined( 'ELEMENTOR_VERSION' ) ? ' v' . ELEMENTOR_VERSION : '';
			$builders[] = 'Elementor' . $el_ver;
		}

		if ( $has_ehf ) {
			$builders[] = 'Elementor Header & Footer Builder';
		}
		if ( defined( 'KADENCE_BLOCKS_VERSION' ) ) {
			$builders[] = 'Kadence Blocks';
		}
		if ( defined( 'BRICKS_VERSION' ) || 'bricks' === strtolower( (string) $theme->get_template() ) ) {
			$builders[] = 'Bricks Builder';
		}
		if ( defined( 'ET_BUILDER_VERSION' ) || 'divi' === strtolower( (string) $theme->get_template() ) ) {
			$builders[] = 'Divi Builder';
		}
		if ( defined( 'WPB_VC_VERSION' ) ) {
			$builders[] = 'WPBakery';
		}
		if ( class_exists( 'FLBuilderLoader' ) ) {
			$builders[] = 'Beaver Builder';
		}

		if ( empty( $builders ) ) {
			$builders[] = 'Gutenberg';
		}

		return array(
			'theme_name'        => $theme_name,
			'theme_label'       => $theme_label,
			'builder_label'     => implode( ' + ', $builders ),
			'has_elementor'     => $has_elementor,
			'has_elementor_pro' => $has_elementor_pro,
			'has_ehf'           => $has_ehf,
			'kit_id'            => $kit_id,
		);
	}

	/**
	 * Run comprehensive environment health checks.
	 *
	 * @return array<string,array<string,string>> Diagnostic results keyed by slug.
	 */
	public static function get_diagnostics_data() {
		$results = array();

		// 1. SSL / HTTPS Security.
		$is_ssl = is_ssl();
		$results['ssl'] = array(
			'status'  => $is_ssl ? 'ok' : 'error',
			'title'   => __( 'پروتکل امنیتی SSL / HTTPS', 'nativly' ),
			'message' => $is_ssl
				? __( 'گواهی امنیتی SSL در سایت شما فعال و معتبر است.', 'nativly' )
				: __( 'سایت از پروتکل ناامن HTTP استفاده می‌کند. قابلیت‌های PWA و Service Worker طبق استانداردهای وب به HTTPS نیاز دارند.', 'nativly' ),
			'detail'  => $is_ssl ? __( 'فعال و ایمن', 'nativly' ) : __( 'خطای بحرانی: فاقد SSL', 'nativly' ),
			'help'    => __( 'سرویس‌ورکرها به دلایل امنیتی فقط روی دامنه دارای HTTPS (یا localhost) رجیستر می‌شوند. لطفاً از فعال بودن SSL روی دامنه خود اطمینان حاصل کنید.', 'nativly' ),
		);

		// 2. PWA Rewrite Endpoints.
		$rules        = get_option( 'rewrite_rules', array() );
		$has_manifest = is_array( $rules ) && ( isset( $rules['^ntv-manifest\.json$'] ) || isset( $rules['ntv-manifest\.json$'] ) );
		$has_sw       = is_array( $rules ) && ( isset( $rules['^ntv-sw\.js$'] ) || isset( $rules['ntv-sw\.js$'] ) );
		$endpoints_ok = ( $has_manifest && $has_sw );

		$results['endpoints'] = array(
			'status'  => $endpoints_ok ? 'ok' : 'warning',
			'title'   => __( 'مسیرهای بازنویسی PWA (Manifest & Service Worker)', 'nativly' ),
			'message' => $endpoints_ok
				? __( 'مسیرهای بازنویسی وردپرس برای مانیفست و سرویس‌ورکر به درستی ثبت شده‌اند.', 'nativly' )
				: __( 'مسیرهای بازنویسی شناسایی نشدند. ممکن است نیاز باشد یک‌بار پیوندهای یکتا را ذخیره کنید.', 'nativly' ),
			'detail'  => $endpoints_ok ? __( 'مسیرها آماده', 'nativly' ) : __( 'نیاز به بازنشانی پیوند یکتا', 'nativly' ),
			'help'    => __( 'فایل‌های مانیفست و سرویس‌ورکر به صورت مجازی در آدرس‌های /ntv-manifest.json و /ntv-sw.js در دسترس هستند.', 'nativly' ),
		);

		// 3. Image Library (GD / Imagick).
		$has_gd_or_imagick = wp_image_editor_supports( array( 'mime_type' => 'image/png' ) );
		$results['image_lib'] = array(
			'status'  => $has_gd_or_imagick ? 'ok' : 'warning',
			'title'   => __( 'کتابخانه پردازش تصویر سرور (GD / Imagick)', 'nativly' ),
			'message' => $has_gd_or_imagick
				? __( 'موتور ویرایشگر تصویر فعال است و تولید خودکار آیکون‌های اپلیکیشن پشتیبانی می‌شود.', 'nativly' )
				: __( 'هیچ‌یک از ماژول‌های GD یا Imagick روی سرور PHP فعال نیست. آیکون‌های سفارشی ممکن است ریسایز نشوند.', 'nativly' ),
			'detail'  => $has_gd_or_imagick ? __( 'پشتیبانی کامل', 'nativly' ) : __( 'هشدار: ماژول ناموجود', 'nativly' ),
			'help'    => __( 'برای تغییر خودکار سایز آیکون ۵۱۲×۵۱۲ به ۱۹۲×۱۹۲ و ۱۸۰×۱۸۰، ماژول PHP GD یا Imagick در هاست پیشنهاد می‌شود.', 'nativly' ),
		);

		// 4. PWA Conflicts Detector.
		$active_plugins    = (array) get_option( 'active_plugins', array() );
		$potential_conflicts = array(
			'super-progressive-web-apps/superpwa.php' => 'Super Progressive Web Apps',
			'pwa-for-wp/pwa-for-wp.php'               => 'PWA for WP & AMP',
			'pwa/pwa.php'                             => 'WordPress PWA',
			'onesignal-free-web-push-notifications/onesignal.php' => 'OneSignal Push Notifications',
		);
		$detected_conflicts = array();
		foreach ( $potential_conflicts as $plugin_file => $plugin_name ) {
			if ( in_array( $plugin_file, $active_plugins, true ) ) {
				$detected_conflicts[] = $plugin_name;
			}
		}

		$has_conflicts = ! empty( $detected_conflicts );
		$results['conflicts'] = array(
			'status'  => $has_conflicts ? 'warning' : 'ok',
			'title'   => __( 'تداخل با سایر افزونه‌های PWA', 'nativly' ),
			'message' => $has_conflicts
				? sprintf(
					/* translators: %s: Comma-separated list of conflicting plugins */
					__( 'افزونه‌های زیر ممکن است Service Worker موازی اجرا کنند: %s', 'nativly' ),
					implode( ', ', $detected_conflicts )
				)
				: __( 'هیچ تداخلی با سایر افزونه‌های Service Worker یا PWA شناسایی نشد.', 'nativly' ),
			'detail'  => $has_conflicts ? __( 'تداخل بالقوه', 'nativly' ) : __( 'بدون تداخل', 'nativly' ),
			'help'    => __( 'اجرای هم‌زمان دو Service Worker متفاوت ممکن است باعث اختلال در کش یا نصب اپلیکیشن شود.', 'nativly' ),
		);

		// 5. Active Theme & Page Builder Compatibility (Elementor / Elementor Pro / Kadence / Gutenberg).
		$env_info      = self::get_theme_and_builder_info();
		$builder_badge = $env_info['theme_name'] . ' | ' . $env_info['builder_label'];
		if ( $env_info['has_elementor'] ) {
			$kit_note = $env_info['kit_id'] > 0
				? sprintf(
					/* translators: %d: Elementor Active Kit ID */
					__( 'کیت سراسری المنتور (Kit #%d) شناسایی شد و استخراج خودکار پالت ۴ رنگ و مخفی‌سازی هدر موبایل کاملاً فعال است.', 'nativly' ),
					$env_info['kit_id']
				)
				: __( 'صفحه‌ساز المنتور شناسایی شد و حالت محافظت از ویرایشگر و مخفی‌سازی هدر موبایل فعال است.', 'nativly' );

			$builder_msg = sprintf(
				/* translators: 1: Active theme label, 2: Active page builder label, 3: Elementor kit compatibility note */
				__( 'قالب فعال: %1$s — صفحه‌ساز: %2$s. %3$s', 'nativly' ),
				$env_info['theme_label'],
				$env_info['builder_label'],
				$kit_note
			);
		} else {
			$builder_msg = sprintf(
				/* translators: 1: Active theme label, 2: Active page builder label */
				__( 'قالب فعال: %1$s — صفحه‌ساز: %2$s. هماهنگی خودکار پالت رنگ، مخفی‌سازی هدر موبایل و استثنای محیط ویرایشگر فعال است.', 'nativly' ),
				$env_info['theme_label'],
				$env_info['builder_label']
			);
		}

		$results['theme_builder'] = array(
			'status'  => 'ok',
			'title'   => __( 'سازگاری قالب و صفحه‌ساز فعال (Theme & Page Builder)', 'nativly' ),
			'message' => $builder_msg,
			'detail'  => $builder_badge,
			'help'    => __( 'ناتیولی به طور خودکار با Elementor، Elementor Pro، Kadence، Astra، WoodMart و Gutenberg هماهنگ می‌شود، رنگ‌های Global Kit را می‌خواند و در محیط ویرایشگر صفحه‌سازها غیرفعال می‌ماند تا تداخلی ایجاد نشود.', 'nativly' ),
		);

		// 6. WooCommerce Detection.
		$has_wc = class_exists( 'WooCommerce' );
		$results['woocommerce'] = array(
			'status'  => 'ok',
			'title'   => __( 'فروشگاه‌ساز ووکامرس (WooCommerce)', 'nativly' ),
			'message' => $has_wc
				? __( 'ووکامرس فعال است. ویژگی‌های هماهنگ با سبد خرید و نشانگر تعداد اقلام به صورت زنده کار می‌کنند.', 'nativly' )
				: __( 'ووکامرس فعال نیست. قابلیت‌های عمومی نوبار و PWA برای سایت‌های وبلاگی و شرکتی فعال هستند.', 'nativly' ),
			'detail'  => $has_wc ? __( 'فعال و هماهنگ', 'nativly' ) : __( 'اختیاری - غیرفعال', 'nativly' ),
			'help'    => __( 'ناتیولی کاملاً با ووکامرس هماهنگ است و نشانگر تعداد آیتم‌های سبد خرید را روی آیکون نوبار بدون رفرش صفحه نشان می‌دهد.', 'nativly' ),
		);

		// 7. LiteSpeed & Cache Compatibility.
		$has_litespeed = defined( 'LSCWP_V' );
		$has_rocket    = defined( 'WP_ROCKET_VERSION' );
		$cache_name    = $has_litespeed ? 'LiteSpeed Cache' : ( $has_rocket ? 'WP Rocket' : __( 'کش سرور / افزونه متفرقه', 'nativly' ) );

		$results['cache'] = array(
			'status'  => 'ok',
			'title'   => sprintf(
				/* translators: %s: Cache system name */
				__( 'سازگاری کش (%s)', 'nativly' ),
				$cache_name
			),
			'message' => __( 'قوانین خودکار استثنای اسکریپت‌ها، استایل‌های بحرانی درون‌خطی و آدرس‌های Service Worker اعمال شده‌اند.', 'nativly' ),
			'detail'  => __( 'استثنائات خودکار فعال', 'nativly' ),
			'help'    => __( 'ناتیولی به طور خودکار هوک‌های پاک‌سازی کش و فیلترهای تاخیر اسکریپت را به افزونه‌های کش معروف تزریق می‌کند تا رندر نوبار آنی و بدون تاخیر باشد.', 'nativly' ),
		);

		// 8. Multilingual / i18n Status (Phase 20 - v3.0.0).
		$i18n_provider = class_exists( 'NTV_I18n' ) ? NTV_I18n::detect_provider() : 'none';
		$i18n_label    = class_exists( 'NTV_I18n' ) ? NTV_I18n::get_provider_label( $i18n_provider ) : __( 'تک‌زبانه (Single Language)', 'nativly' );
		$i18n_langs    = class_exists( 'NTV_I18n' ) ? NTV_I18n::get_languages() : array();
		$lang_codes    = array();
		foreach ( $i18n_langs as $lg ) {
			if ( ! empty( $lg['short_code'] ) ) {
				$lang_codes[] = $lg['short_code'];
			}
		}
		$lang_codes_str = ! empty( $lang_codes ) ? implode( ' / ', $lang_codes ) : strtoupper( substr( get_locale(), 0, 2 ) );

		$results['multilingual'] = array(
			'status'  => 'ok',
			'title'   => __( 'وضعیت چندزبانه‌سازی (Multilingual / i18n)', 'nativly' ),
			'message' => ( count( $i18n_langs ) > 1 )
				? sprintf(
					/* translators: 1: Detected multilingual provider, 2: Active language codes */
					__( 'موتور چندزبانه فعال: %1$s — زبان‌های شناسایی‌شده: %2$s. تغییر جهت خودکار RTL/LTR، منوی مجزا به ازای هر زبان و سوییچر تغییر زبان آماده استفاده است.', 'nativly' ),
					$i18n_label,
					$lang_codes_str
				)
				: sprintf(
					/* translators: %s: Active language code */
					__( 'سایت در حالت تک‌زبانه (%s) قرار دارد. در صورت نصب WPML، Polylang، TranslatePress، Weglot یا فعال‌سازی حالت دوزبانه دستی در تب اول، قابلیت‌های چندزبانه به صورت خودکار فعال می‌شوند.', 'nativly' ),
					$lang_codes_str
				),
			'detail'  => $i18n_label . ' (' . $lang_codes_str . ')',
			'help'    => __( 'ناتیولی به طور خودکار افزونه‌های WPML، Polylang، TranslatePress و Weglot را شناسایی می‌کند و همچنین حالت دوزبانه دستی بدون نیاز به افزونه جانبی را پشتیبانی می‌نماید.', 'nativly' ),
		);

		return $results;
	}

	/**
	 * Build plain text system diagnostic report for support copy/paste.
	 *
	 * @return string Formatted plain text report.
	 */
	public static function generate_system_report() {
		global $wp_version;

		$env_info = self::get_theme_and_builder_info();
		$report   = "### Nativly System & Diagnostics Report ###\n";
		$report  .= 'Generated: ' . gmdate( 'Y-m-d H:i:s' ) . " UTC\n";
		$report  .= 'Plugin Version: ' . NTV_VERSION . "\n";
		$report  .= 'WordPress Version: ' . $wp_version . "\n";
		$report  .= 'PHP Version: ' . PHP_VERSION . "\n";
		$report  .= 'Web Server: ' . ( isset( $_SERVER['SERVER_SOFTWARE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) : 'Unknown' ) . "\n";
		$report  .= 'Site URL: ' . home_url( '/' ) . "\n";
		$report  .= 'SSL Active: ' . ( is_ssl() ? 'Yes' : 'No' ) . "\n";
		$report  .= 'Active Theme: ' . $env_info['theme_label'] . "\n";
		$report  .= 'Page Builder: ' . $env_info['builder_label'] . "\n";
		$report  .= 'Elementor Active: ' . ( $env_info['has_elementor'] ? 'Yes' . ( defined( 'ELEMENTOR_VERSION' ) ? ' (v' . ELEMENTOR_VERSION . ')' : '' ) : 'No' ) . "\n";
		$report  .= 'Elementor Pro Active: ' . ( $env_info['has_elementor_pro'] ? 'Yes' . ( defined( 'ELEMENTOR_PRO_VERSION' ) ? ' (v' . ELEMENTOR_PRO_VERSION . ')' : '' ) : 'No' ) . "\n";
		if ( $env_info['has_elementor'] ) {
			$report .= 'Elementor Active Kit ID: ' . ( $env_info['kit_id'] > 0 ? (string) $env_info['kit_id'] : 'None' ) . "\n";
		}
		$report  .= 'WooCommerce Active: ' . ( class_exists( 'WooCommerce' ) ? 'Yes' : 'No' ) . "\n";
		$report  .= 'LiteSpeed Active: ' . ( defined( 'LSCWP_V' ) ? 'Yes (v' . LSCWP_V . ')' : 'No' ) . "\n";
		$report  .= 'WP Rocket Active: ' . ( defined( 'WP_ROCKET_VERSION' ) ? 'Yes (v' . WP_ROCKET_VERSION . ')' : 'No' ) . "\n";
		$report  .= 'Cache Version: ntv-v' . get_option( 'ntv_cache_version', 1 ) . "\n";
		if ( class_exists( 'NTV_I18n' ) ) {
			$i18n_provider_r = NTV_I18n::detect_provider();
			$i18n_codes_r    = array_map(
				function ( $l ) {
					return $l['short_code'] ?? '';
				},
				NTV_I18n::get_languages()
			);
			$report .= 'Multilingual Provider: ' . $i18n_provider_r . ' (' . implode( ', ', array_filter( $i18n_codes_r ) ) . ")\n";
		}

		$settings = NTV_Core::get_settings();
		$report  .= "\n--- Configuration Summary ---\n";
		$report  .= 'Menu Source: ' . ( $settings['menu_source'] ?? 'custom' ) . "\n";
		$report  .= 'Preset Style: ' . ( $settings['preset_style'] ?? 'frosted_dark' ) . "\n";
		$report  .= 'Font Mode: ' . ( $settings['font_mode'] ?? 'site' ) . "\n";
		$report  .= 'Navbar Width Mode: ' . ( $settings['navbar_width_mode'] ?? 'auto' ) . "\n";
		$report  .= 'Glass Blur: ' . ( $settings['glass_blur'] ?? 50 ) . ( $settings['blur_unit'] ?? '%' ) . "\n";
		$report  .= 'Navbar Radius: ' . ( $settings['border_radius'] ?? 100 ) . ( $settings['radius_unit'] ?? '%' ) . "\n";
		$report  .= 'Active Pill Radius: ' . ( $settings['pill_border_radius'] ?? 100 ) . ( $settings['pill_radius_unit'] ?? '%' ) . "\n";
		$report  .= 'Bottom Offset: ' . ( $settings['mobile_bottom_offset'] ?? 25 ) . ( $settings['bottom_offset_unit'] ?? '%' ) . "\n";
		$report  .= 'Desktop Position: ' . ( $settings['desktop_position'] ?? 'hidden' ) . "\n";
		$report  .= 'Enable PWA: ' . ( ! empty( $settings['enable_pwa'] ) ? 'Yes' : 'No' ) . "\n";
		$report  .= 'Enable Install Prompt: ' . ( ! empty( $settings['enable_install_prompt'] ) ? 'Yes' : 'No' ) . "\n";
		$report  .= 'Hide Mobile Header: ' . ( ( ! empty( $settings['hide_theme_header'] ) || ! empty( $settings['hide_mobile_header'] ) ) ? 'Yes' : 'No' ) . "\n";
		$report  .= 'Hide Cart for Guests: ' . ( ! empty( $settings['hide_cart_for_guests'] ) ? 'Yes' : 'No' ) . "\n";

		return $report;
	}

	/**
	 * Render Tab 6 content in the admin settings screen.
	 *
	 * Uses polished .ntv-diag-card markup with green/blue/amber badges, Dashicons,
	 * collapsible help boxes, and one-click debug report copying.
	 *
	 * @return void
	 */
	public static function render_tab_content() {
		$checks = self::get_diagnostics_data();
		$report = self::generate_system_report();
		?>
		<div class="ntv-card">
			<h3 class="ntv-card-title"><?php esc_html_e( 'وضعیت سلامت و سازگاری سیستم (Health Checks)', 'nativly' ); ?></h3>
			<p class="ntv-card-subtitle"><?php esc_html_e( 'بررسی خودکار وضعیت امنیت، کش، سازگاری افزونه‌ها و پیش‌نیازهای PWA در هاست و سایت شما:', 'nativly' ); ?></p>

			<div class="ntv-diag-grid">
				<?php foreach ( $checks as $slug => $data ) :
					$status_class = 'ntv-status-' . sanitize_html_class( $data['status'] );
					$icon_name    = 'yes-alt';
					if ( 'warning' === $data['status'] ) {
						$icon_name = 'warning';
					} elseif ( 'error' === $data['status'] ) {
						$icon_name = 'dismiss';
					}
					?>
					<div class="ntv-diag-card <?php echo esc_attr( $status_class ); ?>">
						<div class="ntv-diag-icon">
							<span class="dashicons dashicons-<?php echo esc_attr( $icon_name ); ?>"></span>
						</div>
						<div class="ntv-diag-content">
							<div class="ntv-diag-header">
								<h4 class="ntv-diag-title"><?php echo esc_html( $data['title'] ); ?></h4>
								<span class="ntv-diag-badge"><?php echo esc_html( $data['detail'] ); ?></span>
							</div>
							<p class="ntv-diag-message"><?php echo esc_html( $data['message'] ); ?></p>
							<?php if ( ! empty( $data['help'] ) ) : ?>
								<div class="ntv-diag-help-box">
									<span class="dashicons dashicons-info"></span>
									<span><?php echo wp_kses_post( $data['help'] ); ?></span>
								</div>
							<?php endif; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>

		<!-- Direct Endpoints Test Box -->
		<div class="ntv-card ntv-mt-4">
			<h3 class="ntv-card-title"><?php esc_html_e( 'آدرس‌های مجازی Service Worker و Web Manifest', 'nativly' ); ?></h3>
			<p class="ntv-card-subtitle"><?php esc_html_e( 'می‌توانید برای اطمینان از دسترسی مستقیم مرورگر و عدم تداخل کش سرور، پیوندهای زیر را باز کنید:', 'nativly' ); ?></p>
			<div class="ntv-grid-2">
				<div class="ntv-endpoint-item">
					<strong>Manifest JSON:</strong>
					<a href="<?php echo esc_url( home_url( '/ntv-manifest.json' ) ); ?>" target="_blank" rel="noopener noreferrer" class="ntv-endpoint-link">
						<code>/ntv-manifest.json</code> <span class="dashicons dashicons-external"></span>
					</a>
				</div>
				<div class="ntv-endpoint-item">
					<strong>Service Worker JS:</strong>
					<a href="<?php echo esc_url( home_url( '/ntv-sw.js' ) ); ?>" target="_blank" rel="noopener noreferrer" class="ntv-endpoint-link">
						<code>/ntv-sw.js</code> <span class="dashicons dashicons-external"></span>
					</a>
				</div>
			</div>
		</div>

		<!-- System Diagnostics Report Box -->
		<div class="ntv-card ntv-mt-4">
			<h3 class="ntv-card-title"><?php esc_html_e( 'گزارش سیستم و پشتیبانی (System Report)', 'nativly' ); ?></h3>
			<p class="ntv-card-subtitle"><?php esc_html_e( 'در صورت برخورد با هرگونه مشکل، گزارش زیر را کپی کرده و برای تیم پشتیبانی ارسال فرمایید:', 'nativly' ); ?></p>
			<div class="ntv-report-wrap">
				<pre id="ntv-diagnostics-report" class="ntv-system-report-box"><?php echo esc_html( $report ); ?></pre>
				<button type="button" id="ntv-copy-diagnostics-btn" class="button button-secondary ntv-mt-2">
					<span class="dashicons dashicons-clipboard"></span>
					<?php esc_html_e( 'کپی گزارش در کلیپ‌بورد', 'nativly' ); ?>
				</button>
			</div>
		</div>
		<?php
	}
}
