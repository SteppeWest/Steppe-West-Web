<?php
/**
 * views/_card.php
 *
 * @author Pedro Plowman
 * @copyright Copyright &copy; Pedro Plowman, 2026
 * @link https://github.com/p2made
 * @license MIT
 *
 * @package p2made/p2y2-contacts
 */

use yii\helpers\Html;
use yii\helpers\ArrayHelper;

$contact = $editor->contact;
$e = static fn ($value) => Html::encode((string) $value);
$maps = [];
foreach ($lookups as $key => $records) {
	$maps[$key] = ArrayHelper::map(
		$records, 'id',
		$key === 'contacts' ? 'display_name' : 'name'
	);
}
?>
<article class="card">
	<div class="card-body p-4">
		<div class="d-flex justify-content-between align-items-start gap-3 mb-3">
			<div>
				<?= Html::tag(
					$headingTag ?? 'h2',
					$e($contact->display_name),
					['class' => 'h3 mb-1']
				) ?>
				<?php if ( $contact->raw_name && $contact->raw_name !== $contact->display_name ): ?>
				<p class="text-muted mb-1"><?= $e($contact->raw_name) ?></p>
				<?php endif ?>
		<?php if (!$contact->is_active): ?>
				<span class="badge bg-secondary"> <?= $e(Yii::t('p2m/cts', 'Inactive')) ?> </span>
				<?php endif ?>
			</div>
		</div>
		<?php if (Yii::$app->request->get('saved') === '1'): ?>
		<div class="alert alert-success d-flex justify-content-between" role="status" data-saved-alert>
			<?= $e(Yii::t('p2m/cts', 'Contact saved.')) ?>
			<button type="button" class="btn-close" aria-label="Close" data-close-alert></button>
		</div>
		<?php endif ?>
		<dl class="row mb-0 mt-2">
			<dt class="col-sm-4 text-muted fw-normal"><?= Html::label($e(Yii::t('p2m/cts', 'Language')), 'contact-language') ?></dt>
			<dd class="col-sm-8">
				<?= Html::dropDownList('primary_language_id', $contact->primary_language_id,
					['' => Yii::t('p2m/cts', 'Not recorded')] + $maps['languages'],
					['id' => 'contact-language', 'class' => 'form-select', 'data-inline-field' => 'primary_language_id']) ?>
			</dd>
			<dt class="col-sm-4 text-muted fw-normal"><?= Html::label($e(Yii::t('sw', 'Location')), 'contact-location') ?></dt>
			<dd class="col-sm-8">
				<?= Html::dropDownList('place_id', $contact->place_id,
					['' => Yii::t('p2m/cts', 'Not recorded')] + $maps['places'],
					['id' => 'contact-location', 'class' => 'form-select', 'data-inline-field' => 'place_id']) ?>
			</dd>
		</dl>
		<?php if ($contact->notes): ?>
		<p class="mt-3 mb-0"><?= nl2br($e($contact->notes)) ?></p>
		<?php endif ?>
		<?= $this->render('_sections', compact('editor', 'lookups', 'incoming', 'routes') + ['groups' => ['channels']]) ?>
	</div>
</article>
