<?php

use yii\db\Migration;

/** Sample schema migration; table names respect the connection tablePrefix. */
class m261129_162514_create_iso_tables extends Migration
{
	public function safeUp()
	{
		$options = $this->db->driverName === 'mysql'
			? 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB' : null;

		$this->createTable('{{%iso_continent}}', [
			'continent_code' => $this->char(2)->notNull(),
			'continent_en' => $this->string(255)->notNull(),
			'continent_fr' => $this->string(255)->notNull(),
			'continent_es' => $this->string(255)->notNull(),
			'continent_ru' => $this->string(255)->notNull(),
			'continent_zh' => $this->string(255)->notNull(),
			'continent_ar' => $this->string(255)->notNull(),
			'PRIMARY KEY (continent_code)',
		], $options);

		$this->createTable('{{%iso_region}}', [
			'region_code' => $this->char(3)->notNull(),
			'parent_region' => $this->char(3),
			'region_name_en' => $this->string(255)->notNull(),
			'region_name_fr' => $this->string(255)->notNull(),
			'region_name_es' => $this->string(255)->notNull(),
			'region_name_ru' => $this->string(255)->notNull(),
			'region_name_zh' => $this->string(255)->notNull(),
			'region_name_ar' => $this->string(255)->notNull(),
			'PRIMARY KEY (region_code)',
		], $options);

		$this->createTable('{{%iso_country}}', [
			'alpha_3' => $this->char(3)->notNull(),
			'alpha_2' => $this->char(2)->notNull(),
			'numeric' => $this->char(3),
			'name_en' => $this->string(255)->notNull(),
			'name_fr' => $this->string(255)->notNull(),
			'name_es' => $this->string(255)->notNull(),
			'name_ru' => $this->string(255)->notNull(),
			'name_zh' => $this->string(255)->notNull(),
			'name_ar' => $this->string(255)->notNull(),
			'continent_code' => $this->char(2)->notNull(),
			'region_code' => $this->char(3),
			'sub_region_code' => $this->char(3),
			'intermediate_region_code' => $this->char(3),
			'PRIMARY KEY (alpha_2)',
		], $options);

		$this->createTable('{{%iso_language}}', [
			'iso639_3' => $this->char(3)->notNull(),
			'part2b' => $this->char(3),
			'part2t' => $this->char(3),
			'part1' => $this->char(2),
			'ref_name' => $this->string(255)->notNull(),
			'scope' => $this->char(1)->notNull(),
			'language_type' => $this->char(1)->notNull(),
			'level' => $this->string(255)->notNull(),
			'PRIMARY KEY (iso639_3)',
		], $options);

		$this->createTable('{{%iso_currency}}', [
			'iso4217' => $this->char(3)->notNull(),
			'numeric' => $this->char(3)->notNull(),
			'name_en' => $this->string(255)->notNull(),
			'name_es' => $this->string(255),
			'name_fr' => $this->string(255),
			'symbol' => $this->string(255)->notNull(),
			'suffix' => $this->boolean()->notNull(),
			'minor_unit' => $this->smallInteger(),
			'marked_as_fund' => $this->boolean()->notNull(),
			'PRIMARY KEY (iso4217)',
		], $options);

		$this->createTable('{{%iso_country_language}}', [
			'country_id' => $this->char(2)->notNull(),
			'iso639_3' => $this->char(3)->notNull(),
			'PRIMARY KEY (country_id, iso639_3)',
		], $options);

		$this->createTable('{{%iso_currency_country}}', [
			'iso4217' => $this->char(3)->notNull(),
			'country_id' => $this->char(2)->notNull(),
			'PRIMARY KEY (iso4217, country_id)',
		], $options);
		$this->createIndex('uq_iso_country_alpha_3', '{{%iso_country}}', 'alpha_3', true);
		$this->createIndex('uq_iso_country_numeric', '{{%iso_country}}', 'numeric', true);
		$this->createIndex('uq_iso_currency_numeric', '{{%iso_currency}}', 'numeric', true);
		$this->createIndex('idx_iso_region_parent_region', '{{%iso_region}}', 'parent_region');
		$this->addForeignKey('fk_iso_region_parent_region', '{{%iso_region}}', 'parent_region',
			'{{%iso_region}}', 'region_code', 'RESTRICT', 'RESTRICT');
		$this->createIndex('idx_iso_country_continent_code', '{{%iso_country}}', 'continent_code');
		$this->addForeignKey('fk_iso_country_continent_code', '{{%iso_country}}', 'continent_code',
			'{{%iso_continent}}', 'continent_code', 'RESTRICT', 'RESTRICT');
		$this->createIndex('idx_iso_country_region_code', '{{%iso_country}}', 'region_code');
		$this->addForeignKey('fk_iso_country_region_code', '{{%iso_country}}', 'region_code',
			'{{%iso_region}}', 'region_code', 'RESTRICT', 'RESTRICT');
		$this->createIndex('idx_iso_country_sub_region_code', '{{%iso_country}}', 'sub_region_code');
		$this->addForeignKey('fk_iso_country_sub_region_code', '{{%iso_country}}', 'sub_region_code',
			'{{%iso_region}}', 'region_code', 'RESTRICT', 'RESTRICT');
		$this->createIndex('idx_iso_country_intermediate_region_code', '{{%iso_country}}', 'intermediate_region_code');
		$this->addForeignKey('fk_iso_country_intermediate_region_code', '{{%iso_country}}', 'intermediate_region_code',
			'{{%iso_region}}', 'region_code', 'RESTRICT', 'RESTRICT');
		$this->addForeignKey('fk_iso_country_language_country_id', '{{%iso_country_language}}', 'country_id',
			'{{%iso_country}}', 'alpha_2', 'RESTRICT', 'RESTRICT');
		$this->createIndex('idx_iso_country_language_iso639_3', '{{%iso_country_language}}', 'iso639_3');
		$this->addForeignKey('fk_iso_country_language_iso639_3', '{{%iso_country_language}}', 'iso639_3',
			'{{%iso_language}}', 'iso639_3', 'RESTRICT', 'RESTRICT');
		$this->createIndex('idx_iso_currency_country_country_id', '{{%iso_currency_country}}', 'country_id');
		$this->addForeignKey('fk_iso_currency_country_country_id', '{{%iso_currency_country}}', 'country_id',
			'{{%iso_country}}', 'alpha_2', 'RESTRICT', 'RESTRICT');
		$this->addForeignKey('fk_iso_currency_country_iso4217', '{{%iso_currency_country}}', 'iso4217',
			'{{%iso_currency}}', 'iso4217', 'RESTRICT', 'RESTRICT');
	}

