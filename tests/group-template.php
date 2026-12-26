<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCP {
	interface IConfig {
		public function getAppKeys($appName);
		public function getAppValue($appName, $key, $default = '');
	}
	interface IGroupManager {
	}
	interface IUserSession {
	}
}

namespace OCP\LDAP {
	interface ILDAPProvider {
	}
}

namespace OCA\User_LDAP {
	interface ILDAPGroupPlugin {
	}
}

namespace Psr\Log {
	interface LoggerInterface {
		public function notice(string $message, array $context = []): void;
		public function warning(string $message, array $context = []): void;
	}
}

namespace OCA\LdapWriteSupport\AppInfo {
	class Application {
		public const APP_ID = 'ldap_write_support';
	}
}

namespace OCA\LdapWriteSupport {
	class LDAPConnect {
		public function __construct(
			public string $attribute,
		) {
		}
		public function groupsEnabled(): bool {
			return false;
		}
		public function getGroupMemberAssocAttribute(): string {
			return strtolower($this->attribute);
		}
	}
}

namespace {
	require_once __DIR__ . '/../lib/Service/Configuration.php';
	require_once __DIR__ . '/../lib/LDAPGroupManager.php';

	$config = new class implements \OCP\IConfig {
		public array $values = [];
		public function getAppKeys($appName) {
			return array_keys($this->values);
		}
		public function getAppValue($appName, $key, $default = '') {
			return $this->values[$key] ?? $default;
		}
	};
	$logger = new class implements \Psr\Log\LoggerInterface {
		public array $warnings = [];
		public array $notices = [];
		public function notice(string $message, array $context = []): void {
			$this->notices[] = $context;
		}
		public function warning(string $message, array $context = []): void {
			$this->warnings[] = $context;
		}
	};
	$ldap = new \OCA\LdapWriteSupport\LDAPConnect('member');
	$configuration = new \OCA\LdapWriteSupport\Service\Configuration($config);
	$manager = new \OCA\LdapWriteSupport\LDAPGroupManager(
		$configuration,
		new class implements \OCP\IGroupManager {},
		$ldap,
		$logger,
		new class implements \OCP\LDAP\ILDAPProvider {},
		new class implements \OCP\IUserSession {},
	);
	$check = static function (bool $condition, string $message): void {
		if (!$condition) {
			throw new \RuntimeException($message);
		}
	};
	foreach ([
		'Member' => ['groupOfNames', 'member'],
		'uniqueMember' => ['groupOfNames', 'uniquemember'],
		'memberUid' => ['posixGroup', null],
		'gidNumber' => ['posixGroup', null],
		'customMember' => ['groupOfNames', 'custommember'],
	] as $attribute => [$class, $memberKey]) {
		$ldap->attribute = $attribute;
		[$dn, $entry] = $manager->buildNewEntry('test', 'ou=groups,dc=example');
		$check($dn === 'cn=test,ou=groups,dc=example', "$attribute: DN");
		$check($entry['objectClass'] === $class && $entry['cn'] === 'test', "$attribute: class and cn");
		$check($memberKey === null ? count($entry) === 2 : ($entry[$memberKey] ?? null) === '', "$attribute: membership");
	}
	$check(count($logger->notices) === 1 && $logger->notices[0]['attribute'] === 'custommember', 'Unknown attribute notice');

	$check($configuration->isGroupTemplateAutomatic(), 'Missing custom template selects automatic mode');
	$config->values['template.group'] = "dn: cn={GID},{BASE}\nobjectClass: groupOfMembers\ncn: {GID}";
	$check($configuration->isGroupTemplateAutomatic(), 'Saved template does not change the default mode');
	$ldap->attribute = 'member';
	[, $automaticEntry] = $manager->buildNewEntry('custom', 'dc=example');
	$check($automaticEntry['objectClass'] === 'groupOfNames', 'Default mode ignores a saved template');
	$config->values['template.group.automatic'] = '1';
	[, $automaticEntry] = $manager->buildNewEntry('custom', 'dc=example');
	$check($automaticEntry['objectClass'] === 'groupOfNames', 'Automatic mode overrides custom template');
	$config->values['template.group.automatic'] = '0';
	[, $customEntry] = $manager->buildNewEntry('custom', 'dc=example');
	$check($customEntry['objectClass'] === 'groupOfMembers', 'Custom template remains after automatic mode');
	unset($config->values['template.group']);
	try {
		$manager->buildNewEntry('custom', 'dc=example');
		throw new \RuntimeException('Custom mode without a template must fail');
	} catch (\Exception $e) {
		$check($e->getMessage() === 'No group template is configured', 'Missing custom template must be reported');
	}
	foreach ([
		['posixGroup', 'memberUid', false],
		['posixGroup', 'gidNumber', false],
		['posixGroup', 'member', true],
		['groupOfNames', 'member', false],
		['groupOfNames', 'uniqueMember', true],
		['groupOfMembers', 'member', false],
		['groupOfMembers', 'memberUid', true],
		['customGroup', 'memberUid', false],
	] as [$class, $attribute, $warn]) {
		$config->values['template.group'] = "dn: cn={GID},{BASE}\nobjectClass: $class\ncn: {GID}";
		$ldap->attribute = $attribute;
		$logger->warnings = [];
		$manager->buildNewEntry('custom', 'dc=example');
		$check(count($logger->warnings) === (int)$warn, "$class with $attribute: warning");
	}

	$config->values['template.group'] = "dn: cn={GID},{BASE}\nobjectClass: top\nobjectClass: groupOfMembers\ncn: {GID}";
	$ldap->attribute = 'memberUid';
	$logger->warnings = [];
	[$dn, $entry] = $manager->buildNewEntry('custom', 'dc=example');
	$check($dn === 'cn=custom,dc=example' && $entry['objectClass'] === ['top', 'groupOfMembers'], 'Explicit template');
	$check(count($logger->warnings) === 1 && $logger->warnings[0]['class'] === 'groupOfMembers', 'Mismatch warning');
	$ldap->attribute = 'member';
	$logger->warnings = [];
	$manager->buildNewEntry('custom', 'dc=example');
	$check($logger->warnings === [], 'Compatible template should not warn');

	$config->values['template.group'] = '';
	try {
		$manager->buildNewEntry('custom', 'dc=example');
		throw new \RuntimeException('Explicit empty template must not be treated as unset');
	} catch (\Exception $e) {
		$check($e->getMessage() === 'Invalid LDIF format', 'Explicit empty template must fail');
	}
	echo "Group template tests passed\n";
}
