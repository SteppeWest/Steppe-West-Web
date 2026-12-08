<?php
/** Reads private TSVs but writes only isolated in-memory SQLite databases. */
require dirname(__DIR__, 2) . '/vendor/autoload.php';
require dirname(__DIR__, 2) . '/vendor/yiisoft/yii2/Yii.php';
require dirname(__DIR__, 2) . '/vendor/p2made/p2y2-contacts/migrations/m261202_120000_create_contacts_tables.php';
require dirname(__DIR__) . '/migrations/m261206_160000_create_contact_outreach_table.php';
require dirname(__DIR__) . '/migrations/m261206_143602_import_sw_cts_contacts.php';
new yii\console\Application(['id' => 'contact-import-test', 'basePath' => __DIR__]);
if (!getenv('SW_CONTACT_IMPORT_DIR')) throw new RuntimeException('Set SW_CONTACT_IMPORT_DIR to the reviewed TSV directory.');
$refs = json_decode(file_get_contents(__DIR__ . '/contact-import-references.json'), true, 512, JSON_THROW_ON_ERROR);
function ensure(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}
function rejected(callable $fn, string $message): void {
    try { $fn(); } catch (RuntimeException $e) {
        ensure(str_contains($e->getMessage(), $message), 'Unexpected refusal: ' . $e->getMessage());
        return;
    }
    throw new RuntimeException('Expected refusal: ' . $message);
}
foreach (['', 'sw_'] as $prefix) {
    $db = new yii\db\Connection(['dsn' => 'sqlite::memory:', 'tablePrefix' => $prefix]);
    $db->open();
    $db->createCommand('PRAGMA foreign_keys=ON')->execute();
    $db->createCommand()->createTable('{{%iso_country}}', ['alpha_2' => 'CHAR(2) PRIMARY KEY'])->execute();
    $db->createCommand()->createTable('{{%iso_language}}', ['iso639_3' => 'CHAR(3) PRIMARY KEY'])->execute();
    foreach (array_unique(array_column($refs['cts_place'], 'country_code')) as $code) {
        $db->createCommand()->insert('{{%iso_country}}', ['alpha_2' => $code])->execute();
    }
    foreach ($refs['cts_language'] as $r) if ($r['iso639_3']) {
        $db->createCommand()->insert('{{%iso_language}}', ['iso639_3' => $r['iso639_3']])->execute();
    }
    ob_start();
    (new m261202_120000_create_contacts_tables(['db' => $db]))->safeUp();
    (new m261206_160000_create_contact_outreach_table(['db' => $db]))->safeUp();
    ob_end_clean();
    foreach ($refs as $table => $rows) foreach ($rows as $row) {
        $db->createCommand()->insert('{{%' . $table . '}}', $row)->execute();
    }
    $migration = new m261206_143602_import_sw_cts_contacts(['db' => $db]);
    $directory = getenv('SW_CONTACT_IMPORT_DIR');
    putenv('SW_CONTACT_IMPORT_DIR=' . __DIR__);
    rejected(fn () => $migration->safeUp(), 'Missing or changed reviewed export');
    putenv('SW_CONTACT_IMPORT_DIR=' . $directory);
    // No writes occur on a reference-ID mismatch.
    $db->createCommand()->update('{{%cts_place}}', ['name' => 'Changed'], ['id' => 1])->execute();
    rejected(fn () => $migration->safeUp(), 'Changed reference mapping');
    ensure(!(new yii\db\Query())->from('{{%cts_contact}}')->exists($db), 'Preflight inserted contacts');
    $db->createCommand()->update('{{%cts_place}}', ['name' => $refs['cts_place'][0]['name']], ['id' => 1])->execute();
    // An insert-time failure must roll back contacts and all their children.
    $db->pdo->exec('CREATE TRIGGER fail_channel BEFORE INSERT ON ' . $prefix . 'cts_contact WHEN (SELECT COUNT(*) FROM ' . $prefix . 'cts_contact) > 2 BEGIN SELECT RAISE(ABORT, \'test failure\'); END');
    $transaction = $db->beginTransaction();
    ob_start();
    try { $migration->safeUp(); throw new RuntimeException('Expected insert failure'); }
    catch (yii\db\IntegrityException $expected) { $transaction->rollBack(); }
    finally { ob_end_clean(); }
    foreach (['cts_contact','contact_outreach','cts_contact_category','cts_contact_channel'] as $table) {
        ensure(!(new yii\db\Query())->from('{{%' . $table . '}}')->exists($db), 'Partial import after rollback');
    }
    $db->createCommand('DROP TRIGGER fail_channel')->execute();
    ob_start();
    ensure($migration->up() !== false, 'Migration failed');
    ob_end_clean();
    foreach (['cts_contact'=>2058,'contact_outreach'=>0,'cts_contact_category'=>0,'cts_contact_channel'=>0] as $table=>$count) {
        ensure((int)(new yii\db\Query())->from('{{%' . $table . '}}')->count('*', $db) === $count, 'Count mismatch: ' . $table);
    }
    // Compare every exported field after documented defaults and generated links.
    $contacts = (new yii\db\Query())->from('{{%cts_contact}}')->orderBy('id')->all($db);
    $ids = [];
    $file = fopen(getenv('SW_CONTACT_IMPORT_DIR') . '/sw_cts_contact.tsv', 'r');
    $h = fgetcsv($file, 0, "\t", '"', '');
    $source = [];
    while (($r = fgetcsv($file, 0, "\t", '"', '')) !== false) {
        $row = array_combine($h, array_pad($r, count($h), ''));
        $source[$row['SWID']] = $row;
    }
    fclose($file);
    $order = array_unique(array_merge(['SW0000-1','SW0000-2'], array_keys($source)));
    foreach (array_values($order) as $index => $swid) {
        $actual = $contacts[$index]; $ids[$swid] = $actual['id'];
        foreach ($source[$swid] as $field=>$v) {
            if (in_array($field, ['SWID','id','kind','created_at','updated_at'], true)) continue;
            $v = $v === '' ? null : $v;
            if ($field === 'is_active' && $v === null) $v = 1;
            ensure(($actual[$field] === null && $v === null) || ($v !== null && (string)$actual[$field] === (string)$v), 'Contact field mismatch: ' . $field);
        }
        ensure($actual['kind'] === (in_array($swid,['SW0000-1','SW0000-2'],true)?'person':'unknown'), 'Kind mismatch');
    }
    rejected(fn () => $migration->safeUp(), 'empty target');
    ob_start(); ensure($migration->safeDown() === false, 'Unsafe rollback'); ob_end_clean();
    echo "PASS: prefix '$prefix', all contact fields including Unicode, staff-first order, references, rollback, guards; dependent tables untouched.\n";
}
