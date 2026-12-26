# SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
# SPDX-License-Identifier: AGPL-3.0-or-later
Feature: group templates
  Background:
    Given using api version "2"
    And having a valid LDAP configuration
    And modify LDAP configuration
      | ldapBaseGroups           | ou=OtherGroups,dc=nextcloud,dc=ci |
      | ldapGroupMemberAssocAttr | member |
      | ldapGroupFilter          | (\|(objectclass=groupOfNames)(objectclass=groupOfMembers)) |

  Scenario: create a group using the default template
    Given As an "admin"
    When creating a group with gid "template-default-group"
    Then the OCS status code should be "200"
    And the HTTP status code should be "200"
    And the LDAP entry "cn=template-default-group,ou=OtherGroups,dc=nextcloud,dc=ci" has attributes
      | objectClass | groupOfNames |
      | cn          | template-default-group |
      | member      |  |

  Scenario: groupOfNames without a member falls back to the database backend
    Given As an "admin"
    And the group template is
      """
      dn: cn={GID},{BASE}
      objectClass: groupOfNames
      cn: {GID}
      """
    And automatic group templates are "0"
    When creating a group with gid "template-missing-member"
    Then the OCS status code should be "200"
    And the HTTP status code should be "200"
    And the LDAP entry "cn=template-missing-member,ou=OtherGroups,dc=nextcloud,dc=ci" does not exist

  Scenario: create an empty groupOfMembers group
    Given As an "admin"
    And the group template is
      """
      dn: cn={GID},{BASE}
      objectClass: groupOfMembers
      cn: {GID}
      """
    And automatic group templates are "0"
    When creating a group with gid "template-empty-group"
    Then the OCS status code should be "200"
    And the HTTP status code should be "200"
    And the LDAP entry "cn=template-empty-group,ou=OtherGroups,dc=nextcloud,dc=ci" has attributes
      | objectClass | groupOfMembers |
      | cn          | template-empty-group |
    And the LDAP entry has no "member" attribute

  Scenario: switching automatic mode preserves the custom template
    Given As an "admin"
    And the group template is
      """
      dn: cn={GID},{BASE}
      objectClass: groupOfMembers
      cn: {GID}
      """
    When creating a group with gid "automatic-preserved-group"
    Then the OCS status code should be "200"
    And the LDAP entry "cn=automatic-preserved-group,ou=OtherGroups,dc=nextcloud,dc=ci" has attributes
      | objectClass | groupOfNames |
      | member      |              |
    Given automatic group templates are "0"
    When creating a group with gid "custom-preserved-group"
    Then the OCS status code should be "200"
    And the LDAP entry "cn=custom-preserved-group,ou=OtherGroups,dc=nextcloud,dc=ci" has attributes
      | objectClass | groupOfMembers |
    And the LDAP entry has no "member" attribute

  Scenario: create a POSIX group with a custom template
    Given As an "admin"
    And modify LDAP configuration
      | ldapGroupMemberAssocAttr | memberUid |
      | ldapGroupFilter          | objectclass=posixGroup |
    And the group template is
      """
      dn: cn={GID},{BASE}
      objectClass: posixGroup
      cn: {GID}
      gidNumber: 12345
      """
    And automatic group templates are "0"
    When creating a group with gid "template-posix-group"
    Then the OCS status code should be "200"
    And the HTTP status code should be "200"
    And the LDAP entry "cn=template-posix-group,ou=OtherGroups,dc=nextcloud,dc=ci" has attributes
      | objectClass | posixGroup |
      | cn          | template-posix-group |
      | gidNumber   | 12345 |
    And the LDAP entry has no "memberUid" attribute

  Scenario: substitute placeholders and preserve repeated attributes
    Given As an "admin"
    And the group template is
      """
      dn: cn={GID},{BASE}
      objectClass: top
      objectClass: groupOfMembers
      cn: {GID}
      description: group: {GID}
      description: base: {BASE}
      """
    And automatic group templates are "0"
    When creating a group with gid "template-custom-group"
    Then the OCS status code should be "200"
    And the HTTP status code should be "200"
    And the LDAP entry "cn=template-custom-group,ou=OtherGroups,dc=nextcloud,dc=ci" has attributes
      | objectClass | top |
      | objectClass | groupOfMembers |
      | cn          | template-custom-group |
      | description | group: template-custom-group |
      | description | base: ou=OtherGroups,dc=nextcloud,dc=ci |
    And the LDAP entry has no "member" attribute
