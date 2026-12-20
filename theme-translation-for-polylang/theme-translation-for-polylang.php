<?php
defined('ABSPATH') or die('No script kiddies please!');

include_once dirname(__FILE__) . DIRECTORY_SEPARATOR . 'inc' . DIRECTORY_SEPARATOR . 'theme-and-plugin-support.php';
include_once dirname(__FILE__) . DIRECTORY_SEPARATOR . 'polylang-tt-access.php';
include_once dirname(__FILE__) . DIRECTORY_SEPARATOR . 'Polylang_TT_importer.php';
include_once dirname(__FILE__) . DIRECTORY_SEPARATOR . 'Polylang_TT_exporter.php';
include_once dirname(__FILE__) . DIRECTORY_SEPARATOR . 'Polylang_TT_theme.php';
include_once dirname(__FILE__) . DIRECTORY_SEPARATOR . 'Polylang_Theme_Translation_Settings.php';
include_once dirname(__FILE__) . DIRECTORY_SEPARATOR . 'Polylang_Theme_Translation_Translator.php';

/**
 * Class Polylang_Theme_Translation.
 */
class Polylang_Theme_Translation {

	const SETTINGS_OPTION = 'custom_pll_settings';

	const SETTINGS_FORCE_TRANSLATE_ADMIN_DASHBOARD = 'custom_pll_settings_force_translate_admin_dashboard'; // 0 - none

	const VALUE_DEFAULT_POLYLANG_LANG = 1; // Translate admin dashboard to default polylang language,

	const VALUE_SELECTED_SLUG_LANG = 2; // Translate admin dashboard to language selected in the admin bar language filter.

	const VALUE_DEFAULT_USER_PROFILE_LANG = 3; // Translate admin dashboard to current user profile language.

	const CONTEXT_PREFIX = 'TTfP: ';

	const ADMIN_TAB = 'import_export_strings'; // Polylang settings tab key, Polylang adds the "mlang_" prefix.

	const ADMIN_PAGE = 'mlang_' . self::ADMIN_TAB;

	const CACHE_PREFIX = 'ttfp_cache_';

	const CACHE_GENERATION_OPTION = 'ttfp_cache_generation';

	const CACHE_TTL = 86400; // DAY_IN_SECONDS

	protected $plugin_path;

	protected $files_extensions = [
		'php',
		'inc',
		'twig',
	];

