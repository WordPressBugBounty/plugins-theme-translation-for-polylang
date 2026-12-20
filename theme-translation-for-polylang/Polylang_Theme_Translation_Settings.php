<?php
defined('ABSPATH') or die('No script kiddies please!');

class Polylang_Theme_Translation_Settings {

    /** @var array[] Settings per blog id (multisite: switch_to_blog() safe). */
    protected static $settings = [];

    private function __construct() {
    }

    /**
     * @return array
     */
    public static function getInstance() {
        $blog_id = get_current_blog_id();
        if (!isset(self::$settings[$blog_id])) {
            self::$settings[$blog_id] = self::load();
        }
        return self::$settings[$blog_id];
    }

    /**
     * Clears the in-memory cache (after saving the settings).
     */
    public static function reset() {
        self::$settings = [];
    }

    /**
     * @return array
     */
    protected static function load() {
        $settings = get_option(Polylang_Theme_Translation::SETTINGS_OPTION);
        if (!is_array($settings)) {
            $settings = [];
        }
        if (!isset($settings['themes']) || !is_array($settings['themes'])) {
            $settings['themes'] = [];
        }
        if (!isset($settings['plugins']) || !is_array($settings['plugins'])) {
            $settings['plugins'] = [];
        }
        if (!isset($settings['domains']) || !is_array($settings['domains'])) {
            // WordPress core ("default" domain) is not scanned by default: it adds tens of thousands of strings.
            $settings['domains'] = [];
        }
        if (!isset($settings['additional_domains']) || !is_array($settings['additional_domains'])) {
            $settings['additional_domains'] = [];
            foreach ($settings['themes'] as $theme) {
                $textdomain = ttfp_get_theme_textdomain($theme);
                if ($textdomain !== $theme) {
                    $settings['additional_domains'][] = $textdomain;
                }
            }
            foreach ($settings['plugins'] as $plugin) {
                $textdomain = ttfp_get_plugin_textdomain($plugin);
                if ($textdomain !== $plugin) {
                    $settings['additional_domains'][] = $textdomain;
                }
            }

            update_option(Polylang_Theme_Translation::SETTINGS_OPTION, $settings);
        }
        return $settings;
    }

}
