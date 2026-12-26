<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2019, 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\PyStringNode;
use Behat\Gherkin\Node\TableNode;
use Behat\Hook\AfterScenario;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use PHPUnit\Framework\Assert;

class FeatureContext extends LDAPContext implements Context {
	/** @var string[] */
	private $userIdsToCleanUp = [];
	/** @var string[] */
	private $groupIdsToCleanUp = [];
	/** @var string */
	private $recentlyCreatedUser;
	private array $ldapEntry = [];

	#[AfterScenario]
	public function deleteCreatedObjects() {
		$this->asAn('admin');
		while ($uid = array_shift($this->userIdsToCleanUp)) {
			error_log("deleting user $uid");
			$this->deletingTheUser($uid);
		}

		while ($gid = array_shift($this->groupIdsToCleanUp)) {
			error_log("deleting group $gid");
			$this->sendingTo('DELETE', '/cloud/groups/' . $gid);
		}
	}

	public function resetAppConfigs() {
		$this->modifyServerConfig('core', 'newUser.generateUserID', 'no');
		$this->modifyServerConfig('core', 'newUser.requireEmail', 'no');
		$this->deleteServerConfig('ldap_write_support', 'template.group');
		$this->deleteServerConfig('ldap_write_support', 'template.group.automatic');
	}

	#[Given('/^the group template is$/')]
	public function theGroupTemplateIs(PyStringNode $template): void {
		$this->modifyServerConfig('ldap_write_support', 'template.group', $template->getRaw());
	}

	#[Given('/^automatic group templates are "([^"]*)"$/')]
	public function automaticGroupTemplatesAre(string $enabled): void {
		Assert::assertContains($enabled, ['0', '1']);
		$this->modifyServerConfig('ldap_write_support', 'template.group.automatic', $enabled);
	}

	#[Then('/^the LDAP entry "([^"]*)" has attributes$/')]
	public function theLdapEntryHasAttributes(string $dn, TableNode $attributes): void {
		$connection = $this->connectToLdap();
		$result = ldap_read($connection, $dn, '(objectClass=*)');
		Assert::assertNotFalse($result, "LDAP entry $dn was not found");
		$entries = ldap_get_entries($connection, $result);
		Assert::assertSame(1, $entries['count']);
		$this->ldapEntry = $entries[0];
		ldap_unbind($connection);

		foreach ($attributes->getRows() as [$attribute, $value]) {
			$key = strtolower($attribute);
			Assert::assertArrayHasKey($key, $this->ldapEntry);
			$values = [];
			for ($i = 0; $i < $this->ldapEntry[$key]['count']; $i++) {
				$values[] = $this->ldapEntry[$key][$i];
			}
			if ($key === 'objectclass') {
				$values = array_map('strtolower', $values);
				$value = strtolower($value);
			}
			Assert::assertContains($value, $values, "Unexpected $attribute values for $dn");
		}
	}

	#[Then('/^the LDAP entry "([^"]*)" does not exist$/')]
	public function theLdapEntryDoesNotExist(string $dn): void {
		$connection = $this->connectToLdap();
		$result = @ldap_read($connection, $dn, '(objectClass=*)');
		Assert::assertFalse($result, "LDAP entry $dn unexpectedly exists");
		Assert::assertSame(32, ldap_errno($connection), "LDAP lookup for $dn failed for a reason other than a missing entry");
		ldap_unbind($connection);
	}

	private function connectToLdap(): \LDAP\Connection {
		$connection = ldap_connect('ldap://' . (getenv('LDAP_HOST') ?: 'openldap') . ':389');
		Assert::assertNotFalse($connection);
		Assert::assertTrue(ldap_set_option($connection, LDAP_OPT_PROTOCOL_VERSION, 3));
		Assert::assertTrue(ldap_bind($connection, 'cn=admin,dc=nextcloud,dc=ci', 'admin'));
		return $connection;
	}

	#[Then('/^the LDAP entry has no "([^"]*)" attribute$/')]
	public function theLdapEntryHasNoAttribute(string $attribute): void {
		Assert::assertNotEmpty($this->ldapEntry);
		Assert::assertArrayNotHasKey(strtolower($attribute), $this->ldapEntry);
	}

	#[Then('/^it yields "([^"]*)" result$/')]
	public function itYieldsResult($count) {
		$users = simplexml_load_string((string)$this->getResponse()->getBody()->getContents())->data->users;
		Assert::assertSame((int)$count, $users->children()->count());
	}

	#[When('/^creating a user with$/')]
	public function creatingAUserWith(TableNode $args) {
		$this->sendingToWith('POST', '/cloud/users', $args);
		$xml = simplexml_load_string((string)$this->getResponse()->getBody()->getContents());
		if ($xml->data && $xml->data->id) {
			$this->userIdsToCleanUp[(string)$xml->data->id] = (string)$xml->data->id;
			$this->recentlyCreatedUser = (string)$xml->data->id;
		}
	}

	#[Given('/^the created users resides on LDAP$/')]
	public function theCreatedUsersResidesOnLDAP() {
		$tableNode = new TableNode([['backend', 'LDAP']]);
		$this->userHasSetting($this->recentlyCreatedUser, $tableNode);
	}

	#[Given('/^creating a group with gid "([^"]*)"$/')]
	public function creatingAGroupWithGid($gid) {
		$args = new TableNode([['groupid', $gid]]);
		$this->sendingToWith('POST', '/cloud/groups', $args);
		if ((int)$this->getOCSResponse($this->getResponse()) === 200) {
			$this->groupIdsToCleanUp[$gid] = $gid;
		}
	}

	#[Given('/^user "([^"]*)" exists on "([^"]*)" backend$/')]
	public function userExistsOnBackend($uid, $backendName) {
		$this->assureUserExists($uid);
		$needle = '<backend>' . $backendName . '</backend>';
		Assert::assertNotFalse(strpos((string)$this->getResponse()->getBody()->getContents(), $needle));
	}
}
