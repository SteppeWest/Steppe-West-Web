<?php
namespace backend\controllers;

use Yii;
use backend\components\BackendAccess;
use backend\models\RequiredPasswordForm;
use yii\web\Controller;

class PasswordController extends Controller
{
	public $layout = 'auth';

	public function behaviors()
	{
		return [
			'access' => ['class' => \yii\filters\AccessControl::class,
				'rules' => [['allow' => true, 'roles' => ['@']]]],
			'verbs' => ['class' => \yii\filters\VerbFilter::class, 'actions' => ['change' => ['GET', 'POST']]],
		];
	}

	public function actionChange()
	{
		if (!BackendAccess::requiresPasswordChange()) return $this->redirect(['/site/index']);
		$identity = Yii::$app->user->identity;
		$model = new RequiredPasswordForm(['passwordHash' => $identity->password_hash]);
		Yii::$app->response->headers->set('Cache-Control', 'no-store');
		if ($model->load(Yii::$app->request->post()) && $model->validate()) {
			$values = [
				'password_hash' => Yii::$app->security->generatePasswordHash($model->newPassword, 13),
				'password_changed_at' => time(), 'updated_at' => time(),
				'auth_key' => Yii::$app->security->generateRandomString(32),
			];
			$changed = $identity::updateAll($values, [
				'id' => $identity->id, 'password_hash' => $model->passwordHash, 'password_changed_at' => null,
			]);
			if ($changed === 1) {
				$identity->refresh();
				// Rotate this session and remove any remembered temporary-password login.
				Yii::$app->user->login($identity, 0);
				Yii::$app->session->setFlash('success', Yii::t('sw', 'Your password has been changed.'));
				return $this->redirect(['/site/index'], 303);
			}
			$model->addError('currentPassword', Yii::t('sw', 'Your account changed in another session. Sign out and sign in again.'));
		}
		$model->currentPassword = $model->newPassword = $model->repeatPassword = '';
		return $this->render('change', ['model' => $model]);
	}
}
