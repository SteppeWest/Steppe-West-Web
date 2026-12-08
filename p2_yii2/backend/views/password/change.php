<?php
use yii\helpers\Html;
use yii\bootstrap5\ActiveForm;

$this->title = Yii::t('sw', 'Change Your Password');
?>
<h1 class="h3 mb-3"><?= Html::encode($this->title) ?></h1>
<p><?= Html::encode(Yii::t('sw', 'Replace your temporary password before continuing. Use at least 12 characters.')) ?></p>
<?php $form = ActiveForm::begin(['enableClientValidation' => false]); ?>
	<?= $form->errorSummary($model) ?>
	<?= $form->field($model, 'currentPassword')->passwordInput(['autocomplete' => 'current-password']) ?>
	<?= $form->field($model, 'newPassword')->passwordInput(['autocomplete' => 'new-password']) ?>
	<?= $form->field($model, 'repeatPassword')->passwordInput(['autocomplete' => 'new-password']) ?>
	<?= Html::submitButton(Yii::t('sw', 'Change Password'), ['class' => 'btn btn-primary']) ?>
<?php ActiveForm::end(); ?>
<?= Html::beginForm(['/user/security/logout'], 'post', ['class' => 'mt-3']) ?>
	<?= Html::submitButton(Yii::t('sw', 'Sign Out'), ['class' => 'btn btn-link p-0']) ?>
<?= Html::endForm() ?>
