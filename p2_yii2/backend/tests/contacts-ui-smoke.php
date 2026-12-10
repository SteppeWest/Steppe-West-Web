<?php
/** Host UI and outreach-write regression checks; no application DB/config is loaded. */
define('YII_ENV', 'test');
define('YII_ENABLE_ERROR_HANDLER', false);
$root = dirname(__DIR__, 2);
$loader = require $root . '/vendor/autoload.php';
$loader->addPsr4('backend\\', $root . '/backend', true);
$loader->addPsr4('common\\', $root . '/common', true);
require $root . '/vendor/yiisoft/yii2/Yii.php';
require $root . '/vendor/p2made/p2y2-contacts/migrations/m261202_120000_create_contacts_tables.php';
require $root . '/console/migrations/m261206_160000_create_contact_outreach_table.php';
class ContactsTestIdentity extends yii\base\BaseObject implements yii\web\IdentityInterface {
	public static function findIdentity($id) { return new self(); }
	public static function findIdentityByAccessToken($token, $type = null) { return null; }
	public function getId() { return 99; }
	public function getAuthKey() { return 'test'; }
	public function validateAuthKey($key) { return $key === 'test'; }
}
class ContactsTestUser extends yii\web\User {
	public bool $allowContacts = true;
	public function can($permissionName, $params = [], $allowCaching = true) { return $this->allowContacts && $permissionName === 'manageContacts'; }
}
$temp = sys_get_temp_dir() . '/sw-contacts-ui-' . bin2hex(random_bytes(6));
mkdir($temp, 0700);
$app = new yii\web\Application([
	'id' => 'sw-contacts-ui-test', 'basePath' => $root . '/backend', 'vendorPath' => $root . '/vendor',
	'runtimePath' => $temp, 'aliases' => ['@backend' => $root . '/backend', '@common' => $root . '/common',
		'@bower' => $root . '/vendor/bower-asset', '@npm' => $root . '/vendor/npm-asset'],
	'controllerMap' => ['contacts' => ['class' => backend\controllers\ContactsController::class,
		'viewPath' => '@backend/views/contacts', 'layout' => false]],
	'components' => [
		'i18n' => ['translations' => ['*' => ['class' => yii\i18n\PhpMessageSource::class,
			'basePath' => $temp, 'sourceLanguage' => 'en-US']]],
		'db' => ['class' => yii\db\Connection::class, 'dsn' => 'sqlite::memory:', 'tablePrefix' => 'test_'],
		'request' => ['cookieValidationKey' => 'isolated', 'enableCsrfValidation' => false,
			'scriptFile' => __FILE__, 'scriptUrl' => '/index.php', 'hostInfo' => 'http://example.test', 'url' => '/contacts'],
		'user' => ['class' => ContactsTestUser::class, 'identityClass' => ContactsTestIdentity::class, 'enableSession' => false],
		'session' => ['class' => yii\web\Session::class, 'savePath' => $temp],
		'assetManager' => ['basePath' => $temp, 'baseUrl' => '/assets'],
		'cache' => ['class' => yii\caching\ArrayCache::class],
	],
]);
$app->user->setIdentity(new ContactsTestIdentity());
$db = $app->db;
$db->createCommand('PRAGMA foreign_keys=ON')->execute();
$db->createCommand()->createTable('{{%iso_country}}', ['alpha_2' => 'CHAR(2) PRIMARY KEY'])->execute();
$db->createCommand()->createTable('{{%iso_language}}', ['iso639_3' => 'CHAR(3) PRIMARY KEY'])->execute();
ob_start();
(new m261202_120000_create_contacts_tables(['db' => $db]))->safeUp();
(new m261206_160000_create_contact_outreach_table(['db' => $db]))->safeUp();
ob_end_clean();
$db->createCommand()->insert('{{%cts_language}}', ['id' => 1, 'code' => 'eng', 'name' => 'English'])->execute();
$db->createCommand()->insert('{{%cts_place}}', ['id' => 1, 'name' => 'Location fixture'])->execute();
$db->createCommand()->insert('{{%cts_category}}', ['id' => 1, 'code' => 'staff', 'name' => 'Staff'])->execute();
foreach ([1 => 'Outreach fixture', 2 => 'Staff fixture', 3 => 'Inactive fixture'] as $id => $name) {
	$db->createCommand()->insert('{{%cts_contact}}', ['id' => $id, 'display_name' => $name,
		'primary_language_id' => $id === 1 ? 1 : null, 'is_active' => $id === 3 ? 0 : 1])->execute();
}
$db->createCommand()->insert('{{%cts_contact_category}}', ['contact_id' => 2, 'category_id' => 1])->execute();
$db->createCommand()->insert('{{%cts_contact_name}}', ['contact_id' => 1, 'name' => 'Additional name fixture'])->execute();
$db->createCommand()->insert('{{%cts_channel_type}}', ['id' => 1, 'code' => 'website', 'name' => 'Website', 'value_kind' => 'url'])->execute();
$db->createCommand()->insert('{{%cts_contact_channel}}', [
	'contact_id' => 1, 'channel_type_id' => 1, 'value' => 'https://example.test/channel',
	'display_value' => 'Channel link fixture',
])->execute();
$db->createCommand()->insert('{{%cts_contact_note}}', ['contact_id' => 1, 'body' => 'Additional note fixture'])->execute();
$db->createCommand()->insert('{{%contact_outreach}}', ['contact_id' => 1, 'lead_id' => 'SW00001',
	'source_platform' => 'Facebook', 'source_index' => 1, 'legacy_check' => 0,
	'source_data' => '{"evidence":"preserve"}', 'workflow_status_code' => '<script>fixture</script>',
	'updated_at' => 100, 'created_at' => 50, 'created_by' => '4'])->execute();
