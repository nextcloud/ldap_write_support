<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\LdapWriteSupport\Controller;

use OCA\LdapWriteSupport\AppInfo\Application;
use OCA\LdapWriteSupport\Settings\Admin;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\AuthorizedAdminSetting;
use OCP\AppFramework\Http\Attribute\PasswordConfirmationRequired;
use OCP\AppFramework\Http\Attribute\Route;
use OCP\AppFramework\Http\DataResponse;
use OCP\IAppConfig;
use OCP\IRequest;

class SettingsController extends Controller {
	public function __construct(
		IRequest $request,
		private readonly IAppConfig $config,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	#[Route(type: Route::TYPE_FRONTPAGE, verb: 'DELETE', url: '/settings/user-template')]
	#[AuthorizedAdminSetting(settings: Admin::class)]
	#[PasswordConfirmationRequired]
	public function resetUserTemplate(): DataResponse {
		$this->config->deleteKey(Application::APP_ID, 'template.user');
		return new DataResponse();
	}
}