	const EXCLUDE_PLUGINS = [
		'polylang',
		'theme-translation-for-polylang',
		'polylang-theme-translation',
	];

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->plugin_path = __DIR__;
	}

	/**
	 * Run plugin.
	 */
	public function run() {
		$this->run_theme_scanner();
		$this->run_plugin_scanner();
		$this->run_core_scanner();
	}

	public function run_core_scanner() {
		$data = [];
		$settings = Polylang_Theme_Translation_Settings::getInstance();
		if (in_array('default', $settings['domains'], TRUE)) {
			$version = get_bloginfo('version');
			$data['WordPress: Admin'] = $this->register_strings_from_dir(ABSPATH . 'wp-admin', 'WordPress: Admin', $version);
			$data['WordPress: Core'] = $this->register_strings_from_dir(ABSPATH . WPINC, 'WordPress: Core', $version);
		}

		return $data;
	}

	/**
	 * Find strings in themes.
	 *
	 * @return array
	 */
	public function run_theme_scanner() {
		$data = [];
		$themes = wp_get_themes();

		$settings = Polylang_Theme_Translation_Settings::getInstance();

		foreach ($themes as $name => $theme) {
			if (in_array($name, $settings['themes'], TRUE)) {
				$data[$name] = $this->register_strings_from_dir($theme->get_theme_root() . DIRECTORY_SEPARATOR . $name, $name, (string) $theme->get('Version'));
			}
		}

		return $data;
	}

	/**
	 * Find strings in plugins.
	 *
	 * @return array
	 */
	public function run_plugin_scanner() {
		$plugins = wp_get_active_and_valid_plugins();
		if (is_multisite()) {
			$plugins = array_merge($plugins, wp_get_active_network_plugins());
		}
		$data = [];

		$settings = Polylang_Theme_Translation_Settings::getInstance();

		foreach ($plugins as $plugin) {
			$pluginDir = dirname($plugin);
			$pluginName = pathinfo($plugin, PATHINFO_FILENAME);
			if (in_array($pluginName, $settings['plugins'], TRUE)) {
				if (!in_array($pluginName, self::EXCLUDE_PLUGINS, TRUE) && $pluginDir !== WP_PLUGIN_DIR) {
					$info = ttfp_get_plugin_info($pluginName);
					$data[$pluginName] = $this->register_strings_from_dir($pluginDir, $pluginName, isset($info['Version']) ? (string) $info['Version'] : '');
				}
			}
		}

		return $data;
	}

	/**
	 * Register strings from dir in polylang engine using cache.
	 *
	 * The cache key contains the theme/plugin version, so an update invalidates it.
	 * The cache can be cleared manually on the settings page (see clear_cache()).
	 *
	 * @param string $path
	 * @param string $name
	 * @param string $version
	 *
	 * @return array
	 */
	protected function register_strings_from_dir($path, $name, $version = '') {
		//todo: https://wordpress.org/support/topic/allow-custom-directory-to-scan-theme/#post-16736078
		$cacheKey = self::CACHE_PREFIX . md5(implode('|', [$name, $path, $version, self::get_cache_generation()]));
		$cacheVal = get_transient($cacheKey);
		if (is_array($cacheVal)) {
			$strings = $cacheVal;
		}
		else {
			$files = $this->get_files_from_dir($path);
			$strings = $this->file_scanner($files);
			set_transient($cacheKey, $strings, self::CACHE_TTL);
		}
		$this->add_to_polylang_register($strings, $name);
		return $strings;
	}

	/**
	 * @return int
	 */
	public static function get_cache_generation() {
		return (int) get_option(self::CACHE_GENERATION_OPTION, 1);
	}

	/**
	 * Invalidates all cached scan results.
	 *
	 * Bumping the generation works with every cache backend (database and persistent object caches);
	 * old database rows are deleted right away to keep the options table clean.
	 */
	public static function clear_cache() {
		global $wpdb;

		update_option(self::CACHE_GENERATION_OPTION, self::get_cache_generation() + 1, FALSE);

		$wpdb->query($wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like('_transient_' . self::CACHE_PREFIX) . '%',
			$wpdb->esc_like('_transient_timeout_' . self::CACHE_PREFIX) . '%'
		));
	}

	/**
	 * Get files from dictionary recursive.
	 */
	protected function get_files_from_dir($dir_name) {
		$results = [];
		$files = scandir($dir_name);
		if (!is_array($files)) {
			return $results;
		}
		foreach ($files as $value) {
			if ($value === '.' || $value === '..') {
				continue;
			}
			$path = realpath($dir_name . DIRECTORY_SEPARATOR . $value);
			if ($path === FALSE) {
				continue;
			}
			if (!is_dir($path)) {
				$path_parts = pathinfo($path);
				if (!empty($path_parts['extension']) && in_array($path_parts['extension'], $this->files_extensions, TRUE)) {
					$results[] = $path;
				}
			}
			else {
				$results = array_merge($results, $this->get_files_from_dir($path));
			}
		}
		return $results;
	}

	/**
	 *  Get strings from polylang methods.
	 */
	public function file_scanner($files) {
		$singleQuoteTempPattern = "\'";
		$singleQuoteTempReg = '[\single_quote]';

		$doubleQuoteTempPattern = '\"';
		$doubleQuoteTempReg = '[\double_quote]';

		$strings = [];
		foreach ($files as $file) {
			$content = file_get_contents($file);
			if ($content === FALSE) {
				continue;
			}
			$content = str_replace($singleQuoteTempPattern, $singleQuoteTempReg, $content);
			$content = str_replace($doubleQuoteTempPattern, $doubleQuoteTempReg, $content);
			// find polylang functions
			preg_match_all("/[\s=\(\.]+pll_[_e][\s]*\([\s]*[\'\"](.*?)[\'\"][\s]*\)/s", $content, $matches);
			if (!empty($matches[1])) {
				$strings = array_merge($strings, $matches[1]);
			}

			// find wp functions: __(), _e(), _x()
			preg_match_all("/[\s=\(\.]+_[_ex][\s]*\([\s]*[\'](.*?)[\'][\s]*[,]*[\s]*[\']*(.*?)[\']*[\s]*\)/s", $content, $matches);
			if (!empty($matches[1])) {
				$strings = array_merge($strings, $matches[1]);
			}
			preg_match_all("/[\s=\(\.]+_[_ex][\s]*\([\s]*[\"](.*?)[\"][\s]*[,]*[\s]*[\"]*(.*?)[\"]*[\s]*\)/s", $content, $matches);
			if (!empty($matches[1])) {
				$strings = array_merge($strings, $matches[1]);
			}

			// find wp functions: esc_html_e, esc_html, esc_html__, esc_attr, esc_attr_e, esc_attr__
			preg_match_all("/[\s=\(\.]+(esc_html|esc_attr)[_e]*[\s]*\([\s]*[\'](.*?)[\'][\s]*[,]*[\s]*[\']*(.*?)[\']*[\s]*\)/s", $content, $matches);
			if (!empty($matches[2])) {
				$strings = array_merge($strings, $matches[2]);
			}
			preg_match_all("/[\s=\(\.]+(esc_html|esc_attr)[_e]*[\s]*\([\s]*[\"](.*?)[\"][\s]*[,]*[\s]*[\"]*(.*?)[\"]*[\s]*\)/s", $content, $matches);
			if (!empty($matches[2])) {
				$strings = array_merge($strings, $matches[2]);
			}

			// find wp functions: _n: single + plural
			preg_match_all("/[\s=\(\.]+_n[\s]*\([\s]*[\'\"](.*?)[\'\"][\s]*,[\s]*[\'\"](.*?)[\'\"][\s]*,(.*?)\)/s", $content, $matches);
			if (!empty($matches[1])) {
				$strings = array_merge($strings, $matches[1]);
				$strings = array_merge($strings, $matches[2]);
			}
		}

		foreach ($strings as $key => $value) {
			// inverse quotes:
			$value = str_replace($singleQuoteTempReg, '\'', $value);
			$value = str_replace($doubleQuoteTempReg, "\"", $value);

			$strings[$key] = $value;
		}
		// The same string is usually used in many files.
		return array_values(array_unique($strings));
	}

	/**
	 * Add strings to polylang register.
	 */
	protected function add_to_polylang_register($strings, $context) {
		if (!empty($strings)) {
			foreach ($strings as $string) {
				pll_register_string($string, $string, self::CONTEXT_PREFIX . $context);
			}
		}
	}

}

