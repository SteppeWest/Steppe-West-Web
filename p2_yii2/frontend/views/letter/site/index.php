<?php
use yii\helpers\Html;
use frontend\assets\SwLetterAsset;
use frontend\assets\SwCirclesAsset;
use frontend\services\SwPageService;
use frontend\services\SwLetterPresenter;

SwLetterAsset::register($this);
$circles = SwCirclesAsset::register($this);
$presenter = new SwLetterPresenter();
$pages = new SwPageService();
$this->title = $translation->title;
$this->params['letterTitle'] = $translation->title;
$this->params['letterSubtitle'] = $translation->subtitle;
$this->params['letterLanguage'] = $language;
$this->params['letterMenu'] = array_map(static fn($item) => [
	'label' => $item['ui_label'] ?: strtoupper($item['code']),
	'flag' => $item['flag_icon'] ? \p2m\helpers\FI::i(strtolower($item['flag_icon'])) . '&nbsp;' : '',
	'url' => $pages->path($page, $item['code']),
	'active' => $item['code'] === $language->code,
	'title' => $item['native_name'] ?: $item['name_en'],
], $languages);
$this->registerLinkTag(['rel' => 'canonical', 'href' => Yii::$app->request->hostInfo . $canonicalPath]);
foreach ($languages as $item) {
	$this->registerLinkTag(['rel' => 'alternate', 'hreflang' => $item['html_lang'] ?: $item['code'],
		'href' => Yii::$app->request->hostInfo . $pages->path($page, $item['code'])]);
}
foreach (['description' => 'meta_description', 'keywords' => 'meta_keywords'] as $name => $field) {
	if ($translation->$field) $this->registerMetaTag(['name' => $name, 'content' => $translation->$field]);
}
?>
<main id="letter-content" class="py-1">
	<?= $this->render('../layouts/languages') ?>
	<div class="container my-4">
		<?php foreach ($presenter->sections($translation->body_content ?? '') as $index => $section): ?>
			<?= $this->render('../layouts/' . ($index % 2 === 0 ? 'letter-row-left' : 'letter-row-right'), [
				'contentItem' => $section, 'image' => $presenter->image($circles, $index),
			]) ?>
		<?php endforeach ?>
		<?php if ($faqs): ?>
			<div class="row align-items-center mt-4"><div class="col-md-8 offset-md-2">
				<div class="accordion" id="letter-faq">
					<div class="accordion-item">
						<h3 class="accordion-header">
                            <button class="accordion-button collapsed fs-5 fw-bold" type="button" data-bs-toggle="collapse"
								data-bs-target="#letter-faq-content" aria-expanded="false" aria-controls="letter-faq-content">
								<?= Html::encode(Yii::t('app', 'Frequently Asked Questions')) ?>
							</button>
						</h3>
						<div id="letter-faq-content" class="accordion-collapse collapse" data-bs-parent="#letter-faq">
							<div class="accordion-body p-0">
							<div class="accordion accordion-flush" id="letter-questions">
								<?php foreach ($faqs as $index => $faq): ?>
									<div class="accordion-item">
										<h4 class="accordion-header">
											<button class="accordion-button<?= $index === 0 ? '' : ' collapsed' ?> fs-6" type="button" data-bs-toggle="collapse"
												data-bs-target="#question-<?= $index ?>" aria-expanded="<?= $index === 0 ? 'true' : 'false' ?>" aria-controls="question-<?= $index ?>">
												<i class="bi bi-play-fill" aria-hidden="true"></i>&nbsp;<?= Html::encode($faq['question']) ?>
											</button>
										</h4>
										<div id="question-<?= $index ?>" class="accordion-collapse collapse<?= $index === 0 ? ' show' : '' ?>" data-bs-parent="#letter-questions">
											<div class="accordion-body p-0"><?= $presenter->richText($faq['answer']) ?></div>
										</div>
									</div>
								<?php endforeach ?>
							</div>
							</div>
						</div>
					</div>
				</div>
			</div></div>
		<?php endif ?>
	</div>
	<?= $this->render('../layouts/letter-foot', ['translation' => $translation]) ?>
</main>
