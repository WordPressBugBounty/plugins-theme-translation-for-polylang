<?php
defined('ABSPATH') or die('No script kiddies please!');

/**
 * Class Polylang_TT_access.
 */
class Polylang_TT_access
{

    protected $plugin_name = 'Theme and plugin translation for Polylang';

    /** @var Polylang_TT_access|null */
    private static $instance = null;

    /**
     * Private constructor.
     */
    private function __construct()
    {
    }

    /**
     * Singleton.
     * @return Polylang_TT_access
     */
    public static function get_instance()
    {
        if (!self::$instance) {
            self::$instance = new Polylang_TT_access();
        }
        return self::$instance;
    }

    /**
     * Check plugin access.
     * @return bool - if plugin have access to work.
     */
    public function check_plugin_access()
    {
        if (!defined('POLYLANG_VERSION')) {
            add_action('admin_notices', array($this, 'error_polylang_disable'));
            return false;
        }
        return true;
    }

    /**
     * @deprecated 3.5.0 Use check_plugin_access().
     * @return bool
     */
    public function chceck_plugin_access()
    {
        return $this->check_plugin_access();
    }

    /**
     * Display Polylang missing error.
     */
    public function error_polylang_disable()
    {
        printf(
            '<div class="error"><p>%s: %s <a href="%s">Polylang</a>.</p></div>',
            esc_html($this->plugin_name),
            esc_html__('Please, download and activate', 'theme-translation-for-polylang'),
            esc_url('https://wordpress.org/plugins/polylang/')
        );
    }

    /**
     * Check polylang string settings page.
     * @return bool
     */
    public function is_polylang_page()
    {
        global $pagenow;

        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- only detects the current admin screen.
        if (is_admin() && isset($_GET['page']) && !empty($pagenow)) {
            if ($pagenow === 'options-general.php' && $_GET['page'] === 'mlang' && isset($_GET['tab']) && $_GET['tab'] === 'strings') {
                // wp-admin/options-general.php?page=mlang&tab=strings
                return true;
            } elseif ($pagenow === 'admin.php' && $_GET['page'] === 'mlang_strings') {
                // wp-admin/admin.php?page=mlang_strings
                return true;
            }
        }
        // phpcs:enable
        return false;
    }
}
