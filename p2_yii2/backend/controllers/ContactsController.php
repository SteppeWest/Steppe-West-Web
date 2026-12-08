<?php
/**
 * @backend/controllers/ContactsController.php
 *
 * @author Pedro Plowman
 * @copyright Copyright (c) 2026 Steppe West
 * @link https://steppewest.com/
 * @license MIT
 */

namespace backend\controllers;

use Da\User\Model\User;
use Yii;
use common\models\ContactOutreach;
use yii\helpers\Json;
use yii\web\BadRequestHttpException;
use yii\web\NotFoundHttpException;

/** Steppe West administrators share contact-management access. */
class ContactsController extends \p2m\contacts\controllers\ContactsController
{
	private const OUTREACH_FIELDS = [
		'workflow_status_code', 'scope_tier_code', 'content_fit_code',
		'english_gap_code', 'contactability_code', 'priority_code', 'also_english',
	];

	public function behaviors()
	{
		$behaviors = parent::behaviors();
		$behaviors['verbs']['actions']['outreach-save'] = ['POST'];
		$behaviors['verbs']['actions']['inline-save'] = ['POST'];
		return $behaviors;
	}

	public function render($view, $params = [])
	{
		if ($view === 'index') {
			$params = self::directoryData($params);
		} elseif ($view === 'view') {
			$contact = $params['editor']->contact;
			$params['outreach'] = $contact->isNewRecord ? null : ContactOutreach::findOne($contact->id);
		}
		return parent::render($view, $params);
	}

	/** Shared directory data for the Contacts page and Dashboard. */
	public static function directoryData(array $params = []): array
	{
		$params['contacts'] ??= \p2m\contacts\models\ContactsContact::find()
			->with(['primaryLanguage', 'place', 'categories'])
			->orderBy(['display_name' => SORT_ASC, 'id' => SORT_ASC])->all();
		$params['lookups'] ??= [
			'languages' => \p2m\contacts\models\ContactsLanguage::find()->orderBy(['name' => SORT_ASC])->all(),
			'categories' => \p2m\contacts\models\ContactsCategory::find()->orderBy(['name' => SORT_ASC])->all(),
		];
		$params['routes'] ??= array_combine(
			['index', 'view', 'edit', 'create', 'save'],
			['/contacts/index', '/contacts/view', '/contacts/edit', '/contacts/create', '/contacts/save']
		);
		$all = $params['contacts'];
		$outreach = ContactOutreach::find()->indexBy('contact_id')->all();
		$filters = [];
		foreach (['group', 'language', 'category'] as $key) {
			$value = Yii::$app->request->get($key, '');
			if (!is_string($value)) throw new BadRequestHttpException();
			$filters[$key] = $value;
		}
		if (!in_array($filters['group'], ['', 'outreach', 'staff', 'inactive'], true)) {
			throw new BadRequestHttpException();
		}
		foreach (['language', 'category'] as $key) {
			if ($filters[$key] !== '' && !ctype_digit($filters[$key])) throw new BadRequestHttpException();
		}
		$isStaff = static function ($contact): bool {
			foreach ($contact->categories as $category) if ($category->code === 'staff') return true;
			return false;
		};
		$params['directoryStats'] = [
			'total' => count($all),
			'outreach' => count(array_filter($all, fn ($c) => isset($outreach[$c->id]))),
			'staff' => count(array_filter($all, $isStaff)),
			'inactive' => count(array_filter($all, fn ($c) => !$c->is_active)),
		];
		$params['contacts'] = array_values(array_filter($all, static function ($contact) use ($filters, $outreach, $isStaff) {
			if ($filters['group'] === 'outreach' && !isset($outreach[$contact->id])) return false;
			if ($filters['group'] === 'staff' && !$isStaff($contact)) return false;
			if ($filters['group'] === 'inactive' && $contact->is_active) return false;
			if ($filters['language'] !== '' && $contact->primary_language_id != $filters['language']) return false;
			if ($filters['category'] !== '' && !array_filter($contact->categories, fn ($c) => $c->id == $filters['category'])) return false;
			return true;
		}));
		$params['outreachByContact'] = $outreach;
		$params['directoryFilters'] = $filters;
		return $params;
	}

	public static function outreachRevision(ContactOutreach $model): string
	{
		$values = array_intersect_key($model->attributes, array_flip(array_merge(
			self::OUTREACH_FIELDS, ['contact_id', 'updated_at']
		)));
		return hash('sha256', Json::encode($values));
	}

