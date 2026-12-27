<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\LdapWriteSupport\Tests\Unit\Controller;

use OCA\LdapWriteSupport\Controller\SettingsController;
use OCA\LdapWriteSupport\Settings\Admin;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AuthorizedAdminSetting;
use OCP\AppFramework\Http\Attribute\PasswordConfirmationRequired;
use OCP\AppFramework\Http\Attribute\Route;
use OCP\IAppConfig;
use OCP\IRequest;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class SettingsControllerTest extends TestCase {
	private IAppConfig&MockObject $config;
	private SettingsController $controller;

	protected function setUp(): void {
		parent::setUp();
		$this->config = $this->createMock(IAppConfig::class);
		$this->controller = new SettingsController($this->createMock(IRequest::class), $this->config);
	}

	public function testResetUserTemplateDeletesOnlyTemplateKey(): void {
		$this->config->expects($this->once())
			->method('deleteKey')
			->with('ldap_write_support', 'template.user');

		$this->assertSame(Http::STATUS_OK, $this->controller->resetUserTemplate()->getStatus());
	}

	public function testResetUserTemplateRoute(): void {
		$attributes = $this->method()->getAttributes(Route::class);
		$this->assertCount(1, $attributes);
		$this->assertSame([
			'type' => Route::TYPE_FRONTPAGE,
			'verb' => 'DELETE',
			'url' => '/settings/user-template',
		], $attributes[0]->getArguments());
	}

	public function testResetUserTemplateRequiresDelegatedSetting(): void {
		$attributes = $this->method()->getAttributes(AuthorizedAdminSetting::class);
		$this->assertCount(1, $attributes);
		$this->assertSame(Admin::class, $attributes[0]->newInstance()->getSettings());
	}

	public function testResetUserTemplateRequiresPasswordConfirmation(): void {
		$this->assertCount(1, $this->method()->getAttributes(PasswordConfirmationRequired::class));
	}

	private function method(): \ReflectionMethod {
		return new \ReflectionMethod(SettingsController::class, 'resetUserTemplate');
	}
}
