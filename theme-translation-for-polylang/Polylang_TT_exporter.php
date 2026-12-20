<?php
defined('ABSPATH') or die('No script kiddies please!');

class Polylang_TT_exporter
{
    /** @var Polylang_Theme_Translation */
    protected $translationModule;

    /**
     * Polylang_TT_exporter constructor.
     * @param Polylang_Theme_Translation $translationModule
     */
    public function __construct(Polylang_Theme_Translation $translationModule)
    {
        $this->translationModule = $translationModule;
    }


    public function export()
    {
        if (PLL() instanceof PLL_Settings) {
            $themesStrings = $this->translationModule->run_theme_scanner();
            $pluginsStrings = $this->translationModule->run_plugin_scanner();

            $header = [
                __("String", 'theme-translation-for-polylang'),
                __("Source (plugin or theme)", 'theme-translation-for-polylang'),
            ];

            $languages = PLL()->model->get_languages_list();
            /** @var PLL_Language $language */
            foreach ($languages as $language) {
                $header[] = sprintf("%s (%s)", $language->name, $language->locale);
            }

            // Translations are stored per string, so every string is exported once (first source wins).
            $exported = [];
            $csvData = $this->export_data($themesStrings, $languages, $exported);
            $csvData = array_merge($csvData, $this->export_data($pluginsStrings, $languages, $exported));

            $filename = "polylang-translations.csv";
            $fp = fopen('php://output', 'w');

            nocache_headers();
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=' . $filename);
            fputcsv($fp, $header, ',', '"', '');

            foreach ($csvData as $item) {
                fputcsv($fp, $item, ',', '"', '');
            }
            fclose($fp);
            exit;
        }
    }

    /**
     * @param array $modulesStrings
     * @param array $languages
     * @param array $exported Strings already exported (string => true), updated by reference.
     * @return array
     */
    protected function export_data(array $modulesStrings, array $languages, array &$exported = [])
    {
        $csvData = [];
        foreach ($modulesStrings as $name => $strings) {
            foreach ($strings as $string) {
                $string = (string) $string;
                if ($string === '' || isset($exported[$string])) {
                    continue;
                }
                $exported[$string] = true;

                $row = [
                    $string,
                    $name,
                ];
                foreach ($languages as $language) {
                    $row[] = pll_translate_string($string, $language->slug);
                }
                $csvData[] = $row;
            }
        }
        return $csvData;
    }
}
