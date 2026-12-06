<?php

use yii\db\Migration;

class m261206_092133_import_sw_cts_channel_type extends Migration
{
    // Snapshot of the reviewed sw_cts_channel_type.tsv; no external file is needed.
    public function safeUp()
    {
        $table = '{{%cts_channel_type}}';
        if ((new \yii\db\Query())->from($table)->exists($this->db)) {
            throw new \RuntimeException('Channel type import requires an empty contacts channel type table.');
        }

        $this->batchInsert($table, [
            'code', 'name', 'value_kind', 'is_active', 'sort_order',
        ], [
            ['email', 'Email', 'email', 1, 100],
            ['website', 'Website', 'url', 1, 110],
            ['bluesky', 'Bluesky', 'url', 1, 200],
            ['facebook', 'Facebook', 'url', 1, 210],
            ['instagram', 'Instagram', 'url', 1, 220],
            ['threads', 'Threads', 'url', 1, 230],
            ['tiktok', 'TikTok', 'url', 1, 240],
            ['twitter', 'X/Twitter', 'url', 1, 250],
            ['substack', 'Substack', 'url', 1, 300],
            ['youtube', 'YouTube', 'url', 1, 310],
            ['reddit', 'Reddit', 'url', 1, 400],
            ['phone', 'Phone', 'phone', 1, 500],
            ['signal', 'Signal', 'text', 1, 510],
            ['telegram', 'Telegram', 'text', 1, 520],
            ['viber', 'Viber', 'phone', 1, 530],
            ['whatsapp', 'WhatsApp', 'text', 1, 540],
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // Channel types may be used or edited after import. Never delete them blindly.
        echo "Channel type import cannot be reverted automatically; preserve contact channels.\n";

        return false;
    }

}
