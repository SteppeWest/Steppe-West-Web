<?php
/**
 * @backend/views/site/index.php
 *
 * @author Pedro Plowman
 * @copyright Copyright (c) 2025 Steppe West
 * @link https://steppewest.com/
 * @license MIT
 */

/** @var yii\web\View $this */

use common\widgets\Alert;
use p2m\assets\P2ChartJsAsset;
use p2m\helpers\BI;

// demos
use p2m\admin\sbadmin\demo\ChartAreaDemoAsset;
use p2m\admin\sbadmin\demo\ChartBarDemoAsset;

$showAdmin = \backend\components\BackendAccess::canAdminister();
if ($showAdmin) {
	P2ChartJsAsset::register($this);
	ChartAreaDemoAsset::register($this);
	ChartBarDemoAsset::register($this);
}

$this->title = Yii::t('sw', 'Dashboard');
?>
<div class="d-flex align-items-center justify-content-between mb-4">
	<h1 class="mt-4"><?= $this->title ?></h1>
</div>
<?= Alert::widget() ?>
<div id="page-content">
	<?php if ($directory !== null): ?>
		<?= $this->render('/contacts/_directory', $directory) ?>
	<?php endif; ?>
	<?php if ($showAdmin): ?>
	<div class="row">
		<div class="col-xl-3 col-md-6">
			<div class="card bg-primary text-white mb-4">
				<div class="card-body"><?= Yii::t('sw.demo', 'Primary Card') ?></div>
				<div class="card-footer d-flex align-items-center justify-content-between">
					<a class="small text-white stretched-link"
					   href="#"
					   aria-label="<?= Yii::t('sw.demo', 'View Details') ?>">
						<?= Yii::t('sw.demo', 'View Details') ?>
					</a>
					<div class="small text-white">
						<?= BI::i('chevron-right') ?>
					</div>
				</div>
			</div>
		</div>

		<div class="col-xl-3 col-md-6">
			<div class="card bg-warning text-white mb-4">
				<div class="card-body"><?= Yii::t('sw.demo', 'Warning Card') ?></div>
				<div class="card-footer d-flex align-items-center justify-content-between">
					<a class="small text-white stretched-link"
					   href="#"
					   aria-label="<?= Yii::t('sw.demo', 'View Details') ?>">
						<?= Yii::t('sw.demo', 'View Details') ?>
					</a>
					<div class="small text-white">
						<?= BI::i('chevron-right') ?>
					</div>
				</div>
			</div>
		</div>

		<div class="col-xl-3 col-md-6">
			<div class="card bg-success text-white mb-4">
				<div class="card-body"><?= Yii::t('sw.demo', 'Success Card') ?></div>
				<div class="card-footer d-flex align-items-center justify-content-between">
					<a class="small text-white stretched-link"
					   href="#"
					   aria-label="<?= Yii::t('sw.demo', 'View Details') ?>">
						<?= Yii::t('sw.demo', 'View Details') ?>
					</a>
					<div class="small text-white">
						<?= BI::i('chevron-right') ?>
					</div>
				</div>
			</div>
		</div>

		<div class="col-xl-3 col-md-6">
			<div class="card bg-danger text-white mb-4">
				<div class="card-body"><?= Yii::t('sw.demo', 'Danger Card') ?></div>
				<div class="card-footer d-flex align-items-center justify-content-between">
					<a class="small text-white stretched-link"
					   href="#"
					   aria-label="<?= Yii::t('sw.demo', 'View Details') ?>">
						<?= Yii::t('sw.demo', 'View Details') ?>
					</a>
					<div class="small text-white">
						<?= BI::i('chevron-right') ?>
					</div>
				</div>
			</div>
		</div>
	</div>

	<div class="row">
		<div class="col-xl-6">
			<div class="card mb-4">
				<div class="card-header">
					<?= BI::i('graph-up') ?>
					<span class="ms-1"><?= Yii::t('sw.demo', 'Area Chart Example') ?></span>
				</div>
				<div class="card-body">
					<canvas id="myAreaChart"
					        width="100%"
					        height="40"
					        aria-label="<?= Yii::t('sw.demo', 'Area Chart') ?>"
					        role="img"></canvas>
				</div>
			</div>
		</div>

		<div class="col-xl-6">
			<div class="card mb-4">
				<div class="card-header">
					<?= BI::i('bar-chart') ?>
					<span class="ms-1"><?= Yii::t('sw.demo', 'Bar Chart Example') ?></span>
				</div>
				<div class="card-body">
					<canvas id="myBarChart"
					        width="100%"
					        height="40"
					        aria-label="<?= Yii::t('sw.demo', 'Bar Chart') ?>"
					        role="img"></canvas>
				</div>
			</div>
		</div>
	</div>

	<?php endif; ?>
</div>
