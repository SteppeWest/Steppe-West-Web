<?php
use yii\helpers\Html;
use p2m\helpers\BI;

$this->title = Yii::t('sw', 'Contact Directory');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
	<div>
		<h1 class="mt-4 mb-1"><?= Html::encode($this->title) ?></h1>
		<p class="text-muted mb-0"><?= Html::encode(Yii::t('sw', 'Steppe West people, organisations and outreach.')) ?></p>
	</div>
	<?= Html::a(BI::i('plus-circle') . ' ' . Html::encode(Yii::t('sw', 'New contact')),
		[$routes['create']], ['class' => 'btn btn-primary mt-sm-4']) ?>
</div>
<?= $this->render('/partials/breadcrumbs') ?>
<?= $this->render('_directory', compact('contacts', 'lookups', 'routes', 'directoryFilters', 'directoryStats', 'outreachByContact')) ?>
<?= $this->render('_validationLists') ?>
