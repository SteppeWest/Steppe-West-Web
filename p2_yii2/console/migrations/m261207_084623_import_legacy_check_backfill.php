<?php

use yii\db\Migration;

class m261207_084623_import_legacy_check_backfill extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {

    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        echo "m261207_084623_import_legacy_check_backfill cannot be reverted.\n";

        return false;
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m261207_084623_import_legacy_check_backfill cannot be reverted.\n";

        return false;
    }
    */
}
