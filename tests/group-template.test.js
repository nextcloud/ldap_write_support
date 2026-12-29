/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { incompatibleGroupClasses } from '../src/groupTemplate.js'

test('reports mismatches for the known object classes', () => {
	for (const [objectClass, compatible, incompatible] of [
		['posixGroup', ['memberUid', 'gidNumber'], 'member'],
		['groupOfNames', ['member'], 'uniqueMember'],
		['groupOfMembers', ['member'], 'memberUid'],
	]) {
		const template = `dn: cn={GID},{BASE}\nobjectClass: top\nOBJECTCLASS: ${objectClass}\ncn: {GID}`
		for (const attribute of compatible) {
			assert.deepEqual(incompatibleGroupClasses(template, attribute), [])
		}
		assert.deepEqual(incompatibleGroupClasses(template, incompatible), [objectClass])
	}
})

test('does not assume unknown classes or an unconfigured attribute are mismatches', () => {
	assert.deepEqual(incompatibleGroupClasses('objectClass: customGroup', 'member'), [])
	assert.deepEqual(incompatibleGroupClasses('objectClass: constructor', 'member'), [])
	assert.deepEqual(incompatibleGroupClasses('objectClass: groupOfNames', ''), [])
})
