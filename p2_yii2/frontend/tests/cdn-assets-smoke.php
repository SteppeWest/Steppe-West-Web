<?php
/** Verify the installed package's public CDN assets and shared overrides; no DB. */
define('YII_ENV', 'test');
define('YII_DEBUG', false);
$root = dirname(__DIR__, 2);
$loader = require $root . '/vendor/autoload.php';
$loader->addPsr4('common\\', $root . '/common', true);
require $root . '/vendor/yiisoft/yii2/Yii.php';
$temp = sys_get_temp_dir() . '/sw-cdn-test-' . bin2hex(random_bytes(6));
mkdir($temp, 0700);
$config = require $root . '/common/config/main.php';
$app = new yii\web\Application([
    'id'=>'cdn-test', 'basePath'=>$root . '/frontend', 'runtimePath'=>$temp,
    'aliases'=>['@common'=>$root . '/common','@p2m'=>$root . '/vendor/p2made/p2y2-things'],
    'components'=>[
        'request'=>['cookieValidationKey'=>'synthetic','scriptFile'=>__FILE__,'scriptUrl'=>'/index.php'],
        'assetManager'=>['basePath'=>$temp,'baseUrl'=>'/assets','bundles'=>$config['components']['assetManager']['bundles']],
    ],
]);
$check = static function($ok,$why) { if (!$ok) throw new RuntimeException($why); };
$types = [
    'P2BootstrapIconsCdnAsset'=>p2m\assets\BootstrapIconsCdnAsset::class,
    'P2BootstrapCdnAsset'=>p2m\assets\BootstrapCdnAsset::class,
    'P2BootstrapPluginCdnAsset'=>p2m\assets\BootstrapPluginCdnAsset::class,
    'P2JqueryCdnAsset'=>p2m\assets\JqueryCdnAsset::class,
];
foreach($types as $internal=>$public) {
    $bundle=$app->assetManager->getBundle('p2m\\internal\\assets\\'.$internal);
    $check($bundle instanceof $public, 'Internal dependency not using public CDN asset: '.$internal);
    $check($bundle->sourcePath===null && str_starts_with($bundle->baseUrl,'https://'), 'Unexpected local dependency: '.$internal);
}
$icons=$app->assetManager->getBundle(p2m\assets\BootstrapIconsCdnAsset::class);
$check(str_contains($icons->baseUrl,'bootstrap-icons@1.13.2/'), 'Installed Bootstrap Icons version not updated');
$check($icons->cssOptions['integrity']==='sha384-4dDVqFXqo6x4FK1oShAJhyqDCxAdfIi+HIlq/A7PaZFeN4LQEs1pnAocMtsPQceu','Integrity hash mismatch');
$check(!isset($config['components']['assetManager']['bundles']['p2m\\internal\\assets\\P2BootstrapIconsCdnAsset']['baseUrl']), 'Temporary application version override remains');
p2m\assets\P2CoreAsset::register($app->view);
$html=(string)p2m\helpers\BI::i('bluesky');
$check(str_contains($html,'bi-bluesky'),'Bluesky class missing');
echo "PASS: installed 1.13.2 asset/hash, public CDN assets for Bootstrap CSS/JS, Icons and jQuery; no app version override. No database used.\n";
