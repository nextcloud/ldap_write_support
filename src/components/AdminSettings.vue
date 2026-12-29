<!--
  - SPDX-FileCopyrightText: 2019 Nextcloud GmbH and Nextcloud contributors
  - SPDX-License-Identifier: AGPL-3.0-or-later
-->

<script setup lang="ts">
import { showError } from '@nextcloud/dialogs'
import { t } from '@nextcloud/l10n'
import { computed, ref } from 'vue'
import NcActionCheckbox from '@nextcloud/vue/components/NcActionCheckbox'
import NcCheckboxRadioSwitch from '@nextcloud/vue/components/NcCheckboxRadioSwitch'
import { incompatibleGroupClasses } from '../groupTemplate.js'

interface Templates {
	user: string
	userDefault: string
	group: string | null
	groupAutomatic: boolean
	groupDefault: string
	groupMemberAttribute: string
}

const props = defineProps<{
	templates: Templates
	switches: Record<string, boolean>
}>()

const userTemplate = ref(props.templates.user.slice())
const groupTemplate = ref(props.templates.group ?? '')
const savedGroupTemplate = ref(props.templates.group)
const groupAutomatic = ref(props.templates.groupAutomatic)
const groupModeSaving = ref(false)
const groupTemplateSaving = ref(false)
const groupTemplateInvalid = ref(props.templates.group === '')
const groupMismatches = computed(() => incompatibleGroupClasses(
	groupAutomatic.value ? props.templates.groupDefault : groupTemplate.value,
	props.templates.groupMemberAttribute,
))
const checkboxes = ref({ ...props.switches })

/**
 * Persist the user template, or reset to the default when it is empty.
 */
function setUserTemplate(): void {
	if (props.templates.user === '') {
		OCP.AppConfig.deleteKey('ldap_write_support', 'template.user', {
			success: () => {
				userTemplate.value = props.templates.userDefault.slice()
			},
			error: () => showError(t('ldap_write_support', 'Failed to set user template.')),
		})
		return
	}
	OCP.AppConfig.setValue('ldap_write_support', 'template.user', userTemplate.value)
}

/**
 * Persist the custom group template.
 */
function setGroupTemplate(): void {
	if (groupTemplate.value === '') {
		groupTemplateInvalid.value = true
		showError(t('ldap_write_support', 'The group template cannot be empty.'))
		return
	}
	const template = groupTemplate.value
	groupTemplateSaving.value = true
	OCP.AppConfig.setValue('ldap_write_support', 'template.group', template, {
		success: () => {
			savedGroupTemplate.value = template
			groupTemplateInvalid.value = false
			groupTemplateSaving.value = false
		},
		error: () => {
			groupTemplateSaving.value = false
			showError(t('ldap_write_support', 'Failed to set group template.'))
		},
	})
}

/**
 * Select automatic or custom group creation without discarding the custom template.
 *
 * @param automatic - Whether to use automatic selection
 */
function setGroupAutomatic(automatic: boolean): void {
	if (groupTemplateSaving.value || groupModeSaving.value) {
		return
	}
	groupModeSaving.value = true
	const onError = () => {
		groupModeSaving.value = false
		showError(t('ldap_write_support', 'Failed to set group template mode.'))
	}
	const saveMode = () => OCP.AppConfig.setValue('ldap_write_support', 'template.group.automatic', automatic ? '1' : '0', {
		success: () => {
			groupAutomatic.value = automatic
			groupModeSaving.value = false
		},
		error: onError,
	})
	if (!automatic && savedGroupTemplate.value === null) {
		if (!props.templates.groupDefault) {
			onError()
			return
		}
		const initialTemplate = props.templates.groupDefault
		OCP.AppConfig.setValue('ldap_write_support', 'template.group', initialTemplate, {
			success: () => {
				savedGroupTemplate.value = initialTemplate
				groupTemplate.value = initialTemplate
				saveMode()
			},
			error: onError,
		})
		return
	}
	saveMode()
}

/**
 * Toggle a switch and persist it through the app config.
 *
 * @param prefKey - The preference key to write
 * @param state - The new checked state
 * @param appId - The app the preference belongs to
 */
function toggleSwitch(prefKey: string, state: boolean, appId = 'ldap_write_support'): void {
	checkboxes.value[prefKey] = state
	let value = Number(state).toString()
	if (appId === 'core') {
		// the database key has a slighlty different style, need to transform
		prefKey = 'newUser.' + prefKey.charAt(7).toLowerCase() + prefKey.slice(8)
		value = value === '1' ? 'yes' : 'no'
	}

	OCP.AppConfig.setValue(appId, prefKey, value, {
		error: () => showError(t('ldap_write_support', 'Failed to set switch.')),
	})
}
</script>

