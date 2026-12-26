/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

/**
 * Find known object classes that do not match the configured membership attribute.
 *
 * @param {string} template Group LDIF template
 * @param {string} attribute LDAP group membership attribute
 * @return {string[]} Incompatible object classes
 */
export function incompatibleGroupClasses(template, attribute) {
	const expected = {
		posixgroup: ['memberuid', 'gidnumber'],
		groupofnames: ['member'],
		groupofmembers: ['member'],
	}
	if (!attribute) {
		return []
	}
	return template.split(/\r?\n/)
		.map((line) => line.match(/^\s*objectclass\s*:\s*([^:]*?)\s*$/i)?.[1])
		.filter((className) => className && Object.hasOwn(expected, className.toLowerCase())
			&& !expected[className.toLowerCase()].includes(attribute.toLowerCase()))
}
