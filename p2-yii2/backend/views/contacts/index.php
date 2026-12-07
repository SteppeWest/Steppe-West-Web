<?php
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\ArrayHelper;
use p2m\helpers\BI;
use backend\assets\SwContactsAsset;

SwContactsAsset::register($this);
$this->title = Yii::t('sw', 'Contacts');
$this->params['breadcrumbs'][] = $this->title;
$e = static fn ($v) => Html::encode((string)$v);
$options = [
	'perPage' => 25, 'perPageSelect' => [25, 50, 100],
	'columns' => [['select' => 7, 'sortable' => false, 'searchable' => false]],
	'labels' => [
		'placeholder' => Yii::t('sw', 'Search names, lead IDs, places…'),
		'perPage' => Yii::t('sw', 'per page'),
		'noRows' => Yii::t('sw', 'No contacts match these filters.'),
		'noResults' => Yii::t('sw', 'No matching contacts.'),
		'info' => Yii::t('sw', 'Showing {start} to {end} of {rows} contacts'),
	],
];
$groups = [
	'' => ['All contacts', 'total'],
	'outreach' => ['Outreach', 'outreach'],
	'staff' => ['Staff', 'staff'],
	'inactive' => ['Inactive', 'inactive'],
];
?>
<div class="sw-contacts pb-4" data-contacts-workspace
	data-directory-key="<?= $e($routes['index'] . '?' . http_build_query($directoryFilters)) ?>">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
		<div>
			<h1 class="mt-4 mb-1"><?= $e($this->title) ?></h1>
			<p class="text-muted mb-0"><?= $e(Yii::t('sw', 'Steppe West people, organisations and outreach.')) ?></p>
		</div>
		<?= Html::a(BI::i('plus-circle') . ' ' . $e(Yii::t('sw', 'New contact')),
			[$routes['create']], ['class' => 'btn btn-primary mt-sm-4']) ?>
	</div>
	<?= $this->render('/partials/breadcrumbs') ?>
	<nav class="nav nav-pills flex-wrap gap-2 mb-3" aria-label="<?= $e(Yii::t('sw', 'Contact groups')) ?>">
		<?php foreach ($groups as $key => [$label, $stat]): ?>
			<?= Html::a(
				$e(Yii::t('sw', $label)) . ' <span class="badge bg-light text-dark ms-1">' . $e($directoryStats[$stat]) . '</span>',
				[$routes['index'], 'group' => $key, 'language' => $directoryFilters['language'], 'category' => $directoryFilters['category']],
				['class' => 'nav-link' . ($directoryFilters['group'] === $key ? ' active' : ''),
					'aria-current' => $directoryFilters['group'] === $key ? 'page' : null]
			) ?>
		<?php endforeach; ?>
	</nav>
	<div class="card shadow-sm sw-directory-card">
		<div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
			<h2 class="h6 mb-0"><?= BI::i('people') ?> <?= $e(Yii::t('sw', 'Contact directory')) ?></h2>
			<span class="small text-muted"><?= $e(Yii::t('sw', '{count} contacts in this selection', ['count' => count($contacts)])) ?></span>
		</div>
		<div class="card-body">
			<?= Html::beginForm([$routes['index']], 'get', ['class' => 'row g-2 align-items-end sw-filter-bar mb-4']) ?>
				<?= Html::hiddenInput('group', $directoryFilters['group']) ?>
				<div class="col-12 col-sm-5 col-xl-4">
					<?= Html::label($e(Yii::t('sw', 'Language')), 'contacts-language', ['class' => 'form-label']) ?>
					<?= Html::dropDownList('language', $directoryFilters['language'],
						['' => Yii::t('sw', 'All languages')] + ArrayHelper::map($lookups['languages'], 'id', 'name'),
						['id' => 'contacts-language', 'class' => 'form-select']) ?>
				</div>
				<div class="col-12 col-sm-5 col-xl-4">
					<?= Html::label($e(Yii::t('sw', 'Category')), 'contacts-category', ['class' => 'form-label']) ?>
					<?= Html::dropDownList('category', $directoryFilters['category'],
						['' => Yii::t('sw', 'All categories')] + ArrayHelper::map($lookups['categories'], 'id', 'name'),
						['id' => 'contacts-category', 'class' => 'form-select']) ?>
				</div>
				<div class="col-12 col-sm-2 col-xl-4 d-flex flex-wrap gap-2">
					<?= Html::submitButton($e(Yii::t('sw', 'Apply')), ['class' => 'btn btn-primary']) ?>
					<?= Html::a($e(Yii::t('sw', 'Reset')), [$routes['index']], ['class' => 'btn btn-outline-secondary']) ?>
				</div>
			<?= Html::endForm() ?>
			<div class="table-responsive">
				<table class="table table-bordered table-hover align-middle sw-directory-table mb-0"
					data-contacts-table data-options="<?= $e(Json::encode($options)) ?>">
					<caption class="visually-hidden"><?= $e(Yii::t('sw', 'Contact directory with outreach details and editing actions.')) ?></caption>
					<thead><tr>
						<?php foreach (['Name', 'Lead ID', 'Language', 'Relevant place', 'Categories', 'Outreach status', 'Contact status', 'Actions'] as $label): ?>
							<th scope="col"><?= $e(Yii::t('sw', $label)) ?></th>
						<?php endforeach; ?>
					</tr></thead>
					<tbody>
						<?php foreach ($contacts as $item): ?>
							<?php $lead = $outreachByContact[$item->id] ?? null; ?>
							<tr>
								<td class="sw-contact-name">
									<?= Html::a($e($item->display_name), [$routes['view'], 'id' => $item->id], ['class' => 'fw-semibold']) ?>
									<?php if ($item->kind !== 'unknown'): ?>
										<div class="small text-muted"><?= $e(Yii::t('sw', $item->kind === 'person' ? 'Person' : 'Organisation')) ?></div>
									<?php endif; ?>
								</td>
								<td class="text-nowrap"><?= $e($lead->lead_id ?? '—') ?></td>
								<td><?= $e($item->primaryLanguage->name ?? '—') ?></td>
								<td><?= $e($item->place->name ?? '—') ?></td>
								<td class="sw-categories">
									<?php foreach ($item->categories as $category): ?>
										<span class="badge bg-light text-dark border mb-1"><?= $e($category->name) ?></span>
									<?php endforeach; ?>
								</td>
								<td><?= $e($lead ? $lead->displayLabel('workflow_status_code') : '—') ?></td>
								<td><span class="badge <?= $item->is_active ? 'bg-success' : 'bg-secondary' ?>">
									<?= $e(Yii::t('sw', $item->is_active ? 'Active' : 'Inactive')) ?>
								</span></td>
								<td class="text-nowrap">
									<div class="btn-group btn-group-sm" role="group" aria-label="<?= $e(Yii::t('sw', 'Contact actions')) ?>">
										<?= Html::a(BI::i('eye'), [$routes['view'], 'id' => $item->id],
											['class' => 'btn btn-secondary', 'title' => Yii::t('sw', 'View contact'), 'aria-label' => Yii::t('sw', 'View contact')]) ?>
										<?= Html::a(BI::i('pencil-square'), [$routes['edit'], 'id' => $item->id],
											['class' => 'btn btn-primary', 'title' => Yii::t('sw', 'Edit contact'), 'aria-label' => Yii::t('sw', 'Edit contact')]) ?>
									</div>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
	</div>
	<?= $this->render('_validationLists') ?>
</div>
