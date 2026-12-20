<?php
defined('ABSPATH') or die('No script kiddies please!');

/** @var array $data */

$ttfp_import_errors = [
    'header' => __('The file header is invalid. Use a comma separated CSV file exported by TTfP (a spreadsheet may have saved it with ";" as a separator).', 'theme-translation-for-polylang'),
    'languages' => __('No language from the file header matches the languages configured in Polylang.', 'theme-translation-for-polylang'),
    'file' => __('The file could not be read.', 'theme-translation-for-polylang'),
];

switch ($data['msg']) {
    case "translations-imported":
        ?>
        <div class="notice notice-success is-dismissible">
            <p>
                <?php
                echo esc_html(sprintf(
                    /* translators: 1: number of imported translations, 2: number of skipped cells, 3: number of invalid rows */
                    __('Translations updated. Imported: %1$d. Skipped (empty or not translated): %2$d. Invalid rows: %3$d.', 'theme-translation-for-polylang'),
                    $data['items'],
                    $data['skipped'],
                    $data['invalid']
                ));
                ?>
            </p>
        </div>
        <?php
        break;
    case "translations-import-error":
        ?>
        <div class="notice notice-error is-dismissible">
            <p>
                <?php
                esc_html_e('Translations import error.', 'theme-translation-for-polylang');
                if (isset($ttfp_import_errors[$data['error']])) {
                    echo ' ' . esc_html($ttfp_import_errors[$data['error']]);
                }
                ?>
            </p>
        </div>
        <?php
        break;
    case "settings-saved":
        ?>
        <div class="notice notice-success is-dismissible">
            <p>
                <?php esc_html_e('Settings saved.', 'theme-translation-for-polylang'); ?>
            </p>
        </div>
        <?php
        break;
    case "cache-cleared":
        ?>
        <div class="notice notice-success is-dismissible">
            <p>
                <?php esc_html_e('Cache cleared. Themes and plugins will be scanned again on the next visit of the Translations page.', 'theme-translation-for-polylang'); ?>
            </p>
        </div>
        <?php
        break;
}
?>
<code><?php esc_html_e('Powered by Theme and plugin translation for Polylang (TTfP)', 'theme-translation-for-polylang'); ?></code>
<h3>
    <?php esc_html_e('Settings', 'theme-translation-for-polylang'); ?>
</h3>

<h4>
    <?php esc_html_e('Select area to be scanned in strings translations tab', 'theme-translation-for-polylang'); ?>
    :
</h4>

