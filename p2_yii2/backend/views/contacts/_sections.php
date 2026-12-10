<?php
use yii\helpers\Html;
use yii\helpers\ArrayHelper;

$sectionHeadingTag = 'h3';
$e = static fn ($value) => Html::encode((string)$value);
$maps = [];
foreach ($lookups as $key => $records) {
	$maps[$key] = ArrayHelper::map($records, 'id', $key === 'contacts' ? 'display_name' : 'name');
}
$headings = [
	'names' => Yii::t('p2m/cts', 'Names'),
	'channels' => Yii::t('p2m/cts', 'Contact methods'),
	'addresses' => Yii::t('p2m/cts', 'Addresses'),
	'relationships' => Yii::t('p2m/cts', 'Relationships'),
	'notes' => Yii::t('p2m/cts', 'Notes')
];
$nameKinds = [
	'alias' => Yii::t('p2m/cts', 'Alias'),
	'native' => Yii::t('p2m/cts', 'Native'),
	'translation' => Yii::t('p2m/cts', 'Translation'),
	'transliteration' => Yii::t('p2m/cts', 'Transliteration'),
	'former' => Yii::t('p2m/cts', 'Former')
];
?>
		<?php foreach ($groups as $group): ?>
		<?php $heading = $headings[$group]; ?>
		<?php if (!$editor->rows[$group] && !($group === 'relationships' && $incoming)) continue; ?>
		<section class="border-top pt-3 mt-4">
			<?= Html::tag($sectionHeadingTag, $e($heading), ['class' => 'h6 text-muted mb-3']) ?>
			<?php if (!$editor->rows[$group] && !($group === 'relationships' && $incoming)): ?>
			<p class="small text-muted mb-0">
				<?= $e(Yii::t('p2m/cts', 'Nothing recorded.')) ?>
			</p>
			<?php endif ?>
		<?php foreach ($editor->rows[$group] as $row): ?>
			<div class="mb-3 text-break">
				<?php if ($group === 'channels'):
					$url = null;
					$type = null;
					foreach ($lookups['channelTypes'] as $candidate) {
						if ($candidate->id == $row['channel_type_id']) {
							$type = $candidate;
							break;
						}
					}
					if ($type && $type->value_kind === 'url'
						&& preg_match('~^https?://~i', $row['value'])) {
						$url = $row['value'];
					}
					if ($type && $type->value_kind === 'email'
						&& filter_var($row['value'], FILTER_VALIDATE_EMAIL)) {
						$url = 'mailto:' . $row['value'];
					}
					if ($type && $type->value_kind === 'phone'
						&& preg_match('/^\\+[0-9]+$/D', $row['value'])) {
						$url = 'tel:' . $row['value'];
					}
				?>
				<div class="small text-muted">
					<?= $e(($maps['channelTypes'][$row['channel_type_id']] ?? '') . ($row['label'] ? ' · ' . $row['label'] : '')) ?>
				</div>
				<?php $linkText = $e($row['display_value'] ?: $row['value']); ?>
				<?= $url
					? Html::a($linkText, $url, ['target' => '_blank', 'rel' => 'noopener noreferrer'])
					: $linkText
				?>
				<?php if (!$row['is_active']): ?>
				<span class="badge bg-secondary">
					<?= $e(Yii::t('p2m/cts', 'Inactive')) ?>
				</span>
				<?php endif ?>
				<?php elseif ($group === 'names'): ?>
				<div><?= $e($row['name']) ?></div>
				<div class="small text-muted">
					<?= $e($nameKinds[$row['kind']] ?? $row['kind']) ?>
					<?= $row['language_code'] ? ' · ' . $e($row['language_code']) : '' ?>
				</div>
				<?php elseif ($group === 'addresses'): ?>
				<div class="small text-muted">
					<?= $e($row['label']) ?>
				</div>
				<div><?= nl2br($e($row['address'])) ?></div>
				<div>
					<?= $e(($maps['places'][$row['place_id'] ?? ''] ?? '') . ' ' . ($row['postal_code'] ?? '')) ?>
				</div>
				<?php if (!$row['is_active']): ?>
				<span class="badge bg-secondary">
					<?= $e(Yii::t('p2m/cts', 'Inactive')) ?>
				</span>
				<?php endif ?>
				<?php elseif ($group === 'relationships'): ?>
				<div class="small text-muted">
					<?= $e($maps['relationshipTypes'][$row['relationship_type_id']] ?? '') ?>
				</div>
				<?= Html::a(
					$e($maps['contacts'][$row['related_contact_id']] ?? ''),
					[$routes['view'],
					'id' => $row['related_contact_id']]
				) ?>
				<?php if ($row['role_title']): ?>
				<div><?= $e($row['role_title']) ?></div>
				<?php endif ?>
				<?php if ($row['started_on'] || $row['ended_on']): ?>
				<div class="small text-muted">
					<?= $e(($row['started_on'] ?: '…') . ' — ' . ($row['ended_on'] ?: Yii::t('p2m/cts', 'Present'))) ?>
				</div>
				<?php endif ?>
				<?php else: ?>
				<?= nl2br($e($row['body'])) ?>
				<?php endif ?>
			</div>
			<?php endforeach ?>
		<?php if ($group === 'relationships'): ?>
			<?php foreach ($incoming as $relation): ?>
			<div class="mb-3">
				<div class="small text-muted"><?= $e($relation->relationshipType->inverse_name) ?></div>
				<?= Html::a($e($relation->contact->display_name), [$routes['view'], 'id' => $relation->contact_id]) ?>
				<?php if ($relation->role_title): ?>
				<div><?= $e($relation->role_title) ?></div>
				<?php endif ?>
				<?php if ($relation->started_on || $relation->ended_on): ?>
				<div class="small text-muted">
					<?= $e(($relation->started_on ?: '…') . ' — ' . ($relation->ended_on ?: Yii::t('p2m/cts', 'Present'))) ?>
				</div>
				<?php endif ?>
				<div class="small text-muted">
					<?= $e(Yii::t('p2m/cts', 'Managed on the linked contact’s card.')) ?>
				</div>
			</div>
			<?php endforeach ?>
			<?php endif ?>
		</section>
		<?php endforeach ?>