/**
 * Translations of the plugin's own interface (bundled .mo files in /languages).
 */
add_action('init', 'ttfp_load_textdomain');
function ttfp_load_textdomain() {
	load_plugin_textdomain('theme-translation-for-polylang', FALSE, basename(__DIR__) . '/languages');
}

/**
 * Init Polylang Theme Translation plugin.
 */
add_action('init', 'ttfp_init');
function ttfp_init() {
	if (Polylang_TT_access::get_instance()->is_polylang_page()) {
		if (Polylang_TT_access::get_instance()->check_plugin_access()
			&& apply_filters('ttfp_translation_access', current_user_can('manage_options'))) {
			$plugin_obj = new Polylang_Theme_Translation();
			$plugin_obj->run();
		}
	}
	if (is_admin()) {
		// plugin_action_links
		add_filter('plugin_action_links_' . plugin_basename(dirname(__FILE__) . DIRECTORY_SEPARATOR . 'polylang-theme-translation.php'), 'ttfp_add_action_links');
	}
}

function ttfp_add_action_links($actions) {
	$actions[] = '<a href="' . esc_url(admin_url('admin.php?page=' . Polylang_Theme_Translation::ADMIN_PAGE)) . '">' . esc_html__('TTfP Settings', 'theme-translation-for-polylang') . '</a>';
	return $actions;
}