	/** Small, explicitly whitelisted patches; source/import fields are never accepted. */
	public function actionInlineSave($id)
	{
		if (!is_scalar($id) || !ctype_digit((string)$id)) throw new NotFoundHttpException();
		$input = $this->request->post();
		foreach (['field', 'value', 'revision'] as $key) {
			if (!isset($input[$key]) || !is_string($input[$key])) throw new BadRequestHttpException();
		}
		$field = $input['field'];
		$fail = function (int $status, string $message) {
			Yii::$app->response->statusCode = $status;
			return $this->asJson(['error' => Yii::t('sw', $message)]);
		};
		if (in_array($field, self::OUTREACH_FIELDS, true)) {
			$model = ContactOutreach::findOne($id);
			if (!$model) throw new NotFoundHttpException();
			if (!hash_equals(self::outreachRevision($model), $input['revision'])) {
				return $fail(409, 'Details changed in another session. Reload before saving.');
			}
			$old = $model->attributes;
			$model->$field = $input['value'] === '' ? null : $input['value'];
			if (!$model->validate([$field])) return $fail(422, implode(' ', $model->getFirstErrors()));
			$values = [$field => $model->$field, 'updated_at' => max(time(), (int)$model->updated_at + 1),
				'updated_by' => (string)Yii::$app->user->id];
			// Compare every editable field, not only the timestamp (which can share a second).
			$condition = array_intersect_key($old, array_flip(array_merge(self::OUTREACH_FIELDS, ['contact_id', 'updated_at'])));
			if (ContactOutreach::updateAll($values, $condition) !== 1) {
				return $fail(409, 'Details changed in another session. Reload before saving.');
			}
			$model->setAttributes($values, false);
			return $this->asJson(['revision' => self::outreachRevision($model), 'value' => $model->$field]);
		}
		if (!in_array($field, ['kind', 'primary_language_id', 'place_id', 'category_add', 'category_remove'], true)) throw new BadRequestHttpException();
		$db = \p2m\contacts\models\ContactsContact::getDb();
		return $db->transaction(function () use ($db, $id, $input, $field, $fail) {
			if ($db->driverName === 'mysql') {
				$db->createCommand('SELECT [[id]] FROM {{%cts_contact}} WHERE [[id]]=:id FOR UPDATE', [':id' => $id])->queryScalar();
			}
			$contact = \p2m\contacts\models\ContactsContact::findOne($id);
			if (!$contact) throw new NotFoundHttpException();
			$editor = new \p2m\contacts\components\ContactEditor($contact);
			if (!hash_equals($editor->revision, $input['revision'])) {
				return $fail(409, 'Details changed in another session. Reload before saving.');
			}
			if ($field === 'kind') {
				if (!in_array($input['value'], ['unknown', 'person', 'organisation'], true)) return $fail(422, 'Invalid kind.');
				$contact->kind = $input['value'];
			} elseif (in_array($field, ['primary_language_id', 'place_id'], true)) {
				$value = $input['value'];
				if ($value !== '' && !ctype_digit($value)) return $fail(422, 'Invalid selection.');
				$class = $field === 'primary_language_id'
					? \p2m\contacts\models\ContactsLanguage::class
					: \p2m\contacts\models\ContactsPlace::class;
				if ($value !== '' && !$class::find()->where(['id' => $value])->exists()) {
					return $fail(422, 'The selected value no longer exists.');
				}
				$contact->$field = $value === '' ? null : (int)$value;
			} else {
				if (!ctype_digit($input['value'])) return $fail(422, 'Invalid category.');
				$category = \p2m\contacts\models\ContactsCategory::findOne($input['value']);
				if (!$category || ($field === 'category_add' && !$category->is_active)) return $fail(422, 'Category is not available.');
				$condition = ['contact_id' => $id, 'category_id' => $category->id];
				if ($field === 'category_remove') {
					\p2m\contacts\models\ContactsContactCategory::deleteAll($condition);
				} elseif (!\p2m\contacts\models\ContactsContactCategory::find()->where($condition)->exists()) {
					$db->createCommand()->insert('{{%cts_contact_category}}', $condition)->execute();
				}
			}
			$contact->updated_at = max(time(), (int)$contact->updated_at + 1);
			$contact->updated_by = (string)Yii::$app->user->id;
			$contact->save(false);
			$editor = new \p2m\contacts\components\ContactEditor($contact);
			return $this->asJson(['revision' => $editor->revision, 'value' => $input['value']]);
		});
	}

	public function actionOutreachSave($id)
	{
		if (!is_scalar($id) || !ctype_digit((string)$id)) throw new NotFoundHttpException();
		$model = ContactOutreach::findOne($id);
		if (!$model) throw new NotFoundHttpException();
		$input = $this->request->post('Outreach');
		if (!is_array($input) || !is_string($input['revision'] ?? null)) throw new BadRequestHttpException();
		$revision = $input['revision'];
		$old = array_intersect_key($model->attributes, array_flip(array_merge(
			self::OUTREACH_FIELDS, ['updated_at', 'contact_id']
		)));
		foreach (self::OUTREACH_FIELDS as $field) {
			if (!array_key_exists($field, $input) || !is_scalar($input[$field])) throw new BadRequestHttpException();
			$value = trim((string)$input[$field]);
			$model->$field = $value === '' ? null : $value;
		}
		$model->validate(self::OUTREACH_FIELDS);
		$current = ContactOutreach::findOne($id);
		if (!$current || !hash_equals(self::outreachRevision($current), $revision)) {
			$model->addError('contact_id', Yii::t('sw', 'Outreach details changed in another session. Reload before saving.'));
		}
		if (!$model->hasErrors()) {
			$values = array_intersect_key($model->attributes, array_flip(self::OUTREACH_FIELDS));
			$values['updated_at'] = max(time(), (int)$model->getOldAttribute('updated_at') + 1);
			$values['updated_by'] = (string)Yii::$app->user->id;
			// Compare-and-swap prevents an intervening edit being silently overwritten.
			if (ContactOutreach::updateAll($values, $old) === 1) {
				Yii::$app->session->setFlash('success', Yii::t('sw', 'Outreach details saved.'));
				return $this->redirect(['view', 'id' => $id, '#' => 'outreach']);
			}
			$model->addError('contact_id', Yii::t('sw', 'Outreach details changed in another session. Reload before saving.'));
		}
		Yii::$app->response->statusCode = 422;
		$this->view->title = Yii::t('sw', 'Edit outreach');
		return $this->render('outreach', ['outreach' => $model, 'revision' => $revision]);
	}

	public static function canAccessDirectory(): bool
	{
		$user = Yii::$app->user;
		return !$user->isGuest && (
			($user->identity instanceof User && $user->identity->isAdmin)
			|| $user->can('manageContacts')
		);
	}

	protected function canManageContacts(): bool
	{
		return self::canAccessDirectory();
	}
}