<div class="form-wrap" style="width: 100%;">
    <form id="settings" method="post" enctype="multipart/form-data"
          style="display: inline-block;"
          action="<?php echo esc_url(ttfp_settings_page_url(['pll_action' => 'settings'])); ?>">
        <?php wp_nonce_field('settings', '_wpnonce_settings'); ?>
        <input type="hidden" name="action_settings" value="1">

        <p><?php esc_html_e('Force translate admin dashboard:', 'theme-translation-for-polylang'); ?></p>
        <label>
            <input type="radio" name="force_translate_admin"
                   value="0"
                   <?php checked($data['force_translate_admin'], 0); ?>>
            <?php esc_html_e('None', 'theme-translation-for-polylang'); ?>
        </label>
        <label>
            <input type="radio" name="force_translate_admin"
                   value="<?php echo esc_attr(Polylang_Theme_Translation::VALUE_DEFAULT_POLYLANG_LANG); ?>"
                   <?php checked($data['force_translate_admin'], Polylang_Theme_Translation::VALUE_DEFAULT_POLYLANG_LANG); ?>>
            <?php esc_html_e('Translate admin dashboard to default polylang language', 'theme-translation-for-polylang'); ?>
            [<?php echo esc_html((string) pll_default_language()); ?>]
        </label>
        <label>
            <input type="radio" name="force_translate_admin"
                   value="<?php echo esc_attr(Polylang_Theme_Translation::VALUE_SELECTED_SLUG_LANG); ?>"
                   <?php checked($data['force_translate_admin'], Polylang_Theme_Translation::VALUE_SELECTED_SLUG_LANG); ?>>
            <?php esc_html_e("Translate admin dashboard by language selector from the list: 'Show all languages' (slug)", 'theme-translation-for-polylang'); ?>
        </label>
        <label>
            <input type="radio" name="force_translate_admin"
                   value="<?php echo esc_attr(Polylang_Theme_Translation::VALUE_DEFAULT_USER_PROFILE_LANG); ?>"
                   <?php checked($data['force_translate_admin'], Polylang_Theme_Translation::VALUE_DEFAULT_USER_PROFILE_LANG); ?>>
            <?php esc_html_e('Translate admin dashboard by user preferences (user profile settings)', 'theme-translation-for-polylang'); ?>
        </label>
        <p class="description">
            <?php esc_html_e('Only the strings of the selected themes, plugins and domains are translated. The language filter of the content lists is not changed.', 'theme-translation-for-polylang'); ?>
        </p>

        <br/>
        <p><?php esc_html_e('WordPress core and admin domains:', 'theme-translation-for-polylang'); ?></p>
        <?php foreach ($data['domains'] as $domain): ?>
            <label>
                <input type="checkbox" name="domains[]"
                       value="<?php echo esc_attr($domain); ?>"
                       <?php checked(in_array($domain, $data['settings']['domains'], TRUE)); ?>>
                <?php echo esc_html($domain); ?>
            </label>
        <?php endforeach; ?>
        <p class="description">
            <?php esc_html_e('Scanning WordPress core adds tens of thousands of strings to the Translations table. Select it only if you need it.', 'theme-translation-for-polylang'); ?>
        </p>
        <br/>
        <p><?php esc_html_e('Themes:', 'theme-translation-for-polylang'); ?></p>
        <?php foreach ($data['themes'] as $theme): ?>
            <label>
                <input type="checkbox" name="themes[]"
                       value="<?php echo esc_attr($theme); ?>"
                       <?php checked(in_array($theme, $data['settings']['themes'], TRUE)); ?>>
                <?php echo esc_html($theme); ?>
                <small>
                    (
                    <?php esc_html_e('Theme Name:', 'theme-translation-for-polylang'); ?> <?php echo esc_html(ttfp_get_theme_fullname($theme)); ?>
                    ,
                    <?php esc_html_e('Text Domain:', 'theme-translation-for-polylang'); ?> <?php echo esc_html(ttfp_get_theme_textdomain($theme)); ?>
                    )
                </small>
            </label>
        <?php endforeach; ?>
        <br/>
        <p><?php esc_html_e('Plugins:', 'theme-translation-for-polylang'); ?></p>
        <?php foreach ($data['plugins'] as $plugin): ?>
            <label>
                <input type="checkbox" name="plugins[]"
                       value="<?php echo esc_attr($plugin); ?>"
                       <?php checked(in_array($plugin, $data['settings']['plugins'], TRUE)); ?>>
                <?php echo esc_html($plugin); ?>
                <small>
                    (
                    <?php esc_html_e('Plugin Name:', 'theme-translation-for-polylang'); ?> <?php echo esc_html(ttfp_get_plugin_fullname($plugin)); ?>
                    ,
                    <?php esc_html_e('Text Domain:', 'theme-translation-for-polylang'); ?> <?php echo esc_html(ttfp_get_plugin_textdomain($plugin)); ?>
                    )
                </small>
            </label>
        <?php endforeach; ?>

        <?php
        submit_button(__('Save', 'theme-translation-for-polylang')); // Since WP 3.1
        ?>
    </form>
</div>

<div class="form-wrap">
    <p>
        <?php esc_html_e('Scan results are cached for one day or until a theme or plugin is updated.', 'theme-translation-for-polylang'); ?>
    </p>
    <form id="clear_cache" method="post"
          action="<?php echo esc_url(ttfp_settings_page_url(['pll_action' => 'clear_cache'])); ?>">
        <?php wp_nonce_field('clear_cache', '_wpnonce_clear_cache'); ?>
        <input type="hidden" name="action_clear_cache" value="1">
        <?php
        submit_button(__('Clear cache', 'theme-translation-for-polylang'), 'secondary');
        ?>
    </form>
