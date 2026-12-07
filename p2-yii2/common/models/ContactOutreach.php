<?php

namespace common\models;

use p2m\contacts\models\ContactsContact;
use Yii;
use yii\db\ActiveRecord;

/** Steppe West outreach fields; package contact identity remains reusable. */
class ContactOutreach extends ActiveRecord
{
	public const OPTIONS = [
		'workflow_status_code' => ['review' => 'To review', 'approved' => 'Ready for outreach',
			'contacted' => 'Contacted', 'responded' => 'Responded', 'engaged' => 'Engaged',
			'on_hold' => 'On hold', 'closed' => 'Closed', 'do_not_contact' => 'Do not contact', 'declined' => 'Declined'],
		'scope_tier_code' => ['central_asia' => 'Central Asia', 'wider_turkic_mongol' => 'Wider Turkic and Mongol world',
			'diaspora_home_language' => 'Diaspora — home language', 'diaspora_english' => 'Diaspora — English',
			'peripheral' => 'Peripheral relevance', 'uncategorised' => 'Relevant — uncategorised'],
		'content_fit_code' => ['high' => 'High', 'medium' => 'Medium', 'low' => 'Low', 'none' => 'No fit'],
		'english_gap_code' => ['high' => 'High gap', 'medium' => 'Medium gap', 'low' => 'Low gap', 'none' => 'No gap'],
		'contactability_code' => ['direct' => 'Direct', 'indirect' => 'Indirect', 'unavailable' => 'No route known'],
		'priority_code' => ['a' => 'High priority', 'b' => 'Normal priority', 'c' => 'Low priority'],
		'also_english' => [1 => 'Yes', 0 => 'No'],
	];

	public static function options(string $field): array
	{
		$empty = match ($field) {
			'workflow_status_code', 'priority_code' => 'Not set',
			'also_english' => 'Not established',
			default => 'Not assessed',
		};
		return array_map(fn ($label) => Yii::t('sw', $label), ['' => $empty] + self::OPTIONS[$field]);
	}

	/** Presentation only: Bootstrap colour families, never database values. */
	public const COLOUR_TONES = [
		'workflow_status_code' => ['review' => 'warning', 'approved' => 'success',
			'contacted' => 'info', 'responded' => 'primary', 'engaged' => 'success-strong',
			'on_hold' => 'warning', 'closed' => 'secondary', 'do_not_contact' => 'danger-strong', 'declined' => 'danger'],
		'scope_tier_code' => ['central_asia' => 'success', 'wider_turkic_mongol' => 'warning',
			'diaspora_home_language' => 'info', 'diaspora_english' => 'info-strong',
			'peripheral' => 'light', 'uncategorised' => 'secondary'],
		'content_fit_code' => ['high' => 'success', 'medium' => 'warning', 'low' => 'info', 'none' => 'danger-strong'],
		'english_gap_code' => ['high' => 'success', 'medium' => 'warning', 'low' => 'info', 'none' => 'secondary'],
		'contactability_code' => ['direct' => 'success', 'indirect' => 'warning', 'unavailable' => 'danger-strong'],
		'priority_code' => ['a' => 'success', 'b' => 'warning', 'c' => 'secondary'],
		'also_english' => [1 => 'success', 0 => 'warning'],
	];

	public static function colourTone(string $field, $value): string
	{
		return self::COLOUR_TONES[$field][self::canonical($value) ?? ''] ?? 'unset';
	}

	/** Display known imported capitalised codes without rewriting stored evidence. */
	public static function canonical($value)
	{
		return is_string($value) ? strtolower($value) : $value;
	}

	public function displayLabel(string $field): string
	{
		return self::options($field)[self::canonical($this->$field) ?? ''] ?? (string)$this->$field;
	}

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
		$rules = [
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
		foreach (self::OPTIONS as $field => $options) {
			$rules[] = [[$field], 'in', 'range' => array_keys($options)];
		}
		return $rules;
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
