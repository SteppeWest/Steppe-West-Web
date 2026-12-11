<?php
/** Backend sw/sw.a11y coverage and runtime checks; no private config or database. */
define('YII_ENV', 'test');
define('YII_DEBUG', false);
$root = dirname(__DIR__, 2);
$loader = require $root . '/vendor/autoload.php';
$loader->addPsr4('common\\', $root . '/common', true);
require $root . '/vendor/yiisoft/yii2/Yii.php';
$temp = sys_get_temp_dir() . '/sw-backend-i18n-' . bin2hex(random_bytes(6));
mkdir($temp, 0700);
$config = require $root . '/common/config/main.php';
$app = new yii\console\Application([
    'id'=>'backend-i18n-test','basePath'=>$root . '/backend','runtimePath'=>$temp,
    'aliases'=>['@common'=>$root . '/common'],
    'components'=>['i18n'=>$config['components']['i18n']],
]);
function checkBackendTranslation($ok, $why) { if (!$ok) throw new RuntimeException($why); }
$keys = ['sw'=>[], 'sw.a11y'=>[]];
foreach (['backend','common/helpers','common/components','common/models','common/widgets'] as $dir) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/' . $dir, FilesystemIterator::SKIP_DOTS)) as $file) {
        $path = str_replace('\\','/',$file->getPathname());
        if ($file->getExtension() !== 'php'
            || preg_match('~/(runtime|assets|tests|sb-admin)/|\.max\.php$| copy\.php$~',$path)) continue;
        preg_match_all("~Yii::t\\(\\s*'(sw(?:\\.a11y)?)'\\s*,\\s*'((?:\\\\.|[^'\\\\])*)'~",
            file_get_contents($path),$matches,PREG_SET_ORDER);
        foreach ($matches as $match) $keys[$match[1]][str_replace(["\\'","\\\\"],["'","\\"],$match[2])] = true;
    }
}
// Dynamic labels are not visible to the literal-call extractor.
foreach (common\models\ContactOutreach::OPTIONS as $options) {
    foreach ($options as $label) $keys['sw'][$label] = true;
}
foreach ([
    'Not set','Not assessed','Not established','All contacts','Outreach','Staff',
    'Active','Inactive','Name','Lead ID','Language','Location','Categories',
    'Outreach status','Contact status','Actions','Workflow status','Scope tier',
    'Content fit','English gap','Contactability','Lead priority','Also English',
    'Source platform','Source index','Source date','Legacy check',
] as $key) $keys['sw'][$key] = true;
$placeholders = static function($text) {
    preg_match_all('/\{[a-zA-Z0-9_]+\}/',$text,$matches);
    sort($matches[0]); return $matches[0];
};
$missing = [];
foreach (['ru','kk','ky','tg','uz'] as $lang) {
    foreach ($keys as $category=>$messages) {
        $catalogue = require $root . "/common/i18n/messages/$lang/$category.php";
        foreach ($messages as $message=>$_) {
            $value = $catalogue[$message] ?? '';
            if ($value === '' || str_starts_with($value,'@@')) {
                $missing[] = "$lang/$category: $message"; continue;
            }
            checkBackendTranslation($placeholders($message) === $placeholders($value), "$lang placeholder mismatch: $message");
            foreach ([$lang,$lang . '-ZZ'] as $locale) {
                $app->language = $locale;
                checkBackendTranslation(Yii::t($category,$message) === $value, "$locale lookup failed: $message");
            }
        }
    }
    $app->language = $lang;
    $catalogue = require $root . "/common/i18n/messages/$lang/sw.php";
    $labels = (new common\models\Language())->attributeLabels();
    checkBackendTranslation(count($labels)===14 && $labels['name_en']===$catalogue['English name'], 'Model did not use sw');
    $options = common\models\ContactOutreach::options('workflow_status_code');
    checkBackendTranslation($options['approved']===$catalogue['Ready for outreach']
        && array_keys($options)===array_merge([''],array_keys(common\models\ContactOutreach::OPTIONS['workflow_status_code'])),
        'Translation changed outreach option codes');
    $formatted = Yii::t('sw','Showing {start} to {end} of {rows} contacts',['start'=>1,'end'=>25,'rows'=>100]);
    checkBackendTranslation(!preg_match('/\{(?:start|end|rows)\}/',$formatted) && str_contains($formatted,'100'), 'Interpolation failed');
}
checkBackendTranslation(!$missing, "Missing translations:\n" . implode("\n",$missing));
$app->language='en';
checkBackendTranslation(Yii::t('sw','Contact Directory')==='Contact Directory','English fallback failed');
echo 'PASS: ' . count($keys['sw']) . ' sw and ' . count($keys['sw.a11y'])
    . " sw.a11y keys across five languages, dynamic outreach labels, placeholders, regional fallback, English and non-generated model labels. No database used.\n";
