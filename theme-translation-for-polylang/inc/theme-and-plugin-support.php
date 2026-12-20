<?php
defined('ABSPATH') or die('No script kiddies please!');

include_once(ABSPATH . 'wp-admin/includes/plugin.php');

/**
 * Get list of plugins
 *
 * @return array
 */
function ttfp_get_plugins() {
	$pluginsNames = [];
	$plugins = wp_get_active_and_valid_plugins();
	if (is_multisite()) {
		$plugins = array_merge($plugins, wp_get_active_network_plugins());
	}

	foreach ($plugins as $plugin) {
		$pluginDir = dirname($plugin);
		$pluginName = pathinfo($plugin, PATHINFO_FILENAME);
		if (!in_array($pluginName, Polylang_Theme_Translation::EXCLUDE_PLUGINS, TRUE) && $pluginDir !== WP_PLUGIN_DIR) {
			$pluginsNames[] = $pluginName;
		}
	}

	return $pluginsNames;
}

/**
 * Get list of themes
 *
 * @return array
 */
function ttfp_get_themes() {
	return array_map('strval', array_keys(wp_get_themes()));
}

/**
 * @return array
 */
function ttfp_get_domains() {
	$domains = ["default"];
	$domainsFiltered = apply_filters('ttfp_domains', $domains);
	if (is_array($domainsFiltered)) {
		return $domainsFiltered;
	}
	return $domains;
}

function ttfp_get_theme_textdomain($name) {
	$theme = wp_get_theme($name);
	$textdomain = $theme->get('TextDomain');
	if (empty($textdomain)) {
		return $name;
	}
	return $textdomain;
}

function ttfp_get_theme_fullname($name) {
	$theme = wp_get_theme($name);
	$fullname = $theme->get('Name');
	if (empty($fullname)) {
		return $name;
	}
	return $fullname;
}

function ttfp_get_plugin_textdomain($plugin_slug) {
	$info = ttfp_get_plugin_info($plugin_slug);
	if (!empty($info) && is_array($info)) {
		$textdomain = $info['TextDomain'] ?? "";
		if (!empty($textdomain)) {
			return $textdomain;
		}
	}
	return $plugin_slug;
}

function ttfp_get_plugin_fullname($plugin_slug) {
	$info = ttfp_get_plugin_info($plugin_slug);
	if (!empty($info) && is_array($info)) {
		$fullname = $info['Name'] ?? "";
		if (!empty($fullname)) {
			return $fullname;
		}
	}
	return $plugin_slug;
}

function ttfp_get_plugin_info($plugin_slug) {
	$all = get_plugins();
	foreach ($all as $key => $item) {
		$plugin_base_dir = dirname($key);

		// Ensure the plugin name matches and avoid scanning subdirectories
		if (pathinfo($key, PATHINFO_FILENAME) === $plugin_slug && strpos($plugin_base_dir, '/') === FALSE) {
			return $item; // Return the matched plugin directly
		}
	}

	return [];
}

/*
 * Deprecated names (TTfP < 3.5.0).
 * The "pll_" prefix belongs to Polylang's public API, these aliases are kept for one release only
 * and are declared only if Polylang does not define a function with the same name.
 */
if (!function_exists('pll_get_plugins')) {
	function pll_get_plugins() {
		_deprecated_function(__FUNCTION__, '3.5.0', 'ttfp_get_plugins');
		return ttfp_get_plugins();
	}
}
if (!function_exists('pll_get_themes')) {
	function pll_get_themes() {
		_deprecated_function(__FUNCTION__, '3.5.0', 'ttfp_get_themes');
		return ttfp_get_themes();
	}
}
if (!function_exists('pll_get_domains')) {
	function pll_get_domains() {
		_deprecated_function(__FUNCTION__, '3.5.0', 'ttfp_get_domains');
		return ttfp_get_domains();
	}
}
if (!function_exists('pll_get_theme_textdomain')) {
	function pll_get_theme_textdomain($name) {
		_deprecated_function(__FUNCTION__, '3.5.0', 'ttfp_get_theme_textdomain');
		return ttfp_get_theme_textdomain($name);
	}
}
if (!function_exists('pll_get_theme_fullname')) {
	function pll_get_theme_fullname($name) {
		_deprecated_function(__FUNCTION__, '3.5.0', 'ttfp_get_theme_fullname');
		return ttfp_get_theme_fullname($name);
	}
}
if (!function_exists('pll_get_plugin_textdomain')) {
	function pll_get_plugin_textdomain($plugin_slug) {
		_deprecated_function(__FUNCTION__, '3.5.0', 'ttfp_get_plugin_textdomain');
		return ttfp_get_plugin_textdomain($plugin_slug);
	}
}
if (!function_exists('pll_get_plugin_fullname')) {
	function pll_get_plugin_fullname($plugin_slug) {
		_deprecated_function(__FUNCTION__, '3.5.0', 'ttfp_get_plugin_fullname');
		return ttfp_get_plugin_fullname($plugin_slug);
	}
}
if (!function_exists('pll_get_plugin_info')) {
	function pll_get_plugin_info($plugin_slug) {
		_deprecated_function(__FUNCTION__, '3.5.0', 'ttfp_get_plugin_info');
		return ttfp_get_plugin_info($plugin_slug);
	}
}