function checkUi(bool $ok, string $why): void { if (!$ok) throw new RuntimeException($why); }
function getPage(string $action, array $params = [], array $query = []): string {
	Yii::$app->request->setQueryParams($query);
	Yii::$app->request->setBodyParams([]);
	$_SERVER['REQUEST_METHOD'] = 'GET';
	Yii::$app->response->statusCode = 200;
	return Yii::$app->runAction('contacts/' . $action, $params);
}
$html = getPage('index');
checkUi(str_contains($html, 'Outreach fixture') && str_contains($html, 'Staff fixture'), 'Directory missing contacts');
checkUi(!str_contains($html, '<script>fixture</script>'), 'Unescaped directory value');
foreach (['staff' => 'Staff fixture', 'outreach' => 'Outreach fixture', 'inactive' => 'Inactive fixture'] as $group => $name) {
	$html = getPage('index', [], ['group' => $group]);
	checkUi(str_contains($html, $name), 'Group missing expected contact');
	foreach (['Outreach fixture','Staff fixture','Inactive fixture'] as $other) {
		if ($other !== $name) checkUi(!str_contains($html, '>' . $other . '</a>'), 'Group leaked other contact');
	}
}
$html = getPage('index', [], ['language' => '1']);
checkUi(str_contains($html, '>Outreach fixture</a>') && !str_contains($html, '>Staff fixture</a>'), 'Language filter failed');
$html = getPage('index', [], ['category' => '1']);
checkUi(str_contains($html, '>Staff fixture</a>') && !str_contains($html, '>Outreach fixture</a>'), 'Category filter failed');
foreach (['view','edit'] as $action) {
	$html = getPage($action, ['id' => 1]);
	checkUi(str_contains($html, $action === 'view' ? 'col-lg-6' : 'col-xl-8')
		&& str_contains($html, $action === 'view' ? 'sw-remaining-details' : 'col-xl-4'), 'Missing side-by-side layout');
	checkUi(str_contains($html, 'Steppe West outreach') && !str_contains($html, '>SW00001<'), 'Outreach panel or legacy-code removal failed');
}
$html = getPage('view', ['id' => 2]);
checkUi(!str_contains($html, 'id="outreach"') && str_contains($html, 'class="col-12 sw-contact-card"'), 'Contact without outreach must use full width without an outreach panel');
$html = getPage('view', ['id' => 1]);
$channelDom = new DOMDocument();
@$channelDom->loadHTML($html);
$channelLinks = (new DOMXPath($channelDom))->query('//a[@href="https://example.test/channel"]');
checkUi($channelLinks->length === 1
	&& $channelLinks[0]->getAttribute('target') === '_blank'
	&& $channelLinks[0]->getAttribute('rel') === 'noopener noreferrer',
	'Channel links must open separately with safe relationship attributes');