	public function safeDown()
	{
		$this->dropForeignKey('fk_iso_currency_country_iso4217', '{{%iso_currency_country}}');
		$this->dropForeignKey('fk_iso_currency_country_country_id', '{{%iso_currency_country}}');
		$this->dropForeignKey('fk_iso_country_language_iso639_3', '{{%iso_country_language}}');
		$this->dropForeignKey('fk_iso_country_language_country_id', '{{%iso_country_language}}');
		$this->dropForeignKey('fk_iso_country_intermediate_region_code', '{{%iso_country}}');
		$this->dropForeignKey('fk_iso_country_sub_region_code', '{{%iso_country}}');
		$this->dropForeignKey('fk_iso_country_region_code', '{{%iso_country}}');
		$this->dropForeignKey('fk_iso_country_continent_code', '{{%iso_country}}');
		$this->dropForeignKey('fk_iso_region_parent_region', '{{%iso_region}}');
		$this->dropTable('{{%iso_currency_country}}');
		$this->dropTable('{{%iso_country_language}}');
		$this->dropTable('{{%iso_currency}}');
		$this->dropTable('{{%iso_language}}');
		$this->dropTable('{{%iso_country}}');
		$this->dropTable('{{%iso_region}}');
		$this->dropTable('{{%iso_continent}}');
	}
}
