<?php
/**
 * frontend/controllers/SiteController.php
 *
 * @author Pedro Plowman
 * @copyright Copyright (c) 2026 Steppe West
 * @link https://steppewest.com/
 * @license MIT
 */

/**
 * Use this class with...
 *
 * use frontend\controllers\SiteController;
 */

namespace frontend\controllers;

use Yii;
use yii\base\InvalidArgumentException;
use yii\web\BadRequestHttpException;
use yii\web\Controller;
use yii\web\ErrorAction;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
//use common\models\LoginForm;
//use frontend\models\PasswordResetRequestForm;
//use frontend\models\ResetPasswordForm;
//use frontend\models\SignupForm;
//use frontend\models\ContactForm;
//use frontend\models\ResendVerificationEmailForm;
//use frontend\models\VerifyEmailForm;

use common\controllers\SwBaseController;

use frontend\services\SwLanguageService;
use frontend\services\SwPageService;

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
			$this->layout = 'error';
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
				'only' => ['login', 'logout', 'signup'],
				'rules' => [
					[
						'allow' => true,
						'actions' => ['login', 'signup'],
						'roles' => ['?'],
					],
					[
						'allow' => true,
						'actions' => ['logout'],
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
				'layout' => 'error', // uses @frontend/views/layouts/error.php
			],
			'captcha' => [
				'class' => \yii\captcha\CaptchaAction::class,
				'fixedVerifyCode' => YII_ENV_TEST ? 'testme' : null,
			],
		];
	}

    /** Render the published letter through the normal frontend controller. */
    public function actionIndex(?string $slug = null, ?string $lc = null)
    {
        $languages = new SwLanguageService();
        $pages = new SwPageService();
        if ($lc === null && $slug !== null) {
            [$candidate] = $languages->resolveRequestedLanguage($slug);
            if ($candidate !== null) {
                $lc = $slug;
                $slug = null;
            }
        }
        [$language, $legacy] = $languages->resolveRequestedLanguage($lc);
        $page = $slug === null ? $pages->findHomePage() : $pages->findActivePageBySlug($slug);
        if ($page === null || $language === null ||
            ($translation = $pages->findPageTranslation((int)$page->id, (int)$language->id)) === null) {
            throw new \yii\web\NotFoundHttpException('Page not found.');
        }
        $canonicalPath = $pages->path($page, $lc === null ? null : $language->code);
        if ($legacy || ($slug !== null && ($page->is_home || $slug !== $pages->primarySlug((int)$page->id)))) {
            return $this->redirect($canonicalPath, 301);
        }
        Yii::$app->language = $language->html_lang ?: $language->code;
        $this->layout = '@frontend/views/letter/layouts/main';
        return $this->render('@frontend/views/letter/site/index', [
            'page' => $page, 'translation' => $translation, 'language' => $language,
            'languages' => $pages->languagesForPage((int)$page->id),
            'faqs' => $pages->findFaqsForPage((int)$page->id, (int)$language->id),
            'canonicalPath' => $canonicalPath,
        ]);
    }

	/**
	 * Displays contact page.
	 *
	 * @return mixed
	public function actionContact()
	{
		$model = new ContactForm();
		if ($model->load(Yii::$app->request->post()) && $model->validate()) {
			if ($model->sendEmail(Yii::$app->params['adminEmail'])) {
				Yii::$app->session->setFlash('success', 'Thank you for contacting us. We will respond to you as soon as possible.');
			} else {
				Yii::$app->session->setFlash('error', 'There was an error sending your message.');
			}

			return $this->refresh();
		}

		return $this->render('contact', [
			'model' => $model,
		]);
	}
	 */

	/**
	 * Displays about page.
	 *
	 * @return mixed
	 */
	public function actionAbout()
	{
		return $this->render('about');
	}
}
