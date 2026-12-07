<?php
/** Read-only, verified SWID-to-generated-ID export; run after the contacts migration. */
$appRoot = dirname(__DIR__, 2);
require $appRoot . '/vendor/autoload.php';
require $appRoot . '/vendor/yiisoft/yii2/Yii.php';
require $appRoot . '/common/config/bootstrap.php';
require $appRoot . '/console/config/bootstrap.php';
$app = new yii\console\Application(yii\helpers\ArrayHelper::merge(
    require $appRoot . '/common/config/main.php', require $appRoot . '/common/config/main-local.php',
    require $appRoot . '/console/config/main.php', require $appRoot . '/console/config/main-local.php'
));
$file = rtrim(getenv('SW_CONTACT_IMPORT_DIR') ?: '', DIRECTORY_SEPARATOR) . '/sw_cts_contact.tsv';
if (!is_file($file) || hash_file('sha256', $file) !== '78a6255cfb3a2d17c8a3413d8e7db3494897942715e47203ac54da3b5773430f') {
    throw new RuntimeException('Set SW_CONTACT_IMPORT_DIR to the exact reviewed contacts export.');
}
$stream = fopen($file, 'r');
$header = fgetcsv($stream, 0, "\t", '"', '');
$source = [];
while (($values = fgetcsv($stream, 0, "\t", '"', '')) !== false) {
    $row = array_combine($header, array_pad($values, count($header), ''));
    $source[$row['SWID']] = $row;
}
fclose($stream);
$actual = (new yii\db\Query())->from('{{%cts_contact}}')->orderBy('id')->all($app->db);
if (count($source) !== 2058 || count($actual) !== count($source)) {
    throw new RuntimeException('Expected exactly the newly imported contacts.');
}
$order = array_values(array_unique(array_merge(['SW0000-1','SW0000-2'], array_keys($source))));
$output = [];
foreach ($order as $index => $swid) {
    $row = $actual[$index];
    foreach ($source[$swid] as $field => $expected) {
        if (in_array($field, ['SWID','id','created_at','updated_at'], true)) continue;
        if ($field === 'kind' && $expected === '') $expected = in_array($swid,['SW0000-1','SW0000-2'],true) ? 'person' : 'unknown';
        if ($field === 'is_active' && $expected === '') $expected = '1';
        $expected = $expected === '' ? null : $expected;
        if (($expected === null) !== ($row[$field] === null)
            || ($expected !== null && (string)$row[$field] !== (string)$expected)) {
            throw new RuntimeException('Contact differs from import; cannot safely infer SWID mapping: ' . $swid . ':' . $field);
        }
    }
    $output[] = [$swid, $row['id']];
}
// Do not emit a partial mapping if any validation failed.
fputcsv(STDOUT, ['SWID','id'], "\t", '"', '');
foreach ($output as $row) fputcsv(STDOUT, $row, "\t", '"', '');
