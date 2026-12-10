<?php
/** Module footer layout, retaining the current banner/social components without eval-based scripts. */
use yii\helpers\Html;
use frontend\helpers\SwSocials;
use common\helpers\SwBanner;
?>
<div class="container my-4">
	<div class="justify-content-center row">
		<div class="col-lg-8"><?= SwBanner::b() ?></div>
	</div>
	<div class="justify-content-center row mt-3">
		<div class="col-lg-8">
			<p id="contact-details">
				<?= Html::encode(Yii::t('app', 'Email:')) ?> <a href="mailto:pedro@steppewest.com">pedro@steppewest.com</a><br>
				WhatsApp, Telegram, Viber, Signal: <a class="text-nowrap" href="tel:+61400473376">+61 400 473 376</a>
			</p>
		</div>
	</div>
	<div class="justify-content-center row mb-3">
		<div class="col-lg-8">
			<?= SwSocials::b()->buttons() ?>
		</div>
	</div>
	<?php if ($translation->origin_url && preg_match('~^https?://~i', $translation->origin_url)): ?>
		<div class="justify-content-center row">
			<div class="col-lg-8 text-center">
				<?= Html::a(Html::encode(
					Yii::$app->params['swSubstitutions'][$translation->origin_label]['title']
					?? ($translation->origin_label ?: $translation->origin_url)),
					$translation->origin_url, ['rel' => 'noopener noreferrer']) ?>
			</div>
		</div>
	<?php endif ?>
</div>