$remainingStart = strpos($html, 'sw-remaining-details');
checkUi(substr_count($html, 'Additional name fixture') === 1
	&& strpos($html, 'Additional name fixture') > $remainingStart
	&& strpos($html, 'Additional note fixture') > $remainingStart
	&& strpos($html, 'id="outreach"') < $remainingStart, 'Remaining details must render once below both columns');
try { getPage('outreach-save', ['id' => 1]); throw new RuntimeException('GET write allowed'); }
catch (yii\web\MethodNotAllowedHttpException $expected) {}
$app->user->allowContacts = false;
try { getPage('index'); throw new RuntimeException('Permission bypass'); }
catch (yii\web\ForbiddenHttpException $expected) {}
$app->user->allowContacts = true;
try { getPage('index', [], ['group' => ['invalid']]); throw new RuntimeException('Array filter accepted'); }
catch (yii\web\BadRequestHttpException $expected) {}
$app->request->setQueryParams([]);
$model = common\models\ContactOutreach::findOne(1);
$revision = backend\controllers\ContactsController::outreachRevision($model);
$payload = ['revision' => $revision, 'workflow_status_code' => 'review', 'scope_tier_code' => 'central_asia',
	'content_fit_code' => 'high', 'english_gap_code' => '', 'contactability_code' => 'direct', 'priority_code' => 'a',
	'also_english' => '0', 'source_index' => 999, 'lead_id' => 'SW99999', 'created_by' => 'attacker'];