<template>
	<div id="ldap-write-support-admin-settings" class="section">
		<h2>{{ t('ldap_write_support', 'Writing') }}</h2>
		<h3>{{ t('ldap_write_support', 'Switches') }}</h3>
		<ul>
			<NcActionCheckbox
				:modelValue="checkboxes.createPreventFallback"
				@update:modelValue="toggleSwitch('createPreventFallback', $event)">
				{{ t('ldap_write_support', 'Prevent fallback to other backends when creating users or groups.') }}
			</NcActionCheckbox>
			<NcActionCheckbox
				:modelValue="checkboxes.createRequireActorFromLdap"
				@update:modelValue="toggleSwitch('createRequireActorFromLdap', $event)">
				{{ t('ldap_write_support', 'To create users, the acting (sub)admin has to be provided by LDAP.') }}
			</NcActionCheckbox>
			<NcActionCheckbox
				:modelValue="checkboxes.newUserGenerateUserID"
				@update:modelValue="toggleSwitch('newUserGenerateUserID', $event, 'core')">
				{{ t('ldap_write_support', 'A random user ID has to be generated, i.e. not being provided by the (sub)admin.') }}
			</NcActionCheckbox>
			<NcActionCheckbox
				:modelValue="checkboxes.newUserRequireEmail"
				@update:modelValue="toggleSwitch('newUserRequireEmail', $event, 'core')">
				{{ t('ldap_write_support', 'An LDAP user must have an email address set.') }}
			</NcActionCheckbox>
			<NcActionCheckbox
				:modelValue="checkboxes.hasAvatarPermission"
				@update:modelValue="toggleSwitch('hasAvatarPermission', $event)">
				{{ t('ldap_write_support', 'Allow users to set their avatar') }}
			</NcActionCheckbox>
			<NcActionCheckbox
				:modelValue="checkboxes.hasPasswordPermission"
				@update:modelValue="toggleSwitch('hasPasswordPermission', $event)">
				{{ t('ldap_write_support', 'Allow users to set their password') }}
			</NcActionCheckbox>
			<NcActionCheckbox
				:modelValue="checkboxes.useUnicodePassword"
				:title="t('ldap_write_support', 'If the server does not support the modify password extended operation use the `unicodePwd` instead of the `userPassword` attribute for setting the password')"
				@update:modelValue="toggleSwitch('useUnicodePassword', $event)">
				{{ t('ldap_write_support', 'Use the `unicodePwd` attribute for setting the user password') }}
			</NcActionCheckbox>
		</ul>
		<h3>{{ t('ldap_write_support', 'User template') }}</h3>
		<p>{{ t('ldap_write_support', 'LDIF template for creating users. Following placeholders may be used') }}</p>
		<ul class="disc">
			<li><span class="mono">{UID}</span> – {{ t('ldap_write_support', 'the user id provided by the (sub)admin') }}</li>
			<li><span class="mono">{PWD}</span> – {{ t('ldap_write_support', 'the password provided by the (sub)admin') }}</li>
			<li><span class="mono">{BASE}</span> – {{ t('ldap_write_support', 'the LDAP node of the acting (sub)admin or the configured user base') }}</li>
		</ul>
		<textarea v-model="userTemplate" class="mono" @change="setUserTemplate" />
		<h3>{{ t('ldap_write_support', 'Group template') }}</h3>
		<p v-if="templates.groupMemberAttribute">
			{{ t('ldap_write_support', 'Membership attribute of the first LDAP configuration: {attribute}. Other LDAP configurations may differ.', { attribute: templates.groupMemberAttribute }) }}
		</p>
		<p v-else>
			{{ t('ldap_write_support', 'No membership attribute is configured in the first LDAP configuration.') }}
		</p>
		<p v-if="groupMismatches.length" role="alert">
			{{ t('ldap_write_support', 'Warning: group object classes {classes} may be incompatible with membership attribute {attribute}. Check the LDAP schema and group filter.', { classes: groupMismatches.join(', '), attribute: templates.groupMemberAttribute }) }}
		</p>
		<p v-if="!groupAutomatic && groupTemplateInvalid" role="alert">
			{{ t('ldap_write_support', 'The group template is empty and invalid. Save a template or use the automatic template.') }}
		</p>
		<NcCheckboxRadioSwitch
			:modelValue="groupAutomatic"
			:disabled="groupModeSaving || groupTemplateSaving"
			@update:modelValue="setGroupAutomatic">
			{{ t('ldap_write_support', 'Use automatic group template') }}
		</NcCheckboxRadioSwitch>
		<p>{{ t('ldap_write_support', 'Automatic selection uses the first LDAP configuration and preserves the custom template.') }}</p>
		<p>{{ t('ldap_write_support', 'LDIF template for creating groups. Following placeholders may be used') }}</p>
		<ul class="disc">
			<li><span class="mono">{GID}</span> – {{ t('ldap_write_support', 'the group id provided by the (sub)admin') }}</li>
			<li><span class="mono">{BASE}</span> – {{ t('ldap_write_support', 'the LDAP node of the acting (sub)admin or the configured group base') }}</li>
		</ul>
		<template v-if="groupAutomatic">
			<p>{{ t('ldap_write_support', 'Automatic group template:') }}</p>
			<pre v-if="templates.groupDefault" class="group-template-preview"><code>{{ templates.groupDefault }}</code></pre>
			<p v-else>
				{{ t('ldap_write_support', 'The automatic group template is unavailable until an LDAP membership attribute is configured.') }}
			</p>
		</template>
		<template v-else>
			<textarea
				v-model="groupTemplate"
				class="mono"
				:placeholder="templates.groupDefault"
				:disabled="groupModeSaving"
				@change="setGroupTemplate" />
		</template>
	</div>
</template>

<style lang="scss">
#ldap-write-support-admin-settings {
	.mono {
		font-family: monospace;
		font-size: larger;
	}

	.group-template-preview {
		max-width: 600px;
		overflow-wrap: anywhere;
		white-space: pre-wrap;
	}

	ul.disc {
		list-style-type: disc;
		list-style-position: inside;
		margin-left: 44px;

		li {
			margin: 5px 0;
		}
	}

	textarea {
		width: 100%;
		height: 150px;
		max-width: 600px;
	}
}
</style>
