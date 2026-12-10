<?php
/** Backend language-control regression checks; no private config, login or DB. */
define('YII_ENV', 'test');
define('YII_DEBUG', false);
$root = dirname(__DIR__, 2);
$loader = require $root . '/vendor/autoload.php';
$loader->addPsr4('common\\', $root . '/common', true);
require $root . '/vendor/yiisoft/yii2/Yii.php';
$temp = sys_get_temp_dir() . '/sw-language-ui-' . bin2hex(random_bytes(6));
mkdir($temp, 0700);
$common = require $root . '/common/config/main.php';
$app = new yii\web\Application([
    'id'=>'language-ui-test', 'basePath'=>$root . '/backend', 'runtimePath'=>$temp,
    'params'=>require $root . '/common/config/params.php',
    'aliases'=>['@common'=>$root . '/common','@p2m'=>$root . '/vendor/p2made/p2y2-things'],
    'components'=>[
        'request'=>['cookieValidationKey'=>'synthetic','scriptFile'=>__FILE__,'scriptUrl'=>'/sub_backend/index.php'],
        'urlManager'=>['enablePrettyUrl'=>true,'showScriptName'=>false],
        'assetManager'=>['basePath'=>$temp,'baseUrl'=>'/assets'],
        'i18n'=>$common['components']['i18n'],
    ],
]);
$check = static function($ok,$why) { if (!$ok) throw new RuntimeException($why); };
foreach (array_merge($app->params['swUiLanguages'], ['en-US','en_AU','ru-RU']) as $locale) {
    $app->language = $locale;
    foreach (['buttonGroup','dropdownCollapse'] as $method) {
        $html = common\helpers\SwLanguageUiHelper::$method();
        $dom = new DOMDocument();
        @$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        $xpath = new DOMXPath($dom);
        $english = $xpath->query('//a[@aria-label="English"]');
        $check($english->length===1, "$locale $method: English missing or repeated");
        $check(str_contains($english[0]->getAttribute('href'),'lang=en'), "$locale $method: English not selectable");
        $check($xpath->query('//a[@data-sw-lang="1"]')->length===count($app->params['swUiLanguages']), 'Configured language lost');
        if (str_starts_with($locale,'en')) {
            if ($method==='buttonGroup') $check(str_contains($english[0]->getAttribute('class'),'btn-primary'), 'Regional English not highlighted');
            else $check(str_contains($dom->saveHTML($english[0]),'bi-check'), 'English menu selection not marked');
        }
    }
}
echo "PASS: login buttons and backend dropdown offer English from every supported language; regional English is selected correctly. No DB or login used.\n";