/**
 * @return string URL of the TTfP settings tab.
 */
function ttfp_settings_page_url(array $args = []) {
	return add_query_arg($args, admin_url('admin.php?page=' . Polylang_Theme_Translation::ADMIN_PAGE));
}

/**
 * Handles POST actions sent from the TTfP settings tab (export, import, settings, cache).
 */
add_action('wp_loaded', 'ttfp_handle_admin_actions');
function ttfp_handle_admin_actions() {
	global $pagenow;

	if (!is_admin() || $pagenow !== 'admin.php' || !isset($_GET['page']) || $_GET['page'] !== Polylang_Theme_Translation::ADMIN_PAGE) {
		return;
	}
	if (!isset($_SERVER['REQUEST_METHOD']) || strtoupper($_SERVER['REQUEST_METHOD']) !== 'POST') {
		return;
	}
	if (!current_user_can('manage_options') || !function_exists('PLL')) {
		return;
	}

	if (isset($_POST['export_strings'])) {
		check_admin_referer('export_strings', '_wpnonce_export_strings');
		$translation = new Polylang_Theme_Translation();
		$exporter = new Polylang_TT_exporter($translation);
		$exporter->export();
		return;
	}

	if (isset($_POST['action_import_strings'])) {
		check_admin_referer('import_strings', '_wpnonce_import_strings');
		ttfp_handle_import();
		return;
	}

	if (isset($_POST['action_settings'])) {
		check_admin_referer('settings', '_wpnonce_settings');
		ttfp_handle_settings();
		return;
	}

	if (isset($_POST['action_clear_cache'])) {
		check_admin_referer('clear_cache', '_wpnonce_clear_cache');
		Polylang_Theme_Translation::clear_cache();
		wp_safe_redirect(ttfp_settings_page_url(['_msg' => 'cache-cleared']));
		exit;
	}
}

/**
 * Import of the uploaded CSV file.
 */
function ttfp_handle_import() {
	$error_url = ttfp_settings_page_url(['_msg' => 'translations-import-error']);

	if (!(PLL() instanceof PLL_Settings)) {
		wp_safe_redirect($error_url);
		exit;
	}

	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- tmp_name is only checked with is_uploaded_file() and read.
	$file = isset($_FILES['import_strings']) && is_array($_FILES['import_strings']) ? $_FILES['import_strings'] : [];
	$tmp_name = isset($file['tmp_name']) && is_string($file['tmp_name']) ? $file['tmp_name'] : '';
	$name = isset($file['name']) && is_string($file['name']) ? sanitize_file_name(wp_unslash($file['name'])) : '';
	$extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

	if (!isset($file['error']) || (int) $file['error'] !== UPLOAD_ERR_OK || empty($file['size'])
		|| $tmp_name === '' || !is_uploaded_file($tmp_name) || !in_array($extension, ['csv', 'txt'], TRUE)) {
		wp_safe_redirect($error_url);
		exit;
	}

	$importer = new Polylang_TT_importer();
	$importer->import($tmp_name);

	if ($importer->get_error() !== Polylang_TT_importer::ERROR_NONE) {
		wp_safe_redirect(ttfp_settings_page_url([
			'_msg' => 'translations-import-error',
			'error' => $importer->get_error(),
		]));
		exit;
	}

	wp_safe_redirect(ttfp_settings_page_url([
		'_msg' => 'translations-imported',
		'items' => $importer->get_imported(),
		'skipped' => $importer->get_skipped(),
		'invalid' => $importer->get_invalid_rows(),
	]));
	exit;
}

/**
 * Saves the settings form.
 */
