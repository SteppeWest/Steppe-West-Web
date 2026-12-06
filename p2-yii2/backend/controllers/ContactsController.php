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

/** Steppe West administrators share contact-management access. */
class ContactsController extends \p2m\contacts\controllers\ContactsController
{
	protected function canManageContacts(): bool
	{
		$user = Yii::$app->user;
		return !$user->isGuest && (
			($user->identity instanceof User && $user->identity->isAdmin)
			|| $user->can('manageContacts')
		);
	}
}
