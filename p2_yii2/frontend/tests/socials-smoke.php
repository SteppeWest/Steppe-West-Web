<?php
/** Isolated social rendering checks. No application config or DB is loaded. */
define('YII_ENV', 'test');
define('YII_ENABLE_ERROR_HANDLER', false);
$root = dirname(__DIR__, 2);
$loader = require $root . '/vendor/autoload.php';
$loader->addPsr4('common\\', $root . '/common', true);
$loader->addPsr4('frontend\\', $root . '/frontend', true);
require $root . '/vendor/yiisoft/yii2/Yii.php';
$temp = sys_get_temp_dir() . '/sw-socials-test-' . bin2hex(random_bytes(6));
mkdir($temp, 0700);
$app = new yii\web\Application([
	'id' => 'socials-test', 'basePath' => $root . '/frontend', 'runtimePath' => $temp, 'vendorPath' => $root . '/vendor',
	'aliases' => ['@common' => $root . '/common', '@frontend' => $root . '/frontend',
		'@p2m' => $root . '/vendor/p2made/p2y2-things',
		'@bower' => $root . '/vendor/bower-asset', '@npm' => $root . '/vendor/npm-asset'],
	'params' => ['swSocials' => ['fixture'], 'swSocialsData' => [
		'fixture' => ['label' => 'Social <fixture>', 'url' => 'https://example.test/social', 'icon' => 'facebook'],
	]],
	'components' => [
		'request' => ['cookieValidationKey' => 'synthetic', 'scriptFile' => __FILE__, 'scriptUrl' => '/index.php', 'hostInfo' => 'https://example.test'],
		'assetManager' => ['basePath' => $temp, 'baseUrl' => '/assets'],
		'i18n' => ['translations' => ['*' => ['class' => yii\i18n\PhpMessageSource::class, 'basePath' => $temp, 'sourceLanguage' => 'en-US']]],
	],
]);
set_error_handler(static function ($severity, $message, $file, $line): never {
	throw new ErrorException($message, 0, $severity, $file, $line);
});
$check = static function (bool $ok, string $why): void {
	if (!$ok) throw new RuntimeException($why);
};
use common\components\SwSocialGroup;
use common\components\SwSocialObject;
use common\helpers\SwSocialsFactory as Factory;
foreach ([Factory::ICON_ONLY, Factory::TEXT_ONLY, Factory::ICON_TEXT] as $type) {
	$empty = (string)new SwSocialGroup([], $type);
	$check($empty === '<nav class="sw-social sw-social-group"></nav>', 'Empty group rendering failed');
	$item = new SwSocialObject('fixture', 'Social <fixture>', 'https://example.test/social', 'facebook', $type);
	$html = (string)new SwSocialGroup([$item, 'ignored invalid item'], $type);
	$check(str_contains($html, 'sw-social-group') && str_contains($html, 'sw-social-fixture'), 'Group/item classes lost');
	$check(str_contains($html, 'noopener noreferrer') && !str_contains($html, '<fixture>'), 'Social label escaping/link safety failed');
	$check(!str_contains($html, 'ignored invalid item'), 'Invalid item rendered');
	$check(str_contains($html, 'sw-social-label') === ($type !== Factory::ICON_ONLY), 'Type propagation failed');
	$check(str_contains($html, 'bi-facebook') === ($type !== Factory::TEXT_ONLY), 'Icon mode failed');
}
$html = (string)frontend\helpers\SwSocials::b();
$buttons = (string)frontend\helpers\SwSocials::b()->buttons();
$check(str_contains($buttons, 'rounded-circle') && str_contains($buttons, 'btn-secondary'), 'Circular social buttons missing');
$check(str_contains($buttons, 'justify-content-center gap-2'), 'Social button spacing/centering missing');
$check(!str_contains($buttons, 'fs-1'), 'Oversized icon utility leaked into circular button mode');
$plain = (string)frontend\helpers\SwSocials::b()->buttons()->buttons(false);
$check(!str_contains($plain, 'rounded-circle'), 'Circular button mode could not be disabled');
$check(str_contains($html, 'sw-social-group') && str_contains($html, 'sw-social-fixture'), 'Frontend factory failed');
$view = $app->view;
$home = $view->renderFile($root . '/frontend/views/site/index.php');
$check(str_contains($home, 'sw-social-group'), 'Homepage view failed to render socials');
$error = $view->renderFile($root . '/frontend/views/site/error.php', [
	'name' => 'Not Found', 'message' => 'Synthetic missing page', 'exception' => new yii\web\NotFoundHttpException(),
]);
$check(str_contains($error, 'sw-social-group') && str_contains($error, 'sw-error-page'), 'Error page failed to render socials');
foreach ([frontend\assets\AppAsset::class, frontend\assets\SwErrorAsset::class] as $bundleClass) {
	$bundle = $bundleClass::register($view);
	$check(is_dir(Yii::getAlias($bundle->sourcePath)), 'Frontend asset source missing');
	foreach ($bundle->css as $file) $check(is_file(Yii::getAlias($bundle->sourcePath) . '/' . $file), 'Frontend stylesheet missing');
}
restore_error_handler();
echo "PASS: empty/populated social groups, all display modes, individual account classes, escaped labels, factory, homepage and error-page views. No database used.\n";
