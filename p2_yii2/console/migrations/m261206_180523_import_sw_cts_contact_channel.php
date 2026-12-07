<?php

use yii\db\Migration;

class m261206_180523_import_sw_cts_contact_channel extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $table = '{{%cts_contact_channel}}';
        if ((new \yii\db\Query())->from($table)->exists($this->db)) {
            throw new \RuntimeException('Channel import requires an empty target.');
        }
        if ($this->db->driverName === 'mysql'
            && $this->db->createCommand('SELECT @@character_set_client')->queryScalar() !== 'utf8mb4') {
            throw new \RuntimeException('Use a utf8mb4 database connection.');
        }
        $directory = getenv('SW_CONTACT_IMPORT_DIR');
        $bytes = $directory ? @file_get_contents($directory . '/sw_cts_contact_channel.tsv') : false;
        if ($bytes === false || !hash_equals(
            '1636f0059c2fe526a279fe75dee0479ffc329cd8952aa8eb990ab45c025c85ca', hash('sha256', $bytes)
        )) {
            throw new \RuntimeException('Set SW_CONTACT_IMPORT_DIR to the exact reviewed channel TSV export.');
        }
        $stream = fopen('php://memory', 'r+'); fwrite($stream, $bytes); rewind($stream);
        $header = fgetcsv($stream, 0, "\t", '"', '');
        $expectedHeader = ['contact_id','channel_type_id','value','display_value','label','is_active',
            'sort_order','last_verified_at','notes','created_at','updated_at','created_by','updated_by'];
        if ($header !== $expectedHeader) throw new \RuntimeException('Unexpected channel TSV columns.');
        $schema = $this->db->getTableSchema($table);
        $snapshot = json_decode(file_get_contents(dirname(__DIR__) . '/outreach/contact-import-references.json'), true, 512, JSON_THROW_ON_ERROR);
        $expectedTypes = array_column($snapshot['cts_channel_type'], null, 'id');
        $types = (new \yii\db\Query())->from('{{%cts_channel_type}}')->indexBy('id')->all($this->db);
        $contactIds = array_fill_keys((new \yii\db\Query())->select('id')->from('{{%cts_contact}}')->column($this->db), true);
        $records = []; $seen = []; $facebook = []; $now = time();
        while (($values = fgetcsv($stream, 0, "\t", '"', '')) !== false) {
            if (count($values) > count($header)) throw new \RuntimeException('Overwide channel TSV row.');
            $source = array_combine($header, array_pad($values, count($header), ''));
            $record = [];
            foreach ($source as $key => $value) {
                $column = $schema->columns[$key];
                if ($value === '') {
                    $record[$key] = null;
                } elseif (in_array($column->type, ['integer','smallint','bigint','boolean'], true)) {
                    if (!preg_match('/^[0-9]+$/D', $value)
                        || ($column->type === 'boolean' && !in_array($value, ['0','1'], true))) {
                        throw new \RuntimeException('Invalid channel integer/boolean: ' . $key);
                    }
                    $record[$key] = (int)$value;
                } else {
                    if ($column->size && mb_strlen($value, 'UTF-8') > $column->size) {
                        throw new \RuntimeException('Channel value too long: ' . $key);
                    }
                    $record[$key] = $value;
                }
            }
            $id = $record['contact_id']; $typeId = $record['channel_type_id'];
            if (!$id || !isset($contactIds[$id])) throw new \RuntimeException('Missing channel contact reference.');
            $type = $types[$typeId] ?? null; $expected = $expectedTypes[$typeId] ?? null;
            if (!$type || !$expected) throw new \RuntimeException('Missing channel type reference.');
            foreach (['code','name','value_kind'] as $key) {
                if ($type[$key] !== $expected[$key]) throw new \RuntimeException('Changed channel type reference.');
            }
            $value = $record['value'];
            if ($value === null || trim($value) !== $value) throw new \RuntimeException('Missing or untrimmed channel value.');
            if ($type['value_kind'] === 'url' && (!filter_var($value, FILTER_VALIDATE_URL)
                || !in_array(strtolower(parse_url($value, PHP_URL_SCHEME) ?? ''), ['http','https'], true))) {
                throw new \RuntimeException('Invalid channel URL.');
            }
            if ($type['value_kind'] === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                throw new \RuntimeException('Invalid channel email.');
            }
            if ($type['value_kind'] === 'phone') {
                if (!preg_match('/^\+[1-9][0-9]{1,14}$/D', $value)) throw new \RuntimeException('Invalid channel phone format.');
                if ($record['display_value'] !== null
                    && preg_replace('/[^+0-9]/', '', $record['display_value']) !== $value) {
                    throw new \RuntimeException('Phone display value does not match canonical value.');
                }
            }
            $key = json_encode([$id, $typeId, $value], JSON_THROW_ON_ERROR);
            if (isset($seen[$key])) throw new \RuntimeException('Duplicate channel.');
            $seen[$key] = true;
            if ($type['code'] === 'facebook') {
                $url = strtolower(rtrim($value, '/'));
                if (isset($facebook[$url])) throw new \RuntimeException('Shared Facebook URL requires review.');
                $facebook[$url] = true;
            }
            $record['is_active'] ??= 1;
            $record['sort_order'] ??= 0;
            $record['created_at'] ??= $now;
            $record['updated_at'] ??= $now;
            // Verification remains unknown; importing a channel does not verify it.
            $records[] = $record;
        }
        fclose($stream);
        if (count($records) !== 2126) throw new \RuntimeException('Unexpected channel count.');
        // All preflight checks precede inserts; Yii wraps safeUp in one transaction.
        foreach ($records as $record) $this->db->createCommand()->insert($table, $record)->execute();
        echo "Imported 2,126 channels only; contacts, outreach, categories and assignments were not modified.\n";
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        echo "Channel import cannot be reverted automatically; preserve subsequent edits.\n";

        return false;
    }

}
