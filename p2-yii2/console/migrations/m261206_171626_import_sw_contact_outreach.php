<?php

use yii\db\Migration;

class m261206_171626_import_sw_contact_outreach extends Migration
{
    private const SOURCE_HASH = 'b4fd5136c334dd07a5403a529058d089d4b4a1cfd8ef479e18bd0df79066fad9';
    private const CONTACT_HASH = '4b375d318382d5dc76356dbc2cb7ec9594d6714d8e382aa6d2afdc3009aa589e';
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $table = '{{%contact_outreach}}';
        if ((new \yii\db\Query())->from($table)->exists($this->db)) {
            throw new \RuntimeException('Outreach import requires an empty target.');
        }
        if ($this->db->driverName === 'mysql') {
            $charset = $this->db->createCommand('SELECT @@character_set_client')->queryScalar();
            if ($charset !== 'utf8mb4') throw new \RuntimeException('Use a utf8mb4 database connection.');
        }
        $directory = getenv('SW_CONTACT_IMPORT_DIR');
        $bytes = $directory ? @file_get_contents($directory . '/sw_contact_outreach.tsv') : false;
        if ($bytes === false || !hash_equals(self::SOURCE_HASH, hash('sha256', $bytes))) {
            throw new \RuntimeException('Set SW_CONTACT_IMPORT_DIR to the exact reviewed outreach TSV export.');
        }
        $stream = fopen('php://memory', 'r+');
        fwrite($stream, $bytes); rewind($stream);
        $header = fgetcsv($stream, 0, "\t", '"', '');
        $schema = $this->db->getTableSchema($table);
        if (!$header || count($header) !== count(array_unique($header))
            || array_diff($header, array_keys($schema->columns))
            || array_diff(array_keys($schema->columns), $header)) {
            throw new \RuntimeException('Unexpected outreach TSV columns.');
        }
        $records = []; $ids = []; $leads = []; $now = time();
        while (($values = fgetcsv($stream, 0, "\t", '"', '')) !== false) {
            if (count($values) > count($header)) throw new \RuntimeException('Overwide TSV row.');
            $source = array_combine($header, array_pad($values, count($header), ''));
            $record = [];
            foreach ($source as $key => $value) {
                $column = $schema->columns[$key];
                if ($value === '') {
                    $record[$key] = null;
                } elseif (in_array($column->type, ['integer','smallint','bigint','boolean'], true)) {
                    if (!preg_match('/^[0-9]+$/D', $value)
                        || ($column->type === 'boolean' && !in_array($value, ['0','1'], true))) {
                        throw new \RuntimeException('Invalid outreach integer/boolean: ' . $key);
                    }
                    $record[$key] = (int)$value;
                } else {
                    if ($column->size && mb_strlen($value, 'UTF-8') > $column->size) {
                        throw new \RuntimeException('Outreach value too long: ' . $key);
                    }
                    $record[$key] = $value;
                }
            }
            $id = $record['contact_id']; $lead = $record['lead_id'];
            if (!$id || isset($ids[$id]) || !$lead || !preg_match('/^SW[0-9]{5,}$/D', $lead) || isset($leads[$lead])) {
                throw new \RuntimeException('Invalid or duplicate outreach contact/lead ID.');
            }
            $ids[$id] = true; $leads[$lead] = true;
            if ($record['source_index'] !== null && $record['source_index'] < 1) throw new \RuntimeException('Invalid source index.');
            if ($record['legacy_check'] !== null && $record['legacy_check'] > 10) throw new \RuntimeException('Invalid legacy check.');
            if ($record['source_date'] !== null) {
                $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $record['source_date']);
                if (!$date || $date->format('Y-m-d') !== $record['source_date']) throw new \RuntimeException('Invalid source date.');
            }
            if ($record['scope_tier_code'] !== null && !in_array($record['scope_tier_code'], [
                'central_asia','wider_turkic_mongol','diaspora_home_language','diaspora_english','peripheral','uncategorised',
            ], true)) throw new \RuntimeException('Invalid scope tier.');
            $record['created_at'] ??= $now;
            $record['updated_at'] ??= $now;
            $record['source_file_sha256'] ??= self::SOURCE_HASH;
            $record['source_row_number'] ??= count($records) + 2;
            $record['source_data'] ??= json_encode($source, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            foreach (['source_data','review_flags'] as $key) {
                if ($record[$key] !== null) {
                    $decoded = json_decode($record[$key], true, 512, JSON_THROW_ON_ERROR);
                    if ($this->db->driverName === 'mysql') $record[$key] = new \yii\db\JsonExpression($decoded);
                }
            }
            $records[] = $record;
        }
        fclose($stream);
        if (count($records) !== 2056) throw new \RuntimeException('Unexpected outreach record count.');

        // Checked identities, not merely existing integers: guard against wrong-database mappings.
        $contacts = (new \yii\db\Query())->select(['id','display_name','raw_name','primary_language_id','place_id','notes'])
            ->from('{{%cts_contact}}')->where(['id' => array_keys($ids)])->orderBy('id')->all($this->db);
        foreach ($contacts as &$contact) foreach ($contact as &$value) {
            if ($value !== null) $value = (string)$value;
        }
        unset($contact, $value);
        $hash = hash('sha256', json_encode($contacts, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        if (count($contacts) !== 2056 || !hash_equals(self::CONTACT_HASH, $hash)) {
            throw new \RuntimeException('Contact identities/IDs have changed; review outreach mappings before importing.');
        }
        // All validation precedes inserts; Yii wraps safeUp in one transaction.
        foreach ($records as $record) $this->db->createCommand()->insert($table, $record)->execute();
        echo "Imported 2,056 outreach records only; contacts, category assignments and channels were not modified.\n";

    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        echo "Outreach import cannot be reverted automatically; preserve subsequent edits.\n";

        return false;
    }

}
