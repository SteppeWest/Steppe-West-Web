<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "{{%language}}".
 *
 * @property int $id
 * @property string $iso639_3
 * @property string $code
 * @property string|null $legacy_code
 * @property int|null $menu_position
 * @property int $is_active
 * @property string $name_en
 * @property string $native_name
 * @property string|null $flag_icon
 * @property string $ui_label
 * @property string $locale
 * @property string $html_lang
 * @property int|null $created_at
 * @property int|null $updated_at
 *
 * @property ContactTranslation[] $contactTranslations
 * @property Contact[] $contacts
 * @property FaqItem[] $faqItems
 * @property FaqTranslation[] $faqTranslations
 * @property PageTranslation[] $pageTranslations
 * @property Page[] $pages
 */
class Language extends \common\models\generated\Language
{
	/** Keep application labels outside generated code so Gii cannot overwrite them. */
	public function attributeLabels()
	{
		return [
			'id' => Yii::t('sw', 'ID'),
			'iso639_3' => Yii::t('sw', 'ISO 639-3'),
			'code' => Yii::t('sw', 'Code'),
			'legacy_code' => Yii::t('sw', 'Legacy code'),
			'menu_position' => Yii::t('sw', 'Menu position'),
			'is_active' => Yii::t('sw', 'Active'),
			'name_en' => Yii::t('sw', 'English name'),
			'native_name' => Yii::t('sw', 'Native name'),
			'flag_icon' => Yii::t('sw', 'Flag icon'),
			'ui_label' => Yii::t('sw', 'UI label'),
			'locale' => Yii::t('sw', 'Locale'),
			'html_lang' => Yii::t('sw', 'HTML language'),
			'created_at' => Yii::t('sw', 'Created at'),
			'updated_at' => Yii::t('sw', 'Updated at'),
		];
	}

	public function getIsDefault(): bool
	{
		return $this->code === 'en';
	}

	public function getDisplayLabel(): string
	{
		return $this->ui_label ?: strtoupper($this->code);
	}
}
