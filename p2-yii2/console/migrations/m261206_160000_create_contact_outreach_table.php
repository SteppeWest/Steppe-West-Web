<?php

use yii\db\Migration;

/** Steppe West-only outreach facet. Does not alter package or legacy contacts. */
class m261206_160000_create_contact_outreach_table extends Migration
{
	public function safeUp()
	{
		if ($this->db->getTableSchema('{{%cts_contact}}', true) === null) {
			throw new RuntimeException('Apply the p2y2-contacts migration first.');
		}
		if ($this->db->getTableSchema('{{%contact_outreach}}', true) !== null) {
			throw new RuntimeException('Refusing to replace an existing outreach table.');
		}
		$options = $this->db->driverName === 'mysql'
			? 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB' : null;
		$this->createTable('{{%contact_outreach}}', [
			'contact_id' => $this->integer()->notNull(),
			'lead_id' => $this->string(16)->unique(),
			'source_platform' => $this->string(64),
			'source_index' => $this->integer(),
			'source_date' => $this->date(),
			'legacy_check' => $this->smallInteger(),
			'workflow_status_code' => $this->string(64),
			'scope_tier_code' => $this->string(64),
			'content_fit_code' => $this->string(64),
			'english_gap_code' => $this->string(64),
			'contactability_code' => $this->string(64),
			'priority_code' => $this->string(64),
			'also_english' => $this->boolean(),
			'source_file_sha256' => $this->char(64),
			'source_row_number' => $this->integer(),
			'source_data' => $this->json(),
			'review_flags' => $this->json(),
			'created_at' => $this->integer(),
			'updated_at' => $this->integer(),
			'created_by' => $this->string(64),
			'updated_by' => $this->string(64),
			'PRIMARY KEY ([[contact_id]])',
			'CHECK (legacy_check IS NULL OR legacy_check BETWEEN 0 AND 10)',
			'CHECK (also_english IS NULL OR also_english IN (0, 1))',
			'CHECK (source_index IS NULL OR source_index > 0)',
			'CHECK (source_row_number IS NULL OR source_row_number > 1)',
			'FOREIGN KEY ([[contact_id]]) REFERENCES {{%cts_contact}} ([[id]]) ON DELETE CASCADE ON UPDATE RESTRICT',
		], $options);
		$this->createIndex('ix_contact_outreach_source', '{{%contact_outreach}}', ['source_platform', 'source_index']);
		$this->createIndex('ix_contact_outreach_workflow', '{{%contact_outreach}}', 'workflow_status_code');
		$this->createIndex('ix_contact_outreach_scope', '{{%contact_outreach}}', 'scope_tier_code');
	}

	public function safeDown()
	{
		if ((new \yii\db\Query())->from('{{%contact_outreach}}')->exists($this->db)) {
			echo "Refusing to drop populated outreach data. Export and review a separate rollback plan first.\n";
			return false;
		}
		$this->dropTable('{{%contact_outreach}}');
	}
}
