<?php
/** Private TSV input; writes isolated in-memory SQLite only. */
require dirname(__DIR__,2) . '/vendor/autoload.php';
require dirname(__DIR__,2) . '/vendor/yiisoft/yii2/Yii.php';
require dirname(__DIR__) . '/migrations/m261206_173537_import_sw_cts_contact_category.php';
new yii\console\Application(['id'=>'category-assignment-test','basePath'=>__DIR__]);
$directory=getenv('SW_CONTACT_IMPORT_DIR');
if(!$directory)throw new RuntimeException('Set SW_CONTACT_IMPORT_DIR.');
$f=fopen($directory.'/sw_cts_contact_category.tsv','r');fgetcsv($f,0,"\t",'"','');$expected=[];
while(($r=fgetcsv($f,0,"\t",'"',''))!==false)$expected[]=['contact_id'=>(int)$r[0],'category_id'=>(int)$r[1]];
fclose($f);
$refs=json_decode(file_get_contents(__DIR__.'/contact-import-references.json'),true,512,JSON_THROW_ON_ERROR);
function check(bool $ok,string $why):void{if(!$ok)throw new RuntimeException($why);}
function refuses(callable $fn,string $message):void{
    try{$fn();}catch(RuntimeException $e){check(str_contains($e->getMessage(),$message),'Unexpected refusal: '.$e->getMessage());return;}
    throw new RuntimeException('Expected refusal: '.$message);
}
foreach(['','sw_'] as $prefix){
    $db=new yii\db\Connection(['dsn'=>'sqlite::memory:','tablePrefix'=>$prefix]);$db->open();
    $db->createCommand('PRAGMA foreign_keys=ON')->execute();
    $db->createCommand()->createTable('{{%cts_contact}}',['id'=>'INTEGER PRIMARY KEY'])->execute();
    $db->createCommand()->createTable('{{%cts_category}}',['id'=>'INTEGER PRIMARY KEY','code'=>'TEXT','name'=>'TEXT'])->execute();
    $db->createCommand()->createTable('{{%cts_contact_category}}',[
        'contact_id'=>'INTEGER NOT NULL REFERENCES '.$prefix.'cts_contact(id)',
        'category_id'=>'INTEGER NOT NULL REFERENCES '.$prefix.'cts_category(id)',
        'PRIMARY KEY (contact_id, category_id)',
    ])->execute();
    foreach(array_unique(array_column($expected,'contact_id')) as $id)$db->createCommand()->insert('{{%cts_contact}}',['id'=>$id])->execute();
    foreach($refs['cts_category'] as $r)$db->createCommand()->insert('{{%cts_category}}',$r)->execute();
    $m=new m261206_173537_import_sw_cts_contact_category(['db'=>$db]);
    putenv('SW_CONTACT_IMPORT_DIR='.__DIR__);refuses(fn()=>$m->safeUp(),'exact reviewed');putenv('SW_CONTACT_IMPORT_DIR='.$directory);
    $first=$expected[0]['contact_id'];
    $db->createCommand()->delete('{{%cts_contact}}',['id'=>$first])->execute();
    refuses(fn()=>$m->safeUp(),'Missing contact');
    $db->createCommand()->insert('{{%cts_contact}}',['id'=>$first])->execute();
    $db->createCommand()->update('{{%cts_category}}',['code'=>'changed'],['id'=>1])->execute();
    refuses(fn()=>$m->safeUp(),'changed category');
    $db->createCommand()->update('{{%cts_category}}',['code'=>'staff'],['id'=>1])->execute();
    check(!(new yii\db\Query())->from('{{%cts_contact_category}}')->exists($db),'Preflight wrote data');
    $db->pdo->exec('CREATE TRIGGER fail_assignment BEFORE INSERT ON '.$prefix.'cts_contact_category WHEN (SELECT COUNT(*) FROM '.$prefix.'cts_contact_category) > 2 BEGIN SELECT RAISE(ABORT, \'test\'); END');
    $tx=$db->beginTransaction();ob_start();
    try{$m->safeUp();throw new RuntimeException('Expected insert failure');}catch(yii\db\IntegrityException $e){$tx->rollBack();}finally{ob_end_clean();}
    check(!(new yii\db\Query())->from('{{%cts_contact_category}}')->exists($db),'Partial import');
    $db->createCommand('DROP TRIGGER fail_assignment')->execute();
    ob_start();check($m->up()!==false,'Import failed');ob_end_clean();
    $actual=(new yii\db\Query())->from('{{%cts_contact_category}}')->all($db);
    $sort=fn($a,$b)=>[$a['contact_id'],$a['category_id']]<=>[$b['contact_id'],$b['category_id']];
    usort($actual,$sort);$sorted=$expected;usort($sorted,$sort);
    check($actual==$sorted&&count($actual)===48,'Assignment mismatch');
    check((int)(new yii\db\Query())->from('{{%cts_contact}}')->count('*',$db)===46,'Contacts changed');
    refuses(fn()=>$m->safeUp(),'empty target');
    ob_start();check($m->safeDown()===false,'Unsafe rollback');ob_end_clean();
    echo "PASS: prefix '$prefix', 48 exact assignments, references, rollback and guards.\n";
}
