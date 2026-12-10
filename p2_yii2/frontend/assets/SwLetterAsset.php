<?php
namespace frontend\assets;

class SwLetterAsset extends \yii\web\AssetBundle
{
    public $sourcePath = '@frontend/assets/lib/sw-letter';
    public $css = ['css/sw-letter.min.css'];
    public $publishOptions = ['forceCopy' => YII_ENV_DEV];
    // Match the module asset: do not load the experimental SwFrontendAsset theme.
    public $depends = [\p2m\assets\P2CoreAsset::class, \yii\bootstrap5\BootstrapPluginAsset::class];
}