$_SERVER['REQUEST_METHOD'] = 'POST';
$app->request->setBodyParams(['Outreach' => $payload]);
$result = $app->runAction('contacts/outreach-save', ['id' => 1]);
checkUi($result instanceof yii\web\Response && $result->statusCode === 302, 'Save failed');
$saved = common\models\ContactOutreach::findOne(1);
checkUi($saved->workflow_status_code === 'review' && (int)$saved->also_english === 0, 'Values not saved');
checkUi((int)$saved->source_index === 1 && $saved->lead_id === 'SW00001' && $saved->created_by === '4', 'Source fields overwritten');
checkUi((string)$saved->updated_by === '99' && (int)$saved->created_at === 50, 'Audit fields incorrect');
checkUi($saved->source_data === '{"evidence":"preserve"}', 'Evidence overwritten');
$app->request->setBodyParams(['Outreach' => $payload]);
$html = $app->runAction('contacts/outreach-save', ['id' => 1]);
checkUi($app->response->statusCode === 422 && str_contains($html, 'another session'), 'Stale save accepted');
$payload['revision'] = backend\controllers\ContactsController::outreachRevision($saved);
$payload['scope_tier_code'] = 'invalid';
$app->request->setBodyParams(['Outreach' => $payload]);
$html = $app->runAction('contacts/outreach-save', ['id' => 1]);
checkUi($app->response->statusCode === 422 && common\models\ContactOutreach::findOne(1)->scope_tier_code === 'central_asia', 'Invalid value saved');
function inlinePatch(string $field, string $value, string $revision, int $id = 1): array {
	$_SERVER['REQUEST_METHOD'] = 'POST';
	Yii::$app->response->statusCode = 200;
	Yii::$app->request->setBodyParams(compact('field', 'value', 'revision'));
	return Yii::$app->runAction('contacts/inline-save', ['id' => $id])->data;
}
foreach (common\models\ContactOutreach::OPTIONS as $field => $options) {
	foreach (array_keys($options) as $code) {
		checkUi(common\models\ContactOutreach::colourTone($field, $code) !== 'unset', 'Missing colour for ' . $field . '/' . $code);
		$saved = common\models\ContactOutreach::findOne(1);
		$result = inlinePatch($field, (string)$code, backend\controllers\ContactsController::outreachRevision($saved));
		checkUi(isset($result['revision']), 'Allowed code rejected: ' . $field . '/' . $code);
	}
	$saved = common\models\ContactOutreach::findOne(1);
	$revision = backend\controllers\ContactsController::outreachRevision($saved);
	$result = inlinePatch($field, 'invalid', $revision);
	checkUi($app->response->statusCode === 422 && isset($result['error']), 'Unknown code accepted');
	$result = inlinePatch($field, '', $revision);
	checkUi(isset($result['revision']) && common\models\ContactOutreach::findOne(1)->$field === null, 'Null not preserved');
	inlinePatch($field, '', $revision);
	checkUi($app->response->statusCode === 409, 'Stale inline patch accepted');
}
checkUi(common\models\ContactOutreach::colourTone('also_english', 0) === 'warning', 'No must have an assessed colour');
checkUi(common\models\ContactOutreach::colourTone('also_english', null) === 'unset', 'Null must remain neutral');
checkUi(common\models\ContactOutreach::colourTone('content_fit_code', 'High') === 'success', 'Legacy display colour failed');
checkUi(common\models\ContactOutreach::colourTone('workflow_status_code', 'do_not_contact') === 'danger-strong', 'Suppression colour failed');
$contact = p2m\contacts\models\ContactsContact::findOne(1);
$editor = new p2m\contacts\components\ContactEditor($contact);
$oldRevision = $editor->revision;
foreach (['primary_language_id', 'place_id'] as $field) {
	$revision = (new p2m\contacts\components\ContactEditor(p2m\contacts\models\ContactsContact::findOne(1)))->revision;
	$result = inlinePatch($field, '999999', $revision);
	checkUi($app->response->statusCode === 422, 'Missing lookup accepted');
	$result = inlinePatch($field, '1', $revision);
	checkUi(isset($result['revision']) && p2m\contacts\models\ContactsContact::findOne(1)->$field == 1, 'Lookup save failed');
	inlinePatch($field, '', $revision);
	checkUi($app->response->statusCode === 409, 'Stale lookup change accepted');
	$result = inlinePatch($field, '', $result['revision']);
	checkUi(isset($result['revision']) && p2m\contacts\models\ContactsContact::findOne(1)->$field === null, 'Lookup clear failed');
}
$editor = new p2m\contacts\components\ContactEditor(p2m\contacts\models\ContactsContact::findOne(1));
$oldRevision = $editor->revision;
$result = inlinePatch('kind', 'person', $oldRevision);
checkUi(isset($result['revision']) && p2m\contacts\models\ContactsContact::findOne(1)->kind === 'person', 'Kind patch failed');
checkUi(!$editor->save(['revision' => $oldRevision, 'contact' => ['display_name' => 'Stale overwrite']]), 'Old full editor overwrote inline change');
inlinePatch('kind', 'organisation', $oldRevision);
checkUi($app->response->statusCode === 409, 'Stale kind patch accepted');
$result = inlinePatch('category_add', '1', $result['revision']);
checkUi(isset($result['revision']) && p2m\contacts\models\ContactsContactCategory::find()->where(['contact_id' => 1, 'category_id' => 1])->exists(), 'Category add failed');
$result = inlinePatch('category_add', '1', $result['revision']);
checkUi(p2m\contacts\models\ContactsContactCategory::find()->where(['contact_id' => 1])->count() == 1, 'Duplicate category');
$result = inlinePatch('category_remove', '1', $result['revision']);
checkUi(isset($result['revision']) && !p2m\contacts\models\ContactsContactCategory::find()->where(['contact_id' => 1])->exists(), 'Category remove failed');
$result = inlinePatch('category_add', '9999', $result['revision']);
checkUi($app->response->statusCode === 422, 'Missing category accepted');
try { inlinePatch('source_index', '999', 'ignored'); throw new RuntimeException('Source write allowed'); }
catch (yii\web\BadRequestHttpException $expected) {}
try { getPage('inline-save', ['id' => 1]); throw new RuntimeException('GET inline write allowed'); }
catch (yii\web\MethodNotAllowedHttpException $expected) {}
$app->user->allowContacts = false;
try { inlinePatch('kind', 'person', 'ignored'); throw new RuntimeException('Inline permission bypass'); }
catch (yii\web\ForbiddenHttpException $expected) {}
$app->user->allowContacts = true;
$app->request->enableCsrfValidation = true;
try { inlinePatch('kind', 'person', 'ignored'); throw new RuntimeException('Missing CSRF token accepted'); }
catch (yii\web\BadRequestHttpException $expected) {}
$app->request->enableCsrfValidation = false;
$html = getPage('view', ['id' => 1]);
checkUi(str_contains($html, 'role="combobox"') && str_contains($html, 'Contact Details') && str_contains($html, 'Declined'), 'Inline UI missing');
checkUi(str_contains($html, 'data-inline-field="primary_language_id"') && str_contains($html, 'data-inline-field="place_id"'), 'Inline language/location missing');
echo "PASS: directory, layouts, escaped values, permissions, POST-only writes, every controlled code, null/zero, protected provenance, audit, kind/category add/remove, duplicate prevention and stale-save rejection.\n";
