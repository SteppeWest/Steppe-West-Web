<?php

namespace common\models;

use p2m\contacts\models\ContactsContact;
use Yii;
use yii\db\ActiveRecord;

/** Steppe West outreach fields; package contact identity remains reusable. */
class ContactOutreach extends ActiveRecord
{
	public const SCOPE_TIERS = [
		0 => 'central_asia', 1 => 'wider_turkic_mongol', 2 => 'diaspora_home_language',
		3 => 'diaspora_english', 4 => 'peripheral', 5 => 'uncategorised',
	];

	public static function tableName()
	{
		return '{{%contact_outreach}}';
	}

	public function rules()
	{
		return [
			[['contact_id'], 'required'],
			[['contact_id', 'source_index', 'source_row_number', 'created_at', 'updated_at'], 'integer'],
			[['source_index'], 'integer', 'min' => 1],
			[['source_row_number'], 'integer', 'min' => 2],
			[['legacy_check'], 'integer', 'min' => 0, 'max' => 10],
			[['also_english'], 'boolean'],
			[['lead_id'], 'match', 'pattern' => '/^SW[0-9]{5,}$/D'],
			[['lead_id'], 'string', 'max' => 16],
			[['source_date'], 'date', 'format' => 'php:Y-m-d'],
			[['source_platform', 'workflow_status_code', 'scope_tier_code', 'content_fit_code',
				'english_gap_code', 'contactability_code', 'priority_code', 'created_by', 'updated_by'], 'string', 'max' => 64],
			[['source_file_sha256'], 'match', 'pattern' => '/^[a-f0-9]{64}$/D'],
			[['scope_tier_code'], 'in', 'range' => array_values(self::SCOPE_TIERS)],
			[['source_data', 'review_flags'], 'safe'],
			[['lead_id'], 'unique'],
			[['contact_id'], 'unique'],
			[['contact_id'], 'exist', 'targetClass' => ContactsContact::class, 'targetAttribute' => 'id'],
		];
	}

	public function getContact()
	{
		return $this->hasOne(ContactsContact::class, ['id' => 'contact_id']);
	}

	public function attributeLabels()
	{
		return [
			'lead_id' => Yii::t('sw', 'Lead ID'),
			'source_date' => Yii::t('sw', 'Source date'),
			'scope_tier_code' => Yii::t('sw', 'Scope tier'),
			'also_english' => Yii::t('sw', 'Also English'),
		];
	}
}
