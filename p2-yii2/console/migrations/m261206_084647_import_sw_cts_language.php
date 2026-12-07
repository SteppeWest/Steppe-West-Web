<?php

use yii\db\Migration;

class m261206_084647_import_sw_cts_language extends Migration
{
    // Snapshot of the reviewed sw_cts_language.tsv; no external file is needed.
    public function safeUp()
    {
        $table = '{{%cts_language}}';
        if ((new \yii\db\Query())->from($table)->exists($this->db)) {
            throw new \RuntimeException('Language import requires an empty contacts language table.');
        }

        $rows = [
            ['aze', 'Azerbaijani'],
            ['bak', 'Bashkir'],
            ['bal', 'Baluchi'],
            ['bua', 'Buriat'],
            ['bul', 'Bulgarian'],
            ['ces', 'Czech'],
            ['che', 'Chechen'],
            ['crh', 'Crimean Tatar'],
            ['deu', 'German'],
            ['eng', 'English'],
            ['fas', 'Persian'],
            ['heb', 'Hebrew'],
            ['hun', 'Hungarian'],
            ['ind', 'Indonesian'],
            ['jpn', 'Japanese'],
            ['kat', 'Georgian'],
            ['kaz', 'Kazakh'],
            ['kir', 'Kirghiz'],
            ['lav', 'Latvian'],
            ['mon', 'Mongolian'],
            ['nld', 'Dutch'],
            ['pol', 'Polish'],
            ['por', 'Portuguese'],
            ['pus', 'Pashto'],
            ['rus', 'Russian'],
            ['sah', 'Yakut'],
            ['spa', 'Castilian'],
            ['tat', 'Tatar'],
            ['tgk', 'Tajik'],
            ['tuk', 'Turkmen'],
            ['tur', 'Turkish'],
            ['tyv', 'Tuvinian'],
            ['uig', 'Uighur'],
            ['ukr', 'Ukrainian'],
            ['uzb', 'Uzbek'],
            ['xal', 'Kalmyk'],
            ['zho', 'Chinese'],
        ];

        $codes = array_column($rows, 0);
        $available = (new \yii\db\Query())->select('iso639_3')
            ->from('{{%iso_language}}')->where(['iso639_3' => $codes])
            ->column($this->db);
        $missing = array_diff($codes, $available);
        if ($missing) {
            throw new \RuntimeException('Missing ISO language references: ' . implode(', ', $missing));
        }

        $data = [];
        foreach ($rows as [$code, $name]) {
            $data[] = [$code, $name, 'language', $code, $code === 'spa' ? 'Spanish' : null, 1];
        }
        $data[] = [
            'turkic', 'Turkic', 'family', null,
            'Unidentified but believed to be a Turkic language.', 1,
        ];
        $data[] = [
            'unclear', 'Unclear', 'unresolved', null,
            'Language identification is unclear.', 1,
        ];

        $this->batchInsert($table, [
            'code', 'name', 'kind', 'iso639_3', 'description', 'is_active',
        ], $data);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // Languages may be referenced or edited after import. Never delete them blindly.
        echo "Language import cannot be reverted automatically; preserve dependent contacts.\n";

        return false;
    }

}
