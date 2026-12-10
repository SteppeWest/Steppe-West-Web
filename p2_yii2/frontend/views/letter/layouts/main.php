<?php
use yii\helpers\Html;
$meta = \common\assets\SwMetaAsset::register($this);
foreach ($meta->browserLinks() as $link) $this->registerLinkTag($link);
foreach ($meta->browserMeta() as $item) $this->registerMetaTag($item);
$this->registerMetaTag(['property' => 'og:title', 'content' => $this->title]);
$this->registerMetaTag(['property' => 'og:image', 'content' => Yii::$app->request->hostInfo . $meta->browserImages()[0]]);
$this->beginPage();
?>
<!DOCTYPE html>
<html lang="<?= Html::encode(Yii::$app->language) ?>">
<head>
	<meta charset="<?= Yii::$app->charset ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?= Html::csrfMetaTags() ?>
	<title><?= Html::encode($this->title) ?></title>
	<?php $this->head() ?>
</head>
<body>
<?php $this->beginBody() ?>
<?= $this->render('header') ?>
<?= $content ?>
<?= $this->render('footer') ?>
<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
