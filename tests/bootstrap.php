<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

if (!defined('PHPUNIT_RUN')) {
	define('PHPUNIT_RUN', 1);
}

$serverBase = __DIR__ . '/../../../tests/bootstrap.php';
if (is_file($serverBase)) {
	// Running inside a Nextcloud server tree (apps/ldap_write_support).
	require_once $serverBase;
	\OC_App::loadApp('ldap_write_support');
	OC_Hook::clear();
} else {
	// Standalone run against the nextcloud/ocp package.
	require_once __DIR__ . '/../vendor/autoload.php';
	spl_autoload_register(static function (string $class): void {
		$map = [
			'OCA\\LdapWriteSupport\\' => __DIR__ . '/../lib/',
			'OCP\\' => __DIR__ . '/../vendor/nextcloud/ocp/OCP/',
			'NCU\\' => __DIR__ . '/../vendor/nextcloud/ocp/NCU/',
		];
		foreach ($map as $prefix => $dir) {
			if (str_starts_with($class, $prefix)) {
				$file = $dir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
				if (is_file($file)) {
					require_once $file;
				}
				return;
			}
		}
	});
}
