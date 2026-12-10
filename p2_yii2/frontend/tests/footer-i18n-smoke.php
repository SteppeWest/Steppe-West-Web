<?php
/** Real message-source and footer rendering checks; no private config or database. */
define('YII_ENV', 'test');
define('YII_DEBUG', false);
define('YII_ENABLE_ERROR_HANDLER', false);
$root = dirname(__DIR__, 2);
$loader = require $root . '/vendor/autoload.php';
$loader->addPsr4('common\\', $root . '/common', true);
$loader->addPsr4('frontend\\', $root . '/frontend', true);
require $root . '/vendor/yiisoft/yii2/Yii.php';
$temp = sys_get_temp_dir() . '/sw-footer-i18n-' . bin2hex(random_bytes(6));
mkdir($temp, 0700);
$common = require $root . '/common/config/main.php';
$app = new yii\web\Application([
    'id' => 'footer-i18n-test', 'basePath' => $root . '/frontend', 'runtimePath' => $temp,
    'aliases' => ['@common' => $root . '/common'],
    'components' => ['i18n' => $common['components']['i18n']],
]);
$check = static function(bool $ok, string $why): void {
    if (!$ok) throw new RuntimeException($why);
};
set_error_handler(static function($severity, $message, $file, $line): never {
    throw new ErrorException($message, 0, $severity, $file, $line);
});
$keys = [
    'Frequently Asked Questions',
    'Steppe West acknowledges the {gubbiGubbi} (also known as the {kabiKabi}) peoples, on whose land we are based.',
    'Steppe West is, and always will be, a not-for-profit enterprise.',
    'Steppe West stands with 🇺🇦 Ukraine and 🇵🇸 Palestine.',
    'Copyright © Steppe West {year}.',
    'Email:',
];
$placeholders = static function(string $text): array {
    preg_match_all('/\{[a-zA-Z]+\}/', $text, $matches);
    sort($matches[0]);
    return $matches[0];
};
$regions = ['ru'=>'RU','kk'=>'KZ','ky'=>'KG','tg'=>'TJ','tk'=>'TM','uz'=>'UZ','az'=>'AZ','mn'=>'MN','tr'=>'TR'];
foreach ($regions as $code => $region) {
    $catalogue = require $root . '/common/i18n/messages/' . $code . '/app.php';
    foreach ($keys as $key) {
        $check(isset($catalogue[$key]) && $catalogue[$key] !== '', "$code missing $key");
        $check($placeholders($key) === $placeholders($catalogue[$key]), "$code placeholder mismatch");
    }
    foreach ([$code, $code . '-' . $region] as $locale) {
        $app->language = $locale;
        $check(Yii::t('app', $keys[0]) === $catalogue[$keys[0]], "$locale FAQ translation/fallback failed");
        $html = $app->view->renderFile($root . '/frontend/views/letter/layouts/footer.php');
        $check(str_contains($html, yii\helpers\Html::encode($catalogue[$keys[2]])), "$locale footer not translated");
        $check(str_contains($html, date('Y')) && !str_contains($html, '{year}'), "$locale current-year interpolation failed");
        $check(!str_contains($html, '{gubbiGubbi}') && !str_contains($html, '{kabiKabi}'), "$locale links not interpolated");
        $check(substr_count($html, '<a ') === 2 && substr_count($html, 'rel="noopener noreferrer"') === 2, "$locale safe links missing");
    }
}
$app->language = 'en-AU';
$check(Yii::t('app', $keys[0]) === $keys[0], 'English fallback failed');
$english = $app->view->renderFile($root . '/frontend/views/letter/layouts/footer.php');
$check(str_contains($english, 'Copyright © Steppe West ' . date('Y') . '.'), 'English footer/current year failed');
$app->i18n->translations['app'] = new class extends yii\i18n\MessageSource {
    public $forceTranslation = true;
    protected function loadMessages($category, $language) {
        return ['Steppe West acknowledges the {gubbiGubbi} (also known as the {kabiKabi}) peoples, on whose land we are based.'
            => '<script>alert("unsafe")</script> {gubbiGubbi} & {kabiKabi}'];
    }
};
$app->language = 'zz';
$escaped = $app->view->renderFile($root . '/frontend/views/letter/layouts/footer.php');
$check(!str_contains($escaped, '<script>') && str_contains($escaped, '&lt;script&gt;'), 'Translated prose was not escaped');
$check(substr_count($escaped, '<a ') === 2, 'Escaping destroyed controlled links');
restore_error_handler();
echo "PASS: nine catalogues, regional fallback, FAQ/footer translations, placeholders, English, current year and safe HTML. No database used.\n";
