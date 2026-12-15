<?php
use yii\helpers\Html;
use backend\assets\SwContactsAsset;

SwContactsAsset::register($this);
$this->title = Yii::t('sw', 'Edit outreach');
$this->params['breadcrumbs'][] = ['label' => Yii::t('sw', 'Contacts'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="sw-contacts pb-4">
	<h1 class="mt-4"><?= Html::encode($this->title) ?></h1>
	<?= $this->render('/partials/breadcrumbs') ?>
	<p><?= Html::a(Html::encode(Yii::t('sw', 'Back to contact')), ['view', 'id' => $outreach->contact_id], ['class' => 'btn btn-outline-secondary']) ?></p>
	<div class="row"><div class="col-12 col-lg-8 col-xl-6">
		<?= $this->render('_outreach', ['outreach' => $outreach, 'editable' => true, 'revision' => $revision]) ?>
	</div></div>
</div>
