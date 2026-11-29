<?php

use yii\db\Migration;

class m261129_162514_create_iso_tables extends Migration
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
		echo "m261129_162514_create_iso_tables cannot be reverted.\n";

		return false;
	}

	/*
	// Use up()/down() to run migration code without a transaction.
	public function up()
	{

	}

	public function down()
	{
		echo "m261129_162514_create_iso_tables cannot be reverted.\n";

		return false;
	}
	*/
}
