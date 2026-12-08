<?php
/**
 * @backend/controllers/SiteController.php
 *
 * @author Pedro Plowman
 * @copyright Copyright (c) 2025 Steppe West
 * @link https://steppewest.com/
 * @license MIT
 */

namespace backend\controllers;

use Yii;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use yii\web\ErrorAction;
use yii\web\Response;
use common\controllers\SwBaseController;
use common\models\LoginForm;
use backend\assets\SBAdminAsset;

/**
 * Site controller
 */
class SiteController extends SwBaseController
{
	public $layout = 'main';

	/**
	 * {@inheritdoc}
	 */
	public function beforeAction($action)
	{
		if (!parent::beforeAction($action)) {
			return false;
		}

		if ($action->id === 'error') {
			$this->layout = 'alternate';
		}
		else {
			$this->layout = 'main';
		}

		return true;
	}

	/**
	 * {@inheritdoc}
	 */
	public function behaviors()
	{
		return [
			'access' => [
				'class' => AccessControl::class,
				'rules' => [
					[
						'actions' => ['login', 'error', 'set-language'],
						'allow' => true,
					],
					[
						'actions' => ['logout', 'index', 'set-language'],
						'allow' => true,
						'roles' => ['@'],
					],
				],
			],
			'verbs' => [
				'class' => VerbFilter::class,
				'actions' => [
					'logout' => ['post'],
				],
			],
		];
	}

	/**
	 * {@inheritdoc}
	 */
	public function actions()
	{
		return [
			'error' => [
				'class' => ErrorAction::class,
				'layout' => 'alternate', // uses @backend/views/layouts/error.php
			],
		];
	}

	/**
	 * Displays homepage.
	 *
	 * @return string
	 */
	public function actionIndex()
	{
		$this->layout = 'main';
		return $this->render('index', [
			'directory' => ContactsController::canAccessDirectory()
				? ContactsController::directoryData(['routes' => [
					'index' => '/site/index', 'view' => '/contacts/view',
					'edit' => '/contacts/edit', 'create' => '/contacts/create', 'save' => '/contacts/save',
				]]) : null,
		]);
	}

	/**
	 * Login action.
	 *
	 * @return string|Response
	 */
	public function actionLogin()
	{
		if (!Yii::$app->user->isGuest) {
			return $this->goHome();
		}

		$model = new LoginForm();
		if ($model->load(Yii::$app->request->post()) && $model->login()) {
			return $this->goBack();
		}

		$model->password = '';

		// Use the minimal auth layout
		$this->layout = 'alternate';

		return $this->render('login', [
			'model' => $model,
		]);
	}

	/**
	 * Logout action.
	 *
	 * @return Response
	 */
	public function actionLogout()
	{
		Yii::$app->user->logout();

		return $this->goHome();
	}

	/**
	 * Error action.
	 */
	public function actionError()
	{
		// Same minimal layout for error pages
		$this->layout = 'error';

		return $this->render('error', [
			'exception' => Yii::$app->errorHandler->exception,
		]);
	}

	public function actionSetLanguage($lang)
	{
		$allowed = ['en', 'ru', 'kk', 'ky', 'tg', 'uz'];

		if (in_array($lang, $allowed, true)) {
			Yii::$app->language = $lang;

			Yii::$app->session->set('userLanguage', $lang);

			Yii::$app->response->cookies->add(new \yii\web\Cookie([
				'name' => 'userLanguage',
				'value' => $lang,
				'expire' => time() + 86400 * 365, // 1 year
				'httpOnly' => true,
				'sameSite' => \yii\web\Cookie::SAME_SITE_LAX,
			]));
		}

		//return $this->goBack(Yii::$app->request->referrer ?: ['/site/index']);
		return $this->redirect(Yii::$app->request->referrer ?: Yii::$app->homeUrl);
	}
}
