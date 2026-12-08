<?php
namespace backend\components;

use Yii;
use yii\base\ActionFilter;
use yii\web\ForbiddenHttpException;

/** Backend-wide ceiling; controller-specific permissions still apply. */
class BackendAccess extends ActionFilter
{
	public static function canAdminister(): bool
	{
		$user = Yii::$app->user;
		return !$user->isGuest && ($user->can('chinggis') || $user->can('khan'));
	}

	public static function requiresPasswordChange(): bool
	{
		$identity = Yii::$app->user->identity;
		return $identity instanceof \Da\User\Model\User && $identity->password_changed_at === null;
	}

	public function beforeAction($action)
	{
		$route = $action->uniqueId;
		// Authentication infrastructure must remain reachable without admin roles.
		if (in_array($route, [
			'site/error', 'site/login', 'site/logout', 'site/set-language',
			'user/security/login', 'user/security/logout', 'user/security/auth', 'user/security/captcha',
			'user/security/confirm', 'user/registration/confirm', 'user/registration/resend',
			'user/recovery/request', 'user/recovery/reset',
		], true)) return true;
		if (self::requiresPasswordChange()) {
			if ($route === 'password/change') return true;
			if (Yii::$app->request->isAjax) {
				Yii::$app->response->statusCode = 403;
				Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
				Yii::$app->response->data = ['error' => Yii::t('sw', 'Change your temporary password before continuing.'),
					'redirect' => \yii\helpers\Url::to(['/password/change'])];
			} else {
				Yii::$app->response->redirect(['/password/change'], 303);
			}
			return false;
		}
		if (self::canAdminister()) return true;
		if (!Yii::$app->user->isGuest && ($route === 'site/index'
			|| str_starts_with($route, 'contacts/'))) return true;
		if (Yii::$app->user->isGuest) {
			Yii::$app->user->loginRequired();
			return false;
		}
		throw new ForbiddenHttpException(Yii::t('sw', 'This area is restricted to administrators.'));
	}
}
