<?php

use yii\db\Migration;

class m261206_143602_import_sw_cts_contacts extends Migration
{
    private const FILES = [
        'cts_contact' => ['sw_cts_contact.tsv', '78a6255cfb3a2d17c8a3413d8e7db3494897942715e47203ac54da3b5773430f', 2058],
    ];

    public function safeUp()
    {
        if ($this->db->driverName === 'mysql') {
            $connection = $this->db->createCommand(
                'SELECT @@character_set_client AS client, @@character_set_connection AS connection_charset'
            )->queryOne();
            if ($connection['client'] !== 'utf8mb4' || $connection['connection_charset'] !== 'utf8mb4') {
                throw new \RuntimeException('Contacts import requires a utf8mb4 database connection.');
            }
        }
        // Private source records stay outside version control. Never fetch a live URL.
        $directory = getenv('SW_CONTACT_IMPORT_DIR');
        if (!$directory || !is_dir($directory)) {
            throw new \RuntimeException('Set SW_CONTACT_IMPORT_DIR to the directory containing the reviewed contacts TSV export.');
        }
        $data = [];
        foreach (self::FILES as $table => [$filename, $hash, $count]) {
            if ((new \yii\db\Query())->from('{{%' . $table . '}}')->exists($this->db)) {
                throw new \RuntimeException('Import requires an empty target: ' . $table);
            }
            $data[$table] = $this->readTsv($directory . DIRECTORY_SEPARATOR . $filename, $hash, $count);
        }
        $this->checkReferences();

        $contacts = [];
        $now = time();
        foreach ($data['cts_contact'] as $row) {
            $swid = $row['SWID'];
            if ($swid === '' || isset($contacts[$swid])) {
                throw new \RuntimeException('Missing or duplicate contact SWID.');
            }
            if ($row['id'] !== '') {
                throw new \RuntimeException('Contact IDs must be generated, not copied from SWIDs.');
            }
            $record = $this->record('cts_contact', $row, ['SWID', 'id']);
            $record['kind'] ??= in_array($swid, ['SW0000-1', 'SW0000-2'], true) ? 'person' : 'unknown';
            $record['is_active'] ??= 1;
            $this->audit($record, $now);
            if (!in_array($record['kind'], ['person', 'organisation', 'unknown'], true) || !$record['display_name']) {
                throw new \RuntimeException('Invalid contact identity: ' . $swid);
            }
            $this->foreignKey('cts_language', $record['primary_language_id']);
            $this->foreignKey('cts_place', $record['place_id']);
            $contacts[$swid] = $record;
        }
        foreach (['SW0000-1', 'SW0000-2'] as $staff) {
            if (!isset($contacts[$staff])) {
                throw new \RuntimeException('Missing staff contact: ' . $staff);
            }
        }

        // Preflight completes before any insert. Yii wraps safeUp in one transaction.
        // Staff are inserted first, independently of sorting or public lead numbers.
        $order = array_unique(array_merge(['SW0000-1', 'SW0000-2'], array_keys($contacts)));
        $ids = [];
        foreach ($order as $swid) {
            $this->db->createCommand()->insert('{{%cts_contact}}', $contacts[$swid])->execute();
            $ids[$swid] = (int) $this->db->getLastInsertID();
        }
        echo sprintf("Imported %d contacts only. Outreach, categories and channels were not modified.\n", count($contacts));
    }

    private function readTsv(string $filename, string $expectedHash, int $expectedCount): array
    {
        $bytes = @file_get_contents($filename);
        if ($bytes === false || !hash_equals($expectedHash, hash('sha256', $bytes))) {
            throw new \RuntimeException('Missing or changed reviewed export: ' . basename($filename));
        }
        $stream = fopen('php://memory', 'r+');
        fwrite($stream, $bytes);
        rewind($stream);
        $header = fgetcsv($stream, 0, "\t", '"', '');
        if (!$header || count(array_unique($header)) !== count($header)) {
            throw new \RuntimeException('Invalid TSV header.');
        }
        $rows = [];
        while (($values = fgetcsv($stream, 0, "\t", '"', '')) !== false) {
            if (count($values) > count($header)) {
                throw new \RuntimeException('Overwide TSV row.');
            }
            $rows[] = array_combine($header, array_pad($values, count($header), ''));
        }
        fclose($stream);
        if (count($rows) !== $expectedCount) {
            throw new \RuntimeException('Unexpected TSV record count.');
        }
        return $rows;
    }

    private function checkReferences(): void
    {
        $expected = json_decode(file_get_contents(dirname(__DIR__) . '/outreach/contact-import-references.json'), true, 512, JSON_THROW_ON_ERROR);
        foreach (['cts_language', 'cts_place'] as $table) {
            $rows = $expected[$table];
            foreach ($rows as $row) {
                $actual = (new \yii\db\Query())->select(array_keys($row))
                    ->from('{{%' . $table . '}}')->where(['id' => $row['id']])->one($this->db);
                if (!$actual) {
                    throw new \RuntimeException('Missing reference: ' . $table . ':' . $row['id']);
                }
                foreach ($row as $key => $value) {
                    if (($value === null) !== ($actual[$key] === null)
                        || ($value !== null && (string) $value !== (string) $actual[$key])) {
                        throw new \RuntimeException('Changed reference mapping: ' . $table . ':' . $row['id']);
                    }
                }
            }
        }
    }

    private function record(string $table, array $source, array $skip): array
    {
        $schema = $this->db->getTableSchema('{{%' . $table . '}}');
        $record = [];
        foreach ($source as $field => $value) {
            if (in_array($field, $skip, true)) {
                continue;
            }
            $column = $schema->columns[$field] ?? null;
            if (!$column) {
                throw new \RuntimeException('Unknown import column: ' . $table . '.' . $field);
            }
            // Empty cells mean null/default; never interpret arbitrary literal "NULL" text.
            if ($value === '') {
                $record[$field] = null;
            } elseif (in_array($column->type, ['integer', 'smallint', 'bigint', 'boolean'], true)) {
                if (!preg_match('/^-?[0-9]+$/D', $value)
                    || ($column->type === 'boolean' && !in_array($value, ['0', '1'], true))) {
                    throw new \RuntimeException('Invalid integer/boolean: ' . $table . '.' . $field);
                }
                $record[$field] = (int) $value;
            } else {
                if ($column->size && mb_strlen($value, 'UTF-8') > $column->size) {
                    throw new \RuntimeException('Value too long: ' . $table . '.' . $field);
                }
                $record[$field] = $value;
            }
        }
        return $record;
    }

    private function audit(array &$record, int $now): void
    {
        $record['created_at'] ??= $now;
        $record['updated_at'] ??= $now;
    }

    private function foreignKey(string $table, $id, bool $nullable = true): ?array
    {
        if ($id === null && $nullable) {
            return null;
        }
        $row = (new \yii\db\Query())->from('{{%' . $table . '}}')->where(['id' => $id])->one($this->db);
        if (!$row) {
            throw new \RuntimeException('Invalid foreign key: ' . $table);
        }
        return $row;
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        echo "Contact import cannot be reverted automatically; preserve subsequently edited records.\n";

        return false;
    }

}
