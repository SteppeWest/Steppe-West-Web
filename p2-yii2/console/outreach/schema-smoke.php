<?php
/** Isolated extension-schema checks; never loads a site DB configuration. */
require dirname(__DIR__, 2) . '/vendor/autoload.php';
require dirname(__DIR__, 2) . '/vendor/yiisoft/yii2/Yii.php';
require dirname(__DIR__) . '/migrations/m261206_160000_create_contact_outreach_table.php';
new yii\console\Application([
	'id' => 'outreach-schema-test', 'basePath' => __DIR__,
	'components' => ['cache' => ['class' => yii\caching\ArrayCache::class]],
]);

function requireFailure(callable $operation, string $label): void {
	try { $operation(); } catch (\yii\db\IntegrityException $expected) { return; }
	throw new RuntimeException('Expected database constraint failure: ' . $label);
}
foreach (['', 'test_'] as $prefix) {
	$db = new yii\db\Connection(['dsn' => 'sqlite::memory:', 'tablePrefix' => $prefix]);
	$db->open();
	$db->createCommand('PRAGMA foreign_keys=ON')->execute();
	$db->createCommand()->createTable('{{%cts_contact}}', ['id' => 'integer PRIMARY KEY'])->execute();
	$db->createCommand()->insert('{{%cts_contact}}', ['id' => 1])->execute();
	$db->createCommand()->insert('{{%cts_contact}}', ['id' => 2])->execute();
	$migration = new m261206_160000_create_contact_outreach_table(['db' => $db]);
	ob_start(); $migration->safeUp(); ob_end_clean();
	$insert = fn ($row) => $db->createCommand()->insert('{{%contact_outreach}}', $row)->execute();
	$insert(['contact_id' => 1, 'lead_id' => 'SW00001', 'legacy_check' => 0]);
	requireFailure(fn () => $insert(['contact_id' => 1]), 'shared key');
	requireFailure(fn () => $insert(['contact_id' => 2, 'lead_id' => 'SW00001']), 'lead ID');
	requireFailure(fn () => $insert(['contact_id' => 3]), 'foreign key');
	requireFailure(fn () => $insert(['contact_id' => 2, 'legacy_check' => 11]), 'legacy range');
	requireFailure(fn () => $db->createCommand(
		'INSERT INTO {{%contact_outreach}} ([[contact_id]], [[also_english]]) VALUES (2, 2)'
	)->execute(), 'boolean');
	ob_start(); $refused = $migration->safeDown(); ob_end_clean();
	if ($refused !== false) { throw new RuntimeException('Populated rollback allowed.'); }
	$db->createCommand()->delete('{{%cts_contact}}', ['id' => 1])->execute();
	if ((new yii\db\Query())->from('{{%contact_outreach}}')->exists($db)) {
		throw new RuntimeException('Owned extension did not cascade.');
	}
	ob_start(); $migration->safeDown(); ob_end_clean();
}
echo "PASS: outreach shared primary key, unique public IDs, foreign key, checks, cascade, protected rollback and two prefixes.\n";
