<?php

use yii\db\Migration;

class m261206_085639_import_sw_cts_category extends Migration
{
    // Snapshot of the reviewed sw_cts_category.tsv; no external file is needed.
    public function safeUp()
    {
        $table = '{{%cts_category}}';
        if ((new \yii\db\Query())->from($table)->exists($this->db)) {
            throw new \RuntimeException('Category import requires an empty contacts category table.');
        }

        $rows = [
            ['staff', 'Staff', 'Steppe West staff.', 1],
            ['public', 'Public', 'Some details may be used on the public side of the Steppe West website.', 1],
            ['unclear', 'Unclear', 'Categorisation is unclear.', 1],
            ['advocacy', 'Advocacy', null, 1],
            ['aid-organisation', 'Aid Organisation', null, 1],
            ['artist', 'Artist', null, 1],
            ['business', 'Business', null, 1],
            ['charity', 'Charity', null, 1],
            ['cultural-organisation', 'Cultural Organisation', null, 1],
            ['dance', 'Dance', null, 1],
            ['education-organisation', 'Education Organisation', null, 1],
            ['educator', 'Educator', null, 1],
            ['food', 'Food', null, 1],
            ['government', 'Government', null, 1],
            ['media', 'Media', null, 1],
            ['music', 'Music', null, 1],
            ['other', 'Other', null, 1],
            ['personal', 'Personal', null, 1],
            ['photographer', 'Photographer', null, 1],
            ['political', 'Political', null, 1],
            ['travel', 'Travel', null, 1],
            ['videographer', 'Videographer', null, 1],
            ['writer', 'Writer', null, 1],
        ];

        foreach ($rows as $index => &$row) {
            $row[] = $index + 1;
        }
        unset($row);

        $this->batchInsert($table, [
            'code', 'name', 'description', 'is_active', 'sort_order',
        ], $rows);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // Categories may be assigned or edited after import. Never delete them blindly.
        echo "Category import cannot be reverted automatically; preserve contact categorisation.\n";

        return false;
    }

}
