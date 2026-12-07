<?php

use yii\db\Migration;

class m261206_173537_import_sw_cts_contact_category extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $table = '{{%cts_contact_category}}';
        if ((new \yii\db\Query())->from($table)->exists($this->db)) {
            throw new \RuntimeException('Category-assignment import requires an empty target.');
        }
        $directory = getenv('SW_CONTACT_IMPORT_DIR');
        $bytes = $directory ? @file_get_contents($directory . '/sw_cts_contact_category.tsv') : false;
        if ($bytes === false || !hash_equals(
            'bac956d226bec5e712ee654bd1d68afd5d3825055378cd96ae845709c865a58d', hash('sha256', $bytes)
        )) {
            throw new \RuntimeException('Set SW_CONTACT_IMPORT_DIR to the exact reviewed category-assignment TSV export.');
        }
        $stream = fopen('php://memory', 'r+');
        fwrite($stream, $bytes); rewind($stream);
        if (fgetcsv($stream, 0, "\t", '"', '') !== ['contact_id', 'category_id']) {
            throw new \RuntimeException('Unexpected category-assignment columns.');
        }
        $rows = []; $seen = [];
        $snapshot = json_decode(file_get_contents(dirname(__DIR__) . '/outreach/contact-import-references.json'), true, 512, JSON_THROW_ON_ERROR);
        $categories = array_column($snapshot['cts_category'], null, 'id');
        while (($values = fgetcsv($stream, 0, "\t", '"', '')) !== false) {
            if (count($values) !== 2 || !preg_match('/^[1-9][0-9]*$/D', $values[0])
                || !preg_match('/^[1-9][0-9]*$/D', $values[1])) {
                throw new \RuntimeException('Invalid category-assignment IDs.');
            }
            [$contact, $category] = array_map('intval', $values);
            $key = $contact . ':' . $category;
            if (isset($seen[$key])) throw new \RuntimeException('Duplicate category assignment.');
            $seen[$key] = true;
            if (!(new \yii\db\Query())->from('{{%cts_contact}}')->where(['id' => $contact])->exists($this->db)) {
                throw new \RuntimeException('Missing contact reference: ' . $contact);
            }
            $actual = (new \yii\db\Query())->from('{{%cts_category}}')->where(['id' => $category])->one($this->db);
            $expected = $categories[$category] ?? null;
            if (!$actual || !$expected || $actual['code'] !== $expected['code'] || $actual['name'] !== $expected['name']) {
                throw new \RuntimeException('Missing or changed category reference: ' . $category);
            }
            $rows[] = [$contact, $category];
        }
        fclose($stream);
        if (count($rows) !== 48) throw new \RuntimeException('Unexpected category-assignment count.');
        // Preflight completes before inserting; safeUp is wrapped in one transaction.
        $this->batchInsert($table, ['contact_id', 'category_id'], $rows);
        echo "Imported 48 category assignments only; contacts, categories, outreach and channels were not modified.\n";
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        echo "Category assignments cannot be reverted automatically; preserve subsequent edits.\n";

        return false;
    }

}
