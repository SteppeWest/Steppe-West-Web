<?php

use p2m\iso\internal\helpers\DataImportHelper;
use yii\db\Migration;
use yii\db\Query;

/**
 * Imports the complete MVP dataset into empty ISO tables.
 * Loads bundled data through the Composer-autoloaded DataImportHelper.
 * safeDown deletes ALL rows in these reference tables; roll back only while unused.
 */
class m261129_162542_import_iso_data extends Migration
{
	private const COLUMNS = [
		'iso_continent' => ['continent_code', 'continent_en', 'continent_fr', 'continent_es', 'continent_ru', 'continent_zh', 'continent_ar'],
		'iso_region' => ['region_code', 'parent_region', 'region_name_en', 'region_name_fr', 'region_name_es', 'region_name_ru', 'region_name_zh', 'region_name_ar'],
		'iso_country' => ['alpha_3', 'alpha_2', 'numeric', 'name_en', 'name_fr', 'name_es', 'name_ru', 'name_zh', 'name_ar', 'continent_code', 'region_code', 'sub_region_code', 'intermediate_region_code'],
		'iso_language' => ['iso639_3', 'part2b', 'part2t', 'part1', 'ref_name', 'scope', 'language_type', 'level'],
		'iso_currency' => ['iso4217', 'numeric', 'name_en', 'name_es', 'name_fr', 'symbol', 'suffix', 'minor_unit', 'marked_as_fund'],
		'iso_country_language' => ['country_id', 'iso639_3'],
		'iso_currency_country' => ['iso4217', 'country_id'],
	];

	private const REFERENCES = [
		['iso_region', 'parent_region', 'iso_region', 'region_code'],
		['iso_country', 'continent_code', 'iso_continent', 'continent_code'],
		['iso_country', 'region_code', 'iso_region', 'region_code'],
		['iso_country', 'sub_region_code', 'iso_region', 'region_code'],
		['iso_country', 'intermediate_region_code', 'iso_region', 'region_code'],
		['iso_country_language', 'country_id', 'iso_country', 'alpha_2'],
		['iso_country_language', 'iso639_3', 'iso_language', 'iso639_3'],
		['iso_currency_country', 'country_id', 'iso_country', 'alpha_2'],
		['iso_currency_country', 'iso4217', 'iso_currency', 'iso4217'],
	];

	public function safeUp()
	{
		$data = [];
		foreach (self::COLUMNS as $table => $columns) {
			$rows = DataImportHelper::load($table);
			if ((new Query())->from('{{%' . $table . '}}')->exists($this->db)) {
				throw new \RuntimeException('Import requires an empty table: ' . $table);
			}
			foreach ($rows as $row) {
				if (!is_array($row) || array_diff($columns, array_keys($row))
					|| array_diff(array_keys($row), $columns)) {
					throw new \RuntimeException('Unexpected columns in ISO dataset: ' . $table);
				}
			}
			$data[$table] = array_values($rows);
		}

		// Validate every relation before writing anything, including region parents.
		$errors = [];
		foreach (self::REFERENCES as [$table, $column, $target, $key]) {
			$keys = array_fill_keys(array_column($data[$target], $key), true);
			foreach ($data[$table] as $row) {
				$value = $row[$column];
				if ($value !== null && !isset($keys[$value])) {
					$errors[$table . '.' . $column . ' -> ' . $target . ': ' . $value] = true;
				}
			}
		}
		if ($errors) {
			throw new \RuntimeException("Unresolved ISO references:\n" . implode("\n", array_keys($errors)));
		}

		// Parent regions may follow their children in the source array.
		$pending = $data['iso_region'];
		$inserted = [];
		$data['iso_region'] = [];
		while ($pending) {
			$progress = false;
			foreach ($pending as $index => $row) {
				if ($row['parent_region'] === null || isset($inserted[$row['parent_region']])) {
					$data['iso_region'][] = $row;
					$inserted[$row['region_code']] = true;
					unset($pending[$index]);
					$progress = true;
				}
			}
			if (!$progress) {
				throw new \RuntimeException('Cycle in ISO region parents.');
			}
		}

		foreach (self::COLUMNS as $table => $columns) {
			foreach (array_chunk($data[$table], 250) as $chunk) {
				$values = [];
				foreach ($chunk as $row) {
					$values[] = array_map(static function ($column) use ($row) {
						return $row[$column];
					}, $columns);
				}
				$this->batchInsert('{{%' . $table . '}}', $columns, $values);
			}
		}
	}

	public function safeDown()
	{
		foreach (array_reverse(array_keys(self::COLUMNS)) as $table) {
			if ($table === 'iso_region') {
				// Clear the self-reference before deleting all region rows.
				$this->update('{{%iso_region}}', ['parent_region' => null]);
			}
			$this->delete('{{%' . $table . '}}');
		}
	}
}
