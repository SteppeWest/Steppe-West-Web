<?php
namespace backend\models;

use Yii;
use yii\base\Model;

/** Mandatory replacement of an authenticated user's temporary password. */
class RequiredPasswordForm extends Model
{
	public string $passwordHash = '';
	public $currentPassword = '';
	public $newPassword = '';
	public $repeatPassword = '';

	public function rules()
	{
		return [
			[['currentPassword', 'newPassword', 'repeatPassword'], 'required'],
			[['currentPassword', 'newPassword', 'repeatPassword'], 'string', 'max' => 1024],
			['newPassword', 'string', 'min' => 12],
			['newPassword', function ($attribute) {
				if (strlen($this->$attribute) > 72) {
					$this->addError($attribute, Yii::t('sw', 'Use no more than 72 bytes for your password.'));
				} elseif (Yii::$app->security->validatePassword($this->$attribute, $this->passwordHash)) {
					$this->addError($attribute, Yii::t('sw', 'Choose a different password from your temporary password.'));
				}
			}],
			['repeatPassword', 'compare', 'compareAttribute' => 'newPassword'],
			['currentPassword', function ($attribute) {
				if (!Yii::$app->security->validatePassword($this->$attribute, $this->passwordHash)) {
					$this->addError($attribute, Yii::t('sw', 'The temporary password is incorrect.'));
				}
			}],
		];
	}

	public function attributeLabels()
	{
		return [
			'currentPassword' => Yii::t('sw', 'Temporary Password'),
			'newPassword' => Yii::t('sw', 'New Password'),
			'repeatPassword' => Yii::t('sw', 'Confirm New Password'),
		];
	}
}
