/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { compile, createSSRApp, h } from 'vue'
import { parse } from 'vue/compiler-sfc'
import { renderToString } from '@vue/server-renderer'

const source = readFileSync(new URL('../src/components/AdminSettings.vue', import.meta.url), 'utf8')
const { descriptor, errors } = parse(source)
assert.deepEqual(errors, [])
const render = compile(descriptor.template.content)
const checkbox = { render: () => h('span') }

async function renderGroupSettings(automatic, groupDefault) {
	const app = createSSRApp({
		components: { NcActionCheckbox: checkbox, NcCheckboxRadioSwitch: checkbox },
		setup: () => ({
			t: (_app, text) => text,
			templates: { groupMemberAttribute: 'member', groupDefault },
			checkboxes: {},
			userTemplate: '',
			groupAutomatic: automatic,
			groupTemplate: 'custom template',
			groupMismatches: [],
			groupTemplateInvalid: false,
			groupModeSaving: false,
			groupTemplateSaving: false,
			setUserTemplate: () => {},
			setGroupTemplate: () => {},
			setGroupAutomatic: () => {},
			toggleSwitch: () => {},
		}),
		render,
	})
	return (await renderToString(app)).split('<h3>Group template</h3>')[1]
}

test('automatic mode shows placeholder hints and escaped generated LDIF without the editor', async () => {
	const html = await renderGroupSettings(true, 'objectClass: groupOfNames\ncn: <example>')
	assert.match(html, /<pre[^>]*><code>objectClass: groupOfNames\ncn: &lt;example&gt;<\/code><\/pre>/)
	assert.match(html, /the group id provided/)
	assert.match(html, /the LDAP node of the acting/)
	assert.doesNotMatch(html, /<textarea/)
})

test('manual mode shows placeholder hints and the saved template', async () => {
	const html = await renderGroupSettings(false, 'automatic template')
	assert.match(html, /the group id provided/)
	assert.match(html, /the LDAP node of the acting/)
	assert.match(html, /<textarea[^>]*>custom template<\/textarea>/)
	assert.doesNotMatch(html, /<pre/)
})

test('automatic mode explains when no template can be generated', async () => {
	const html = await renderGroupSettings(true, '')
	assert.match(html, /automatic group template is unavailable/)
	assert.doesNotMatch(html, /<pre|<textarea/)
})