function ttfp_handle_settings() {
	$settings = [
		'themes' => [],
		'plugins' => [],
		'domains' => [],
		'additional_domains' => [],
	];

	$themes = isset($_POST['themes']) ? (array) wp_unslash($_POST['themes']) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated against the list below.
	$available = ttfp_get_themes();
	foreach ($themes as $item) {
		$item = sanitize_text_field((string) $item);
		if (in_array($item, $available, TRUE)) {
			$settings['themes'][] = $item;
			$textdomain = ttfp_get_theme_textdomain($item);
			if ($textdomain !== $item) {
				$settings['additional_domains'][] = $textdomain;
			}
		}
	}

	$plugins = isset($_POST['plugins']) ? (array) wp_unslash($_POST['plugins']) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated against the list below.
	$available = ttfp_get_plugins();
	foreach ($plugins as $item) {
		$item = sanitize_text_field((string) $item);
		if (in_array($item, $available, TRUE)) {
			$settings['plugins'][] = $item;
			$textdomain = ttfp_get_plugin_textdomain($item);
			if ($textdomain !== $item) {
				$settings['additional_domains'][] = $textdomain;
			}
		}
	}

	$domains = isset($_POST['domains']) ? (array) wp_unslash($_POST['domains']) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated against the list below.
	$available = ttfp_get_domains();
	foreach ($domains as $item) {
		$item = sanitize_text_field((string) $item);
		if (in_array($item, $available, TRUE)) {
			$settings['domains'][] = $item;
		}
	}

	$settings['additional_domains'] = array_values(array_unique($settings['additional_domains']));
	update_option(Polylang_Theme_Translation::SETTINGS_OPTION, $settings);

	// others settings:
	$forceTrans = isset($_POST['force_translate_admin']) ? absint(wp_unslash($_POST['force_translate_admin'])) : 0;
	$allowed = [
		0,
		Polylang_Theme_Translation::VALUE_DEFAULT_POLYLANG_LANG,
		Polylang_Theme_Translation::VALUE_SELECTED_SLUG_LANG,
		Polylang_Theme_Translation::VALUE_DEFAULT_USER_PROFILE_LANG,
	];
	if (!in_array($forceTrans, $allowed, TRUE)) {
		$forceTrans = 0;
	}
	update_option(Polylang_Theme_Translation::SETTINGS_FORCE_TRANSLATE_ADMIN_DASHBOARD, $forceTrans);

	Polylang_Theme_Translation_Settings::reset();

	wp_safe_redirect(ttfp_settings_page_url(['_msg' => 'settings-saved']));
	exit;
}

add_filter('pll_settings_tabs', 'ttfp_settings_tab');
function ttfp_settings_tab(array $tabs) {
	$tabs[Polylang_Theme_Translation::ADMIN_TAB] = __('TTfP Settings', 'theme-translation-for-polylang');
	return $tabs;
}

add_action('pll_settings_active_tab_' . Polylang_Theme_Translation::ADMIN_TAB, 'ttfp_render_settings_page', 10, 0);
function ttfp_render_settings_page() {
	$settings = Polylang_Theme_Translation_Settings::getInstance();

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only status values after a redirect.
	$data = [
		'settings' => $settings,
		'force_translate_admin' => (int) get_option(Polylang_Theme_Translation::SETTINGS_FORCE_TRANSLATE_ADMIN_DASHBOARD),
		'themes' => ttfp_get_themes(),
		'plugins' => ttfp_get_plugins(),
		'domains' => ttfp_get_domains(),
		'items' => isset($_GET['items']) ? absint($_GET['items']) : 0,
		'skipped' => isset($_GET['skipped']) ? absint($_GET['skipped']) : 0,
		'invalid' => isset($_GET['invalid']) ? absint($_GET['invalid']) : 0,
		'error' => isset($_GET['error']) ? sanitize_key(wp_unslash($_GET['error'])) : '',
		'msg' => isset($_GET['_msg']) ? sanitize_key(wp_unslash($_GET['_msg'])) : '',
	];
	// phpcs:enable

	echo Polylang_TT_theme::includeTemplates('admin-import-export-page', $data); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the template escapes its output.
}

