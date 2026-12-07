<?php
/** Private inputs, isolated SQLite only; never loads application DB configuration. */
require dirname(__DIR__,2) . '/vendor/autoload.php';
require dirname(__DIR__,2) . '/vendor/yiisoft/yii2/Yii.php';
require dirname(__DIR__) . '/migrations/m261206_160000_create_contact_outreach_table.php';
require dirname(__DIR__) . '/migrations/m261206_171626_import_sw_contact_outreach.php';
new yii\console\Application(['id'=>'outreach-import-test','basePath'=>__DIR__]);
$directory = getenv('SW_CONTACT_IMPORT_DIR');
if (!$directory) throw new RuntimeException('Set SW_CONTACT_IMPORT_DIR.');
function readRows(string $file): array {
    $f=fopen($file,'r'); $h=fgetcsv($f,0,"\t",'"',''); $rows=[];
    while(($r=fgetcsv($f,0,"\t",'"',''))!==false) $rows[]=array_combine($h,array_pad($r,count($h),''));
    fclose($f); return $rows;
}
function verify(bool $ok, string $why): void { if(!$ok) throw new RuntimeException($why); }
function refuse(callable $fn,string $why): void {
    try{$fn();}catch(RuntimeException $e){verify(str_contains($e->getMessage(),$why),'Unexpected refusal: '.$e->getMessage());return;}
    throw new RuntimeException('Expected refusal: '.$why);
}
$source=[]; foreach(readRows($directory.'/sw_cts_contact.tsv') as $r) $source[$r['SWID']]=$r;
$outreach=readRows($directory.'/sw_contact_outreach.tsv');
foreach(['','sw_'] as $prefix){
    $db=new yii\db\Connection(['dsn'=>'sqlite::memory:','tablePrefix'=>$prefix]);
    $db->open();$db->createCommand('PRAGMA foreign_keys=ON')->execute();
    $db->createCommand()->createTable('{{%cts_contact}}',[
        'id'=>'INTEGER PRIMARY KEY','display_name'=>'TEXT','raw_name'=>'TEXT',
        'primary_language_id'=>'INTEGER','place_id'=>'INTEGER','notes'=>'TEXT',
    ])->execute();
    foreach($outreach as $r){
        $c=$source[$r['lead_id']];$row=['id'=>(int)$r['contact_id']];
        foreach(['display_name','raw_name','primary_language_id','place_id','notes'] as $key)$row[$key]=$c[$key]===''?null:$c[$key];
        $db->createCommand()->insert('{{%cts_contact}}',$row)->execute();
    }
    ob_start();(new m261206_160000_create_contact_outreach_table(['db'=>$db]))->safeUp();ob_end_clean();
    $m=new m261206_171626_import_sw_contact_outreach(['db'=>$db]);
    putenv('SW_CONTACT_IMPORT_DIR='.__DIR__);
    refuse(fn()=>$m->safeUp(),'exact reviewed outreach');
    putenv('SW_CONTACT_IMPORT_DIR='.$directory);
    $first=$outreach[0];$id=(int)$first['contact_id'];
    $db->createCommand()->update('{{%cts_contact}}',['display_name'=>'changed'],['id'=>$id])->execute();
    refuse(fn()=>$m->safeUp(),'Contact identities/IDs');
    verify(!(new yii\db\Query())->from('{{%contact_outreach}}')->exists($db),'Preflight wrote records');
    $db->createCommand()->update('{{%cts_contact}}',['display_name'=>$source[$first['lead_id']]['display_name']],['id'=>$id])->execute();
    $db->pdo->exec('CREATE TRIGGER fail_outreach BEFORE INSERT ON '.$prefix.'contact_outreach WHEN (SELECT COUNT(*) FROM '.$prefix.'contact_outreach) > 2 BEGIN SELECT RAISE(ABORT, \'test\'); END');
    $tx=$db->beginTransaction();ob_start();
    try{$m->safeUp();throw new RuntimeException('Expected insert failure');}
    catch(yii\db\IntegrityException $e){$tx->rollBack();}finally{ob_end_clean();}
    verify(!(new yii\db\Query())->from('{{%contact_outreach}}')->exists($db),'Partial import after rollback');
    $db->createCommand('DROP TRIGGER fail_outreach')->execute();
    ob_start();verify($m->up()!==false,'Migration failed');ob_end_clean();
    $actual=(new yii\db\Query())->from('{{%contact_outreach}}')->indexBy('contact_id')->all($db);
    verify(count($actual)===2056,'Wrong count');
    foreach($outreach as $index=>$r){
        $a=$actual[$r['contact_id']];
        foreach($r as $field=>$v){
            if(in_array($field,['created_at','updated_at','source_file_sha256','source_row_number','source_data'],true))continue;
            $v=$v===''?null:$v;
            verify(($a[$field]===null&&$v===null)||($v!==null&&(string)$a[$field]===(string)$v),'Field mismatch: '.$field);
        }
        verify(json_decode($a['source_data'],true,512,JSON_THROW_ON_ERROR)===$r,'Provenance mismatch');
        verify($a['source_file_sha256']===hash_file('sha256',$directory.'/sw_contact_outreach.tsv'),'Hash mismatch');
        verify((int)$a['source_row_number']===$index+2,'Row number mismatch');
        verify($a['created_at']!==null&&$a['updated_at']!==null,'Missing import timestamp');
    }
    verify((int)(new yii\db\Query())->from('{{%cts_contact}}')->count('*',$db)===2056,'Contacts changed');
    refuse(fn()=>$m->safeUp(),'empty target');
    ob_start();verify($m->safeDown()===false,'Unsafe rollback');ob_end_clean();
    echo "PASS: prefix '$prefix', 2,056 outreach rows, every exported field, contact identities, JSON provenance, rollback and guards.\n";
}
