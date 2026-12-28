<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\LdapWriteSupport\Tests\Unit\Settings;

use OCA\LdapWriteSupport\Service\Configuration;
use OCA\LdapWriteSupport\Settings\Admin;
use OCP\AppFramework\Services\IInitialState;
use OCP\IL10N;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class AdminTest extends TestCase {
	private Admin $settings;

	protected function setUp(): void {
		parent::setUp();
		/** @var IL10N&MockObject $l10n */
		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnArgument(0);
		$this->settings = new Admin(
			$this->createMock(IInitialState::class),
			$this->createMock(Configuration::class),
			$l10n,
		);
	}

	public function testHasDistinctName(): void {
		$this->assertSame('Writing', $this->settings->getName());
	}

	public function testAuthorizedAppConfigMatchesDisplayedSettings(): void {
		$allowed = $this->settings->getAuthorizedAppConfig();
		$this->assertSame([
			'template.user',
			'template.group',
			'template.group.automatic',
			'createRequireActorFromLdap',
			'createPreventFallback',
			'hasAvatarPermission',
			'hasPasswordPermission',
			'useUnicodePassword',
		], $allowed['ldap_write_support']);
		$this->assertSame(['newUser.requireEmail', 'newUser.generateUserID'], $allowed['core']);
	}
}
