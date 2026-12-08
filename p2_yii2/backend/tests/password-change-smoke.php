<?php
/** Mandatory password flow, entirely in the existing in-memory test database. */
require __DIR__ . '/backend-access-smoke.php';

class PasswordTestIdentity extends \Da\User\Model\User
{
	public function behaviors() { return []; }
}
class PasswordTestController extends \backend\controllers\PasswordController
{
	public function render($view, $params = [])
	{
		return $this->getView()->render('@backend/views/password/change.php', $params, $this);
	}
}
$app->db->createCommand()->createTable('{{%user}}', [
	'id' => 'INTEGER PRIMARY KEY', 'username' => 'TEXT', 'email' => 'TEXT',
	'password_hash' => 'TEXT', 'auth_key' => 'TEXT', 'password_changed_at' => 'INTEGER', 'updated_at' => 'INTEGER',
])->execute();
$temporary = 'FixtureTemporaryPasswordOnly';
$app->db->createCommand()->insert('{{%user}}', [
	'id' => 99, 'username' => 'fixture', 'email' => 'fixture@example.test',
	'password_hash' => password_hash($temporary, PASSWORD_BCRYPT, ['cost' => 4]),
	'auth_key' => 'old-remembered-key', 'password_changed_at' => null, 'updated_at' => 1,
])->execute();
$identity = PasswordTestIdentity::findOne(99);
$app->user->setIdentity($identity);
$app->user->roles = ['chinggis'];
$app->controllerMap['password'] = PasswordTestController::class;
$filter = $app->getBehavior('backendAccess');
$controller = new BackendAreaTestController('contacts', $app);
checkUi(backend\components\BackendAccess::requiresPasswordChange(), 'Temporary account not flagged');
foreach (['index', 'inline-save'] as $action) {
	$app->response->statusCode = 200;
	checkUi(!$filter->beforeAction(new yii\base\InlineAction($action, $controller, 'actionIndex'))
		&& $app->response->statusCode === 303, 'Temporary administrator bypassed mandatory change');
}
$app->request->headers->set('X-Requested-With', 'XMLHttpRequest');
checkUi(!$filter->beforeAction(new yii\base\InlineAction('inline-save', $controller, 'actionIndex'))
	&& $app->response->statusCode === 403 && isset($app->response->data['redirect']), 'AJAX bypassed mandatory change');
$app->request->headers->remove('X-Requested-With');
$app->response->format = yii\web\Response::FORMAT_HTML;
$app->response->statusCode = 200;
$_SERVER['REQUEST_METHOD'] = 'GET';
$html = $app->runAction('password/change');
checkUi(str_contains($html, 'Temporary Password') && !str_contains($html, $temporary), 'Password form missing or leaked secret');
foreach ([['wrong', 'AValidReplacementPassword'], [$temporary, 'short'], [$temporary, $temporary], [$temporary, str_repeat('x', 73)]] as [$current, $new]) {
	$form = new backend\models\RequiredPasswordForm(['passwordHash' => $identity->password_hash,
		'currentPassword' => $current, 'newPassword' => $new, 'repeatPassword' => $new]);
	checkUi(!$form->validate(), 'Invalid password input accepted');
}
$replacement = 'FixtureReplacementPasswordOnly';
$_SERVER['REQUEST_METHOD'] = 'POST';
$app->request->setBodyParams(['RequiredPasswordForm' => [
	'currentPassword' => $temporary, 'newPassword' => $replacement, 'repeatPassword' => $replacement,
]]);
$result = $app->runAction('password/change');
$saved = PasswordTestIdentity::findOne(99);
checkUi($result->statusCode === 303 && $saved->password_changed_at !== null, 'Mandatory change did not complete');
checkUi(password_verify($replacement, $saved->password_hash) && !password_verify($temporary, $saved->password_hash), 'Password replacement failed');
checkUi($saved->auth_key !== 'old-remembered-key', 'Remembered temporary login not invalidated');
checkUi(!backend\components\BackendAccess::requiresPasswordChange(), 'Account stayed locked after change');
checkUi($filter->beforeAction(new yii\base\InlineAction('index', $controller, 'actionIndex')), 'Changed account cannot resume contacts');
$app->user->roles = ['bek'];
try {
	$filter->beforeAction(new yii\base\InlineAction('index', new BackendAreaTestController('restricted', $app), 'actionIndex'));
	throw new RuntimeException('Password change granted administrator privileges');
} catch (yii\web\ForbiddenHttpException $expected) {}
echo "PASS: required-password GET/POST flow, administrator and AJAX bypass prevention, current-password check, password policy, hash replacement, auth-key rotation and preserved roles.\n";