/**
 * Frontend (and REST / AJAX on front): translate the selected domains to the current language.
 * The admin dashboard is handled by ttfp_force_admin_translation() only.
 */
add_action('pll_language_defined', 'ttfp_language_defined', 99, 2);
function ttfp_language_defined($slug, $lang) {
	if (!($lang instanceof PLL_Language)) {
		return;
	}
	if (function_exists('PLL') && PLL() instanceof PLL_Admin_Base) {
		return;
	}
	Polylang_Theme_Translation_Translator::boot($lang);
}

/**
 * "Force translate admin dashboard" option.
 *
 * Translates only the interface strings of the selected themes / plugins / domains.
 * It does not change Polylang's current (content filter) language, so lists of posts
 * and the language of new content are not affected.
 */
add_action('init', 'ttfp_force_admin_translation', 1);
function ttfp_force_admin_translation() {
	if (!is_admin() || !function_exists('PLL') || !(PLL() instanceof PLL_Admin_Base)) {
		return;
	}
	$language = ttfp_get_forced_admin_language((int) get_option(Polylang_Theme_Translation::SETTINGS_FORCE_TRANSLATE_ADMIN_DASHBOARD, 0));
	if ($language instanceof PLL_Language) {
		Polylang_Theme_Translation_Translator::boot($language);
	}
}

/**
 * @param int $mode One of Polylang_Theme_Translation::VALUE_* constants.
 *
 * @return PLL_Language|null
 */
function ttfp_get_forced_admin_language($mode) {
	$language = NULL;
	switch ($mode) {
		case Polylang_Theme_Translation::VALUE_DEFAULT_POLYLANG_LANG:
			$slug = pll_default_language();
			$language = $slug ? PLL()->model->get_language($slug) : NULL;
			break;

		case Polylang_Theme_Translation::VALUE_SELECTED_SLUG_LANG:
			$slug = get_user_meta(get_current_user_id(), 'pll_filter_content', TRUE);
			$language = (is_string($slug) && $slug !== '') ? PLL()->model->get_language($slug) : NULL;
			break;

		case Polylang_Theme_Translation::VALUE_DEFAULT_USER_PROFILE_LANG:
			$language = PLL()->model->get_language(get_user_locale());
			break;
	}
	return $language instanceof PLL_Language ? $language : NULL;
}

add_filter('wp_plugin_dependencies_slug', 'ttfp_plugin_dependencies_slug');
function ttfp_plugin_dependencies_slug($slug) {
	if ('polylang' === $slug) {
		if (is_plugin_active('polylang-pro/polylang-pro.php') || is_plugin_active('polylang-pro/polylang.php')) {
			// Return the slug for 'polylang-pro'.
			return 'polylang-pro';
		}
	}
	return $slug;
}

/**
 * "Multilingual Contact Form 7 with Polylang": CF7 sends the page locale in `_wpcf7_locale`.
 * Pass it to Polylang as the `lang` parameter, so Polylang itself defines the current
 * language of the REST request (PLL_REST_Request::set_language(), priority 10).
 */
add_filter('rest_pre_dispatch', 'ttfp_rest_set_cf7_language', 5, 3);
function ttfp_rest_set_cf7_language($result, $server, $request) {
	if (!($request instanceof WP_REST_Request) || strpos($request->get_route(), '/contact-form-7/v1/') !== 0) {
		return $result;
	}
	if (!function_exists('PLL') || !(PLL() instanceof PLL_REST_Request)) {
		return $result;
	}
	$lang = $request->get_param('lang');
	$locale = $request->get_param('_wpcf7_locale');
	if (!empty($lang) || empty($locale) || !is_string($locale)) {
		return $result;
	}
	$language = PLL()->model->get_language(sanitize_text_field($locale));
	if ($language instanceof PLL_Language) {
		$request->set_param('lang', $language->slug);
	}

	return $result;
}
