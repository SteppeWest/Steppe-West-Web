<?php
/**
 * SwContactsAsset.php
 *
 * @author Pedro Plowman
 * @copyright Copyright (c) 2025 Steppe West
 * @link https://steppewest.com/
 * @license MIT
 */

namespace backend\assets;

use yii\web\AssetBundle;

/**
 * Steppe West presentation;
 * shared package assets continue to own editor behaviour.
 */
class SwContactsAsset extends AssetBundle
{
	public $sourcePath = '@backend/assets/lib/contacts';
	public $css = [
		'css/contacts.min.css'
	];
	public $js = [
		'js/contacts.min.js'
	];
	public $depends = [
		\p2m\contacts\assets\ContactsAsset::class
	];

	public function init()
	{
		parent::init();
		if (defined('YII_ENV_DEV') && YII_ENV_DEV) {
			$this->publishOptions['forceCopy'] = true;
		}
	}
}
