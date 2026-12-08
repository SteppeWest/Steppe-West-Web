<?php
/** Role-ceiling and Dashboard checks using only the isolated contact fixtures. */
require __DIR__ . '/contacts-ui-smoke.php';

class BackendRoleTestUser extends ContactsTestUser
{
	public array $roles = [];
	public function can($permissionName, $params = [], $allowCaching = true)
	{
		return in_array($permissionName, $this->roles, true)
			|| parent::can($permissionName, $params, $allowCaching);
	}
}
class BackendRoleTestIdentity extends ContactsTestIdentity
{
	public string $username = 'fixture';
}
class BackendAreaTestController extends yii\web\Controller
{
	public function actionIndex() { return 'restricted fixture'; }
}
class BackendDashboardTestController extends backend\controllers\SiteController
{
	public function render($view, $params = [])
	{
		return $this->getView()->render('@backend/views/site/index.php', $params, $this);
	}
}
$app->set('user', new BackendRoleTestUser([
	'identityClass' => ContactsTestIdentity::class, 'enableSession' => false,
]));
$app->user->setIdentity(new BackendRoleTestIdentity());
$app->attachBehavior('backendAccess', backend\components\BackendAccess::class);
$app->controllerMap['site'] = BackendDashboardTestController::class;
$app->controllerMap['restricted'] = BackendAreaTestController::class;

foreach ([[], ['editor'], ['manageContacts'], ['khan'], ['chinggis']] as $roles) {
	$app->user->roles = $roles;
	$isAdmin = (bool)array_intersect($roles, ['khan', 'chinggis']);
	checkUi(backend\components\BackendAccess::canAdminister() === $isAdmin, 'Role ceiling misclassified user');
	try {
		getPage('index');
		$app->runAction('restricted/index');
		checkUi($isAdmin, 'Non-admin reached restricted area');
	} catch (yii\web\ForbiddenHttpException $e) {
		checkUi(!$isAdmin, 'Admin denied by backend ceiling');
	}
	$_SERVER['REQUEST_METHOD'] = 'GET';
	$app->request->setQueryParams([]);
	$html = $app->runAction('site/index');
	checkUi(str_contains($html, 'Contact Directory') && str_contains($html, 'Outreach fixture'), 'Dashboard missing directory');
	checkUi(!str_contains($html, 'DataTable Example') && !str_contains($html, 'Tiger Nixon'), 'Demo table still present');
	checkUi(str_contains($html, 'Area Chart Example') === $isAdmin, 'Demo content leaked to non-admin');
	if ($isAdmin) checkUi(strpos($html, 'Contact Directory') < strpos($html, 'Primary Card'), 'Directory is not first');
	$nav = $app->view->render('@backend/views/partials/nav-side.php');
	checkUi(str_contains($nav, 'id="collapseLayouts"') === $isAdmin, 'Sidebar role visibility mismatch');
}
$app->user->roles = [];
$app->request->setQueryParams(['group' => 'staff']);
$html = $app->runAction('site/index');
checkUi(str_contains($html, '>Staff fixture</a>') && !str_contains($html, '>Outreach fixture</a>'), 'Dashboard filtering differs from Contacts');
$app->request->setQueryParams([]);
$app->user->allowContacts = false;
$html = $app->runAction('site/index');
checkUi(!str_contains($html, 'Outreach fixture'), 'Dashboard bypassed contact permission');
$app->user->allowContacts = true;
$filter = $app->getBehavior('backendAccess');
$fakeController = new BackendAreaTestController('site', $app);
checkUi($filter->beforeAction(new yii\base\InlineAction('set-language', $fakeController, 'actionIndex')), 'Language switching denied');
$app->user->setIdentity(null);
checkUi(!backend\components\BackendAccess::canAdminister(), 'Guest received administrator access');
checkUi($filter->beforeAction(new yii\base\InlineAction('error', $fakeController, 'actionIndex')), 'Error handler denied to guest');
echo "PASS: backend route ceiling, administrator roles, sidebar visibility, shared Dashboard directory, ordering, contact-permission preservation and authentication infrastructure.\n";