</div>

<hr>

<h3>
    <?php esc_html_e('How does it work?', 'theme-translation-for-polylang'); ?>
</h3>
<div class="wrap">
    <p>
        <?php esc_html_e('"Theme and plugin translation for Polylang (TTfP)" automatically searches all files of WordPress themes and plugins.', 'theme-translation-for-polylang'); ?>
        <?php esc_html_e('It chooses from this file only those files with extensions:', 'theme-translation-for-polylang'); ?>
    </p>
    <ul>
        <li>php</li>
        <li>inc</li>
        <li>twig</li>
    </ul>
    <p>
        <?php esc_html_e('Plugin in searched skins or plugins chooses texts from Polylang functions, such as:', 'theme-translation-for-polylang'); ?>
    </p>
    <ul>
        <li>_e();</li>
        <li>__();</li>
        <li>pll_e();</li>
        <li>pll__();</li>
    </ul>
    <p>
        <?php esc_html_e('This functions are defined by Polylang plugin for printing', 'theme-translation-for-polylang'); ?>
        <br/>
        <?php esc_html_e('Thanks "Theme and plugin translation for Polylang" you can find these strings to translate and add to Polylang register on very simple way.', 'theme-translation-for-polylang'); ?>
        <br/>
        <?php esc_html_e('Then you can translate these texts from the admin dashboard.', 'theme-translation-for-polylang'); ?>
        <br/>
        <?php esc_html_e('The scan result can be seen on the tab with translations:', 'theme-translation-for-polylang'); ?>
        <br/>
        <?php esc_html_e('`Settings -> Languages -> String translation`', 'theme-translation-for-polylang'); ?>
        <br/>
        <?php esc_html_e('or', 'theme-translation-for-polylang'); ?><br/>
        <?php esc_html_e('`Languages -> String translation`', 'theme-translation-for-polylang'); ?><br/>
    </p>
</div>

<div class="form-wrap">
    <p>
        <?php esc_html_e('Export all texts for translate as CSV file', 'theme-translation-for-polylang'); ?>
        :
    </p>
    <form id="export_strings" method="post"
          action="<?php echo esc_url(ttfp_settings_page_url(['pll_action' => 'export_strings'])); ?>">
        <?php wp_nonce_field('export_strings', '_wpnonce_export_strings'); ?>
        <input name="export_strings" type="hidden" value="1"/>
        <?php
        submit_button(__('Export data', 'theme-translation-for-polylang')); // Since WP 3.1
        ?>
    </form>
</div>


<hr>

<h3>
    <?php esc_html_e('Export/import polylang translations', 'theme-translation-for-polylang'); ?>
</h3>
<div class="form-wrap">
    <p>
        <?php esc_html_e('Import all translated texts', 'theme-translation-for-polylang'); ?>:
    </p>
    <p class="description">
        <?php esc_html_e('Use a comma separated CSV file. Empty cells and cells equal to the original text are skipped.', 'theme-translation-for-polylang'); ?>
    </p>
    <form id="import_strings_form" method="post" enctype="multipart/form-data"
          action="<?php echo esc_url(ttfp_settings_page_url(['pll_action' => 'import_strings'])); ?>">
        <?php wp_nonce_field('import_strings', '_wpnonce_import_strings'); ?>
        <input type="hidden" name="action_import_strings" value="1">
        <label for="import_strings">
            <?php esc_html_e('Select CSV file:', 'theme-translation-for-polylang'); ?>
        </label>
        <input type="file" name="import_strings" id="import_strings"
               accept=".csv" required>
        <?php
        submit_button(__('Run importer', 'theme-translation-for-polylang')); // Since WP 3.1
        ?>
    </form>
</div>
