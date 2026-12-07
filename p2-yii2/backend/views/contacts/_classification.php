<?php
use yii\helpers\Html;
use yii\helpers\Json;

$categories = [];
foreach ($lookups['categories'] as $category) {
	if ($category->is_active || in_array($category->id, $editor->categories)) {
		$categories[] = ['id' => (string)$category->id, 'name' => $category->name,
			'active' => (bool)$category->is_active];
	}
}
?>
<div class="sw-classification d-flex flex-wrap align-items-start gap-2 mb-3"
	data-inline-scope data-revision="<?= Html::encode($editor->revision) ?>"
	data-url="<?= Html::encode(\yii\helpers\Url::to(['inline-save', 'id' => $editor->contact->id])) ?>">
	<?= Html::dropDownList('kind', $editor->contact->kind,
		['unknown' => Yii::t('sw', 'Kind'), 'person' => Yii::t('sw', 'Person'), 'organisation' => Yii::t('sw', 'Organisation')],
		['class' => 'form-select sw-kind', 'aria-label' => Yii::t('sw', 'Kind'), 'data-inline-field' => 'kind']) ?>
	<div class="sw-category-picker" data-categories="<?= Html::encode(Json::encode($categories)) ?>"
		data-selected="<?= Html::encode(Json::encode(array_map('strval', $editor->categories))) ?>">
		<div class="sw-category-input form-control d-flex flex-wrap align-items-center gap-1">
			<div data-category-pills class="d-flex flex-wrap gap-1"></div>
			<input type="text" class="sw-category-search" role="combobox" aria-label="Categories"
				aria-autocomplete="list" aria-expanded="false" aria-controls="sw-category-options"
				placeholder="Add categories…" autocomplete="off">
		</div>
		<div id="sw-category-options" class="sw-category-options list-group shadow" role="listbox" hidden></div>
	</div>
	<span class="small text-muted w-100" data-inline-status role="status" aria-live="polite"></span>
</div>
