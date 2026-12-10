<?php
/** Module language selector, using the normalized page's published language menu. */
use yii\helpers\Html;
?>
<nav class="container my-1" aria-label="Letter language">
	<div class="justify-content-center row">
		<div class="col-lg-8 fw-bolder text-center">
			<div class="btn-group">
				<?php foreach ($this->params['letterMenu'] as $item): ?>
					<?= Html::a($item['flag'] . Html::encode($item['label']), $item['url'], [
						'class' => 'btn btn-sm btn-secondary' . ($item['active'] ? ' active' : ''),
						'role' => 'button', 'aria-current' => $item['active'] ? 'page' : null,
						'title' => $item['title'],
					]) ?>
				<?php endforeach ?>
			</div>
		</div>
	</div>
</nav>
