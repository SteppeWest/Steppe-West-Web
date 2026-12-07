<?php
/** Private TSV inputs; isolated in-memory SQLite only. */
require dirname(__DIR__,2) . '/vendor/autoload.php';
require dirname(__DIR__,2) . '/vendor/yiisoft/yii2/Yii.php';
require dirname(__DIR__,2) . '/vendor/p2made/p2y2-contacts/migrations/m261202_120000_create_contacts_tables.php';
require dirname(__DIR__) . '/migrations/m261206_180523_import_sw_cts_contact_channel.php';
new yii\console\Application(['id'=>'channel-import-test','basePath'=>__DIR__]);
$directory=getenv('SW_CONTACT_IMPORT_DIR');
if(!$directory)throw new RuntimeException('Set SW_CONTACT_IMPORT_DIR.');
$f=fopen($directory.'/sw_cts_contact_channel.tsv','r');$h=fgetcsv($f,0,"\t",'"','');$source=[];
while(($r=fgetcsv($f,0,"\t",'"',''))!==false)$source[]=array_combine($h,array_pad($r,count($h),''));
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
    $db->createCommand()->createTable('{{%iso_country}}',['alpha_2'=>'CHAR(2) PRIMARY KEY'])->execute();
    $db->createCommand()->createTable('{{%iso_language}}',['iso639_3'=>'CHAR(3) PRIMARY KEY'])->execute();
    ob_start();(new m261202_120000_create_contacts_tables(['db'=>$db]))->safeUp();ob_end_clean();
    foreach(array_unique(array_column($source,'contact_id')) as $id){
        $db->createCommand()->insert('{{%cts_contact}}',['id'=>$id,'display_name'=>'Fixture '.$id])->execute();
    }
    foreach($refs['cts_channel_type'] as $r)$db->createCommand()->insert('{{%cts_channel_type}}',$r)->execute();
    $before=(new yii\db\Query())->from('{{%cts_contact}}')->orderBy('id')->all($db);
    $m=new m261206_180523_import_sw_cts_contact_channel(['db'=>$db]);
    putenv('SW_CONTACT_IMPORT_DIR='.__DIR__);refuses(fn()=>$m->safeUp(),'exact reviewed');putenv('SW_CONTACT_IMPORT_DIR='.$directory);
    $first=$source[0]['contact_id'];
    $db->createCommand()->delete('{{%cts_contact}}',['id'=>$first])->execute();
    refuses(fn()=>$m->safeUp(),'Missing channel contact');
    $db->createCommand()->insert('{{%cts_contact}}',['id'=>$first,'display_name'=>'Fixture '.$first])->execute();
    $db->createCommand()->update('{{%cts_channel_type}}',['value_kind'=>'text'],['id'=>1])->execute();
    refuses(fn()=>$m->safeUp(),'Changed channel type');
    $db->createCommand()->update('{{%cts_channel_type}}',['value_kind'=>'email'],['id'=>1])->execute();
    check(!(new yii\db\Query())->from('{{%cts_contact_channel}}')->exists($db),'Preflight wrote data');
    $db->pdo->exec('CREATE TRIGGER fail_channel BEFORE INSERT ON '.$prefix.'cts_contact_channel WHEN (SELECT COUNT(*) FROM '.$prefix.'cts_contact_channel) > 2 BEGIN SELECT RAISE(ABORT, \'test\'); END');
    $tx=$db->beginTransaction();ob_start();
    try{$m->safeUp();throw new RuntimeException('Expected failure');}catch(yii\db\IntegrityException $e){$tx->rollBack();}finally{ob_end_clean();}
    check(!(new yii\db\Query())->from('{{%cts_contact_channel}}')->exists($db),'Partial import');
    $db->createCommand('DROP TRIGGER fail_channel')->execute();
    ob_start();check($m->up()!==false,'Import failed');ob_end_clean();
    $actual=(new yii\db\Query())->from('{{%cts_contact_channel}}')->orderBy('id')->all($db);
    check(count($actual)===2126,'Wrong count');
    foreach($source as $index=>$row){
        foreach($row as $field=>$v){
            if(in_array($field,['created_at','updated_at'],true))continue;
            $v=$v===''?null:$v;
            if($field==='is_active'&&$v===null)$v=1;
            if($field==='sort_order'&&$v===null)$v=0;
            $value=$actual[$index][$field];
            check(($value===null&&$v===null)||($v!==null&&(string)$value===(string)$v),'Field mismatch: '.$field);
        }
        check($actual[$index]['created_at']!==null&&$actual[$index]['updated_at']!==null,'Missing timestamps');
        check($actual[$index]['last_verified_at']===null,'Unexpected verification');
    }
    check((new yii\db\Query())->from('{{%cts_contact}}')->orderBy('id')->all($db)===$before,'Contacts changed');
    refuses(fn()=>$m->safeUp(),'empty target');
    ob_start();check($m->safeDown()===false,'Unsafe rollback');ob_end_clean();
    echo "PASS: prefix '$prefix', 2,126 exact channels, formats, references, untouched contacts, rollback and guards.\n";
}
