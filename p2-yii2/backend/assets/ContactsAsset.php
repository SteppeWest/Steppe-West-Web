<?php
namespace backend\assets;

/** Steppe West presentation; shared package assets continue to own editor behaviour. */
class ContactsAsset extends \yii\web\AssetBundle
{
	public $sourcePath = '@backend/assets/contacts';
	public $css = ['contacts.css'];
	public $js = ['contacts.js'];
	public $depends = [\p2m\contacts\assets\ContactsAsset::class];

	public function init()
	{
		parent::init();
		if (defined('YII_ENV_DEV') && YII_ENV_DEV) {
			$this->publishOptions['forceCopy'] = true;
		}
	}
}
