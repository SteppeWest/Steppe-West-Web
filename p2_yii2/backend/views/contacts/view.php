<?php
/**
 * views/contacts/view.php
 *
 * @author Pedro Plowman
 * @copyright Copyright &copy; Pedro Plowman, 2026
 * @link https://github.com/p2made
 * @license MIT
 *
 * @package p2made/p2y2-contacts
 */

use yii\helpers\Html;
use backend\assets\SwContactsAsset;

/** @var \yii\web\View $this */
/** @var \p2m\contacts\components\ContactEditor $editor */
/** @var bool $editing */

SwContactsAsset::register($this);
$contact = $editor->contact;
$this->title = $contact->isNewRecord
	? Yii::t('p2m/cts', 'New contact')
	: $contact->display_name;
$this->params['breadcrumbs'][] = [
	'label' => Yii::t('p2m/cts', 'Contacts'),
	'url' => [$routes['index']],
];
$this->params['breadcrumbs'][] = $this->title;
$kinds = [
	'person' => Yii::t('p2m/cts', 'Person'),
	'organisation' => Yii::t('p2m/cts', 'Organisation'),
	'unknown' => Yii::t('p2m/cts', 'Unclassified'),
];
$cardParams = compact('editor', 'lookups', 'incoming', 'routes', 'kinds');
?>
<div class="sw-contacts pb-4" data-contacts-workspace>
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 mt-4">
		<h1 class="h2 mb-0"><?= Html::encode($contact->isNewRecord ? $this->title : Yii::t('sw', 'Contact Details')) ?></h1>
		<?= Html::a(
			Yii::t('p2m/cts', 'Back to contacts'),
			[$routes['index']],
			['class' => 'btn btn-outline-secondary']
		) ?>
	</div>
	<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
		<?= $this->render('/partials/breadcrumbs') ?>
		<?php if (!$editing): ?>
			<?= Html::a(Yii::t('sw', 'Edit contact'), [$routes['edit'], 'id' => $contact->id], ['class' => 'btn btn-outline-primary']) ?>
		<?php endif; ?>
	</div>
	<?php if ($editing): ?>
		<div class="row g-4">
			<div class="col-12 <?= $outreach ? 'col-xl-8' : '' ?>">
				<?= $this->render('_edit', $cardParams + ['headingTag' => 'h2']) ?>
			</div>
			<?php if ($outreach): ?>
				<aside class="col-12 col-xl-4" aria-label="<?= Html::encode(Yii::t('sw', 'Steppe West outreach')) ?>">
					<?= $this->render('_outreach', ['outreach' => $outreach, 'editable' => false]) ?>
				</aside>
			<?php endif; ?>
		</div>
	<?php else: ?>
		<div class="row g-0 sw-details-panel card flex-row flex-wrap"
			data-inline-scope data-revision="<?= Html::encode($editor->revision) ?>"
			data-url="<?= Html::encode(\yii\helpers\Url::to(['inline-save', 'id' => $contact->id])) ?>">
			<!-- Classification spans the full row. -->
			<div class="col-12 px-4 pt-4 sw-classification-row">
				<?= $this->render('_classification', compact('editor', 'lookups')) ?>
			</div>
			<!-- Primary details and channels: half width only when outreach exists. -->
			<div class="<?= $outreach ? 'col-12 col-lg-6' : 'col-12' ?> sw-contact-card">
				<?= $this->render('_card', $cardParams + ['headingTag' => 'h2']) ?>
			</div>
			<?php if ($outreach): ?>
				<aside class="col-12 col-lg-6 sw-outreach-column" aria-label="<?= Html::encode(Yii::t('sw', 'Steppe West outreach')) ?>">
					<?= $this->render('_outreach', ['outreach' => $outreach, 'editable' => true]) ?>
				</aside>
			<?php endif; ?>
			<!-- All remaining contact sections span the full row below both columns. -->
			<div class="col-12 px-4 pb-4 sw-remaining-details">
				<?= $this->render('_sections', $cardParams + ['groups' => ['names', 'addresses', 'relationships', 'notes']]) ?>
			</div>
		</div>
	<?php endif; ?>
<?= $this->render('_validationLists') ?>
</div>
