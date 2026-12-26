<!--
  - SPDX-FileCopyrightText: 2019 Nextcloud GmbH and Nextcloud contributors
  - SPDX-FileCopyrightText: 2017 Cooperativa EITA <eita.org.br>
  - SPDX-License-Identifier: AGPL-3.0-or-later
-->
# 👥🖎 LDAP Write Support

[![REUSE status](https://api.reuse.software/badge/github.com/nextcloud/ldap_write_support)](https://api.reuse.software/info/github.com/nextcloud/ldap_write_support)

Manage your LDAP directory from within Nextcloud.

![](img/screenshots/settings.png)

* 📇 **Create records:** add new users and groups
* 📛 **Update details:** display name, email address and avatars
* ⚙️ **Integrated**: works in the known Nextcloud users page
* 📜 **Templates** configure LDAP user and group creation using LDIF

## Installation

This app requires the LDAP backend being enabled and configured, since it is a plugin to it. Find it on the app store!

## Beware of the dog

* Due to the internal workings of Nextcloud in provisioning users and groups, the user has to meet the LDAP filter criteria upon creation. At this point of time only the username and password are known.
* New groups must also match the configured LDAP group filter.

## Group creation

**Use automatic group template** is enabled by default and uses legacy group
creation based on the membership attribute of the first enabled LDAP
configuration. Turning it off enables the saved custom template. When no
custom template exists, switching it off initially saves the automatic
template as an editable starting point. A saved template is used only when
automatic mode is explicitly disabled. The automatic template is shown in
the settings with `{GID}` and `{BASE}` placeholders:

* `memberUid` or `gidNumber`: `posixGroup`, with `cn` and no membership attribute.
* `member`, `uniqueMember`, or another attribute: `groupOfNames`, with `cn`
  and an empty value for the configured membership attribute.

This preserves the old entry rather than guaranteeing that the directory will
accept it. Standard `posixGroup` requires a `gidNumber`, which the automatic
template does not allocate. Use a custom template with an appropriate unique
ID allocation or directory-side provisioning. Likewise, standard `groupOfNames`
requires `member` and may reject the legacy `uniqueMember` entry.

The settings display the first LDAP configuration's membership attribute and
warn about known mismatches with `posixGroup`, `groupOfNames`, and
`groupOfMembers`. The app also logs these warnings during creation. Check the
directory schema and group filter as well: warnings are advisory, do not cover
custom object classes, and do not account for different LDAP configurations
used by acting administrators. A custom template can use `{GID}` and `{BASE}`;
it must be compatible with the membership attribute used to manage the group.

## Audit log

With the `admin_audit` app enabled, the following actions are written to the audit log:

| Operation | Logged when |
| --- | --- |
| `ldap_write_support.group_owner.changed` | `occ ldap-ext:sync-group-admins` adds a group admin as `owner` of an LDAP group or removes one (once per user and group, not in simulate mode) |

## 🏗 Development setup

1. ☁ Clone this app into the `apps` folder of your Nextcloud: `git clone https://github.com/nextcloud/ldap_write_support.git`
2. 👩‍💻 In the folder of the app, run the command `npm i` to install dependencies and `npm run build` to build the Javascript
3. ✅ Enable the app through the app management of your Nextcloud
4. 🎉 Partytime! Help fix [some issues](https://github.com/nextcloud/ldap_write_support/issues) and [review pull requests](https://github.com/nextcloud/ldap_write_support/pulls) 👍
