<?php
/** Isolated normalized-content regression checks. No private config or live DB. */
define('YII_ENV', 'test');
define('YII_ENABLE_ERROR_HANDLER', false);
$root = dirname(__DIR__, 2);
$loader = require $root . '/vendor/autoload.php';
$loader->addPsr4('common\\', $root . '/common', true);
$loader->addPsr4('frontend\\', $root . '/frontend', true);
require $root . '/vendor/yiisoft/yii2/Yii.php';
$temp = sys_get_temp_dir() . '/sw-letter-test-' . bin2hex(random_bytes(6));
mkdir($temp, 0700);
$app = new yii\web\Application([
    'id' => 'letter-test', 'name' => 'Steppe West',
    'basePath' => $root . '/frontend', 'runtimePath' => $temp, 'vendorPath' => $root . '/vendor',
    'aliases' => ['@common' => $root . '/common', '@frontend' => $root . '/frontend',
        '@p2m' => $root . '/vendor/p2made/p2y2-things',
        '@bower' => $root . '/vendor/bower-asset', '@npm' => $root . '/vendor/npm-asset'],
    'params' => ['swDefaultLanguage' => 'en', 'swSocials' => [], 'swSocialsData' => []],
    'components' => [
        'db' => ['class' => yii\db\Connection::class, 'dsn' => 'sqlite::memory:'],
        'request' => ['cookieValidationKey' => 'synthetic', 'scriptFile' => __FILE__,
            'scriptUrl' => '/index.php', 'hostInfo' => 'https://example.test'],
        'assetManager' => ['basePath' => $temp, 'baseUrl' => '/assets'],
        'i18n' => ['translations' => ['*' => ['class' => yii\i18n\PhpMessageSource::class,
            'basePath' => $temp, 'sourceLanguage' => 'en-US']]],
    ],
]);
$db = $app->db;
foreach ([
    'page' => 'id INTEGER PRIMARY KEY, code TEXT, view_key TEXT, is_active INT, is_home INT',
    'page_route' => 'id INTEGER PRIMARY KEY, page_id INT, slug TEXT, is_primary INT, is_active INT',
    'language' => 'id INTEGER PRIMARY KEY, code TEXT, legacy_code TEXT, is_active INT, menu_position INT, html_lang TEXT, ui_label TEXT, native_name TEXT, name_en TEXT, flag_icon TEXT',
    'page_translation' => 'id INTEGER PRIMARY KEY, page_id INT, language_id INT, status TEXT, title TEXT, subtitle TEXT, body_content TEXT, meta_description TEXT, meta_keywords TEXT, origin_label TEXT, origin_url TEXT',
    'faq_item' => 'id INTEGER PRIMARY KEY, page_id INT, is_active INT, sort_order INT',
    'faq_translation' => 'id INTEGER PRIMARY KEY, faq_item_id INT, language_id INT, question TEXT, answer TEXT',
] as $name => $columns) $db->createCommand("CREATE TABLE $name ($columns)")->execute();
$insert = static fn($table, $row) => $db->createCommand()->insert($table, $row)->execute();
foreach ([[1,'intro',1,1],[2,'invite',1,0],[3,'private',0,0]] as [$id,$code,$active,$home]) {
    $insert('page', ['id'=>$id,'code'=>$code,'view_key'=>'static-page','is_active'=>$active,'is_home'=>$home]);
    $insert('page_route', ['id'=>$id,'page_id'=>$id,'slug'=>$code,'is_primary'=>1,'is_active'=>1]);
}
foreach ([[1,'en','EN',1],[2,'kk','KZ',1],[3,'ru','RU',0]] as [$id,$code,$legacy,$active]) {
    $insert('language', ['id'=>$id,'code'=>$code,'legacy_code'=>$legacy,'is_active'=>$active,
        'menu_position'=>$id,'html_lang'=>$code,'ui_label'=>$legacy,'name_en'=>$code,'native_name'=>$code,'flag_icon'=>'GB']);
}
foreach ([[1,1,1,'published'],[2,2,1,'published'],[3,1,2,'published'],[4,2,2,'draft'],[5,3,1,'published']] as [$id,$page,$lang,$status]) {
    $insert('page_translation', ['id'=>$id,'page_id'=>$page,'language_id'=>$lang,'status'=>$status,
        'title'=>"Fixture letter $id", 'subtitle'=>"Separate subtitle $id",
        'body_content'=>"-\n  - heading: Fixture heading\n  - '<strong>Body text</strong>'"]);
}
foreach ([[1,20,1],[2,10,1],[3,1,0]] as [$id,$sort,$active]) {
    $insert('faq_item', ['id'=>$id,'page_id'=>2,'is_active'=>$active,'sort_order'=>$sort]);
    $insert('faq_translation', ['id'=>$id,'faq_item_id'=>$id,'language_id'=>1,'question'=>"Question $id",'answer'=>'<p>Fixture answer</p>']);
}
$check = static function($ok, $why) { if (!$ok) throw new RuntimeException($why); };
set_error_handler(static function($severity,$message,$file,$line): never { throw new ErrorException($message,0,$severity,$file,$line); });
$pages = new frontend\services\SwPageService();
$langs = new frontend\services\SwLanguageService();
$check($pages->findActivePageBySlug('private') === null, 'Inactive page exposed');
$check($pages->findPageTranslation(2,2) === null, 'Draft exposed');
$check(array_column($pages->findFaqsForPage(2,1),'id') === ['2','1'] || array_column($pages->findFaqsForPage(2,1),'id') === [2,1], 'FAQ filtering/order');
$check(count($pages->languagesForPage(2)) === 1, 'Draft language shown');
$check($langs->resolveRequestedLanguage('KZ')[0]->code === 'kk', 'Legacy code mapping');
$check($langs->resolveRequestedLanguage('ru')[0] === null, 'Inactive language exposed');
$controller = new frontend\controllers\SiteController('site', $app);
$app->controller = $controller;
foreach ([[null,null,'Fixture letter 1'],['invite',null,'Fixture letter 2'],[null,'kk','Fixture letter 3']] as [$slug,$lc,$title]) {
    $html = $controller->actionIndex($slug,$lc);
    $check(str_contains($html, $title) && str_contains($html,'Fixture heading'), 'Letter did not render');
    $check(str_contains($html, '<title>' . $title . '</title>'), 'Browser title must use the title field');
    preg_match('~<h1\b[^>]*>(.*?)</h1>~s', $html, $heading);
    $check(($heading[1] ?? null) === $title, 'Main heading must use the title field, not subtitle');
    $check(!str_contains($html,'Congratulations!') && !str_contains($html,'@app/modules'), 'Starter/module rendering leaked');
    $check(str_contains($html, 'fi-gb'), 'Flag CSS code must be lowercase');
    $check(str_contains($html, 'class="btn-group"') && str_contains($html, 'btn btn-sm btn-secondary active'),
        'Module joined language selector lost');
    $check(!isset($app->view->assetBundles[frontend\assets\SwFrontendAsset::class]),
        'Experimental frontend palette must not override the letter baseline');
}
foreach ([['KZ',null,'/kk'],['intro','KZ','/kk'],['intro',null,'/']] as [$slug,$lc,$target]) {
    $app->response->headers->removeAll();
    $controller->actionIndex($slug,$lc);
    $check($app->response->statusCode === 301 && str_ends_with($app->response->headers->get('Location'),$target), 'Legacy redirect failed');
}
foreach ([['missing',null],['private',null],['invite','kk'],[null,'zz'],[null,'ru']] as [$slug,$lc]) {
    try { $controller->actionIndex($slug,$lc); throw new RuntimeException('Expected 404'); }
    catch (yii\web\NotFoundHttpException $e) {}
}
$presenter = new frontend\services\SwLetterPresenter();
$circles = frontend\assets\SwCirclesAsset::register($app->view);
$folders = glob(Yii::getAlias($circles->sourcePath) . '/img/*', GLOB_ONLYDIR);
$categories = [];
foreach (array_keys($folders) as $index) {
    $image = $presenter->image($circles, $index);
    preg_match('~src="[^"]*/img/([^/]+)/~', $image, $matches);
    $categories[] = $matches[1] ?? '';
    $check(str_contains($image, 'alt="Central Asian '), 'Module descriptive image alt missing');
}
$check(count(array_unique($categories)) === count($folders), 'Random image categories repeat before completing a cycle');
$check(!str_contains($presenter->richText('<script>alert(1)</script><strong>Safe</strong>'), '<script'), 'Unsafe HTML retained');
foreach ([frontend\assets\SwLetterAsset::class,frontend\assets\SwCirclesAsset::class] as $class) {
    $bundle = $class::register($app->view);
    $check(is_dir(Yii::getAlias($bundle->sourcePath)), 'Missing assets');
}
restore_error_handler();
echo "PASS: normalized letters, published/active filtering, FAQs, legacy redirects, language routes, 404s, HTML safety and assets. No live database used.\n";
