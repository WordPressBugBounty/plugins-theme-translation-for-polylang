<?php
defined('ABSPATH') or die('No script kiddies please!');

/**
 * Imports string translations from a CSV file created by Polylang_TT_exporter.
 *
 * Expected format (comma separated, RFC 4180 quoting):
 * String, Source (plugin or theme), <Language name> (<locale>), <Language name> (<locale>), ...
 */
class Polylang_TT_importer {

	const ERROR_NONE = '';
	const ERROR_FILE = 'file';
	const ERROR_HEADER = 'header';
	const ERROR_LANGUAGES = 'languages';

	/** @var int Number of translations saved. */
	protected $imported = 0;

	/** @var int Number of cells skipped: empty or identical to the original string. */
	protected $skipped = 0;

	/** @var int Number of rows rejected: wrong number of columns or empty original string. */
	protected $invalid_rows = 0;

	/** @var string One of the ERROR_* constants. */
	protected $error = self::ERROR_NONE;

	/**
	 * @param string $fileName Path to the uploaded CSV file.
	 *
	 * @return int Number of translations saved.
	 */
	public function import($fileName) {
		$this->imported = 0;
		$this->skipped = 0;
		$this->invalid_rows = 0;
		$this->error = self::ERROR_NONE;

		if (!(PLL() instanceof PLL_Settings)) {
			return 0;
		}

		$file = fopen($fileName, 'r');
		if (!$file) {
			$this->error = self::ERROR_FILE;
			return 0;
		}

		$header = fgetcsv($file, 0, ',', '"', '');
		if (!is_array($header) || count($header) < 3) {
			// Most often a file re-saved by a spreadsheet with ";" as a separator.
			$this->error = self::ERROR_HEADER;
			fclose($file);
			return 0;
		}

		$columns = $this->map_language_columns($header, PLL()->model->get_languages_list());
		if (empty($columns)) {
			$this->error = self::ERROR_LANGUAGES;
			fclose($file);
			return 0;
		}

		/** @var PLL_MO[] $pllMos */
		$pllMos = [];
		foreach ($columns as $language) {
			if (!isset($pllMos[$language->slug])) {
				$pllMos[$language->slug] = new PLL_MO();
				$pllMos[$language->slug]->import_from_db($language);
			}
		}

		$expectedColumns = count($header);
		while (($row = fgetcsv($file, 0, ',', '"', '')) !== FALSE) {
			if ($row === [NULL]) { // empty line
				continue;
			}
			if (count($row) !== $expectedColumns || !isset($row[0]) || $row[0] === '') {
				$this->invalid_rows++;
				continue;
			}

			$original = (string) $row[0];
			$source = (string) $row[1];

			foreach ($columns as $index => $language) {
				$translation = (string) $row[$index];
				if ($translation === '' || $translation === $original) {
					// Untranslated string: exporter writes the original text, nothing to store.
					$this->skipped++;
					continue;
				}

				$mo = $pllMos[$language->slug];
				$translation = $this->sanitize_translation($translation, $original, $source, $this->get_previous_translation($mo, $original), $language);
				if ($translation === '') {
					$this->skipped++;
					continue;
				}

				$mo->add_entry($mo->make_entry($original, $translation));
				$this->imported++;
			}
		}
		fclose($file);

		foreach ($columns as $language) {
			if (isset($pllMos[$language->slug])) {
				$pllMos[$language->slug]->export_to_db($language);
				unset($pllMos[$language->slug]);
			}
		}

		return $this->imported;
	}

	/**
	 * Maps CSV column index => language, using the locale written in the header: "Name (locale)".
	 *
	 * @param array $header
	 * @param PLL_Language[] $languages
	 *
	 * @return PLL_Language[]
	 */
	protected function map_language_columns(array $header, array $languages) {
		$columns = [];
		foreach ($header as $index => $title) {
			if ($index < 2) {
				continue; // String, Source
			}
			$title = trim((string) $title);
			foreach ($languages as $language) {
				$suffix = '(' . $language->locale . ')';
				if ($title === $language->locale || substr($title, -strlen($suffix)) === $suffix) {
					$columns[$index] = $language;
					break;
				}
			}
		}
		return $columns;
	}

	/**
	 * @param PLL_MO $mo
	 * @param string $original
	 *
	 * @return string Current translation or empty string.
	 */
	protected function get_previous_translation($mo, $original) {
		if (method_exists($mo, 'translate_if_any')) { // Polylang 3.7+
			return (string) $mo->translate_if_any($original);
		}
		$translation = $mo->translate($original);
		return $translation === $original ? '' : (string) $translation;
	}

	/**
	 * Sanitizes a translation the same way Polylang does on the "Translations" screen.
	 *
	 * @param string $translation
	 * @param string $original
	 * @param string $source
	 * @param string $previous Current translation stored in the database.
	 * @param PLL_Language $language
	 *
	 * @return string
	 */
	protected function sanitize_translation($translation, $original, $source, $previous, $language) {
		if (!current_user_can('unfiltered_html')) {
			$translation = wp_kses_post($translation);
		}

		// Polylang's own sanitization (strings are registered with name = original string).
		$translation = apply_filters('pll_sanitize_string_translation', $translation, $original, Polylang_Theme_Translation::CONTEXT_PREFIX . $source, $original, $previous);

		/**
		 * Filters an imported translation (kept for backward compatibility).
		 *
		 * @param string $translation
		 * @param string $original
		 * @param string $language_slug
		 */
		return (string) apply_filters('tt_pll_sanitize_string_translation', $translation, $original, $language->slug);
	}

	/**
	 * @return int
	 */
	public function get_imported() {
		return $this->imported;
	}

	/**
	 * @return int
	 */
	public function get_skipped() {
		return $this->skipped;
	}

	/**
	 * @return int
	 */
	public function get_invalid_rows() {
		return $this->invalid_rows;
	}

	/**
	 * @return string One of the ERROR_* constants.
	 */
	public function get_error() {
		return $this->error;
	}
}
