<?php
use yii\helpers\Html;
use yii\helpers\Url;
use common\models\ContactOutreach;
use backend\controllers\ContactsController;

$e = static fn ($v) => Html::encode((string)$v);
$fields = [
	'workflow_status_code' => 'Workflow status', 'scope_tier_code' => 'Scope tier',
	'content_fit_code' => 'Content fit', 'english_gap_code' => 'English gap',
	'contactability_code' => 'Contactability', 'priority_code' => 'Lead priority', 'also_english' => 'Also English',
];
?>
<section class="card sw-outreach-card" id="outreach">
	<div class="card-body p-4">
		<h2 class="h6 mb-3"><?= $e(Yii::t('sw', 'Steppe West outreach')) ?></h2>
		<?php if (!$outreach): ?>
			<p class="text-muted mb-0"><?= $e(Yii::t('sw', 'This contact has no outreach record. Staff and other contacts can be managed independently of outreach.')) ?></p>
		<?php else: ?>
			<div data-inline-scope data-revision="<?= $e(ContactsController::outreachRevision($outreach)) ?>"
				data-url="<?= $e(Url::to(['inline-save', 'id' => $outreach->contact_id])) ?>">
				<?= Html::errorSummary($outreach, ['class' => 'alert alert-danger']) ?>
				<?php foreach ($fields as $field => $label): ?>
					<div class="sw-outreach-row mb-2">
						<?= Html::label($e(Yii::t('sw', $label)), 'outreach-' . $field, ['class' => 'text-muted']) ?>
						<?php $options = ContactOutreach::options($field);
						$value = ContactOutreach::canonical($outreach->$field);
						if ($value !== null && !array_key_exists($value, $options)) $options[$value] = (string)$value;
						?>
						<?= Html::dropDownList($field, $value, $options, [
							'id' => 'outreach-' . $field,
							'class' => 'form-select sw-outreach-select sw-tone-' . ContactOutreach::colourTone($field, $value),
							'data-inline-field' => $field,
							'data-colour-tones' => \yii\helpers\Json::encode(ContactOutreach::COLOUR_TONES[$field]),
							'disabled' => !($editable ?? true),
							'title' => $field === 'english_gap_code' ? Yii::t('sw', 'Gap in English-language content, not English-speaking ability.') : null,
						]) ?>
					</div>
				<?php endforeach; ?>
				<span class="small text-muted" data-inline-status role="status" aria-live="polite"></span>
				<noscript><p><?= $e(Yii::t('sw', 'JavaScript is required for inline updates.')) ?></p></noscript>
			</div>
			<details class="border-top pt-3 mt-3">
				<summary class="fw-semibold mb-3"><?= $e(Yii::t('sw', 'Source and import details')) ?></summary>
				<dl class="row sw-outreach-meta small mb-0">
					<?php foreach (['source_platform' => 'Source platform', 'source_index' => 'Source index', 'source_date' => 'Source date', 'legacy_check' => 'Legacy check'] as $field => $label): ?>
						<dt class="col-6"><?= $e(Yii::t('sw', $label)) ?></dt>
						<dd class="col-6"><?= $e($outreach->$field === null || $outreach->$field === '' ? '—' : $outreach->$field) ?></dd>
					<?php endforeach; ?>
					<dt class="col-6"><?= $e(Yii::t('sw', 'Imported')) ?></dt>
					<dd class="col-6"><?= $e($outreach->created_at ? Yii::$app->formatter->asDatetime($outreach->created_at) : '—') ?></dd>
				</dl>
			</details>
		<?php endif; ?>
	</div>
</section>
