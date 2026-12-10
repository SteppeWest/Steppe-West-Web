<?php
use yii\helpers\Html;
?>
<header class="sw-letter-header">
	<nav class="navbar navbar-dark bg-dark navbar-expand-lg">
		<div class="container">
			<?= Html::a(Html::encode(Yii::$app->name), '/', ['class' => 'navbar-brand']) ?>
			<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#letter-navigation"
				aria-controls="letter-navigation" aria-expanded="false" aria-label="Toggle navigation">
				<span class="navbar-toggler-icon"></span>
			</button>
			<div class="collapse navbar-collapse" id="letter-navigation">
				<ul class="navbar-nav ms-auto mb-2 mb-lg-0">
					<?php foreach ($this->params['letterMenu'] as $item): ?>
						<li class="nav-item"><?= Html::a($item['flag'] . Html::encode($item['label']), $item['url'], [
							'class' => 'nav-link' . ($item['active'] ? ' active' : ''),
							'aria-current' => $item['active'] ? 'page' : null, 'title' => $item['title'],
						]) ?></li>
					<?php endforeach ?>
				</ul>
			</div>
		</div>
	</nav>
	<div id="title" class="text-center px-3">
		<h1 class="fw-bolder mb-0 text-white fs-2"><?= Html::encode($this->params['letterTitle']) ?></h1>
	</div>
</header>
