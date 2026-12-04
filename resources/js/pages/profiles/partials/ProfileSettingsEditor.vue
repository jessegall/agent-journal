<script setup lang="ts">
import Button from "@components/button/Button.vue";
import Input from "@components/form/Input.vue";
import Select from "@components/form/Select.vue";
import Textarea from "@components/form/Textarea.vue";
import SettingGroup from "@components/display/SettingGroup.vue";
import SettingRow from "@components/display/SettingRow.vue";
import NativeDisclosure from "@components/layout/NativeDisclosure.vue";
import type { EditableCopy } from "@shared/editableCopy";
import type { ProfileSettingsEditorData, ProfileSettingsData } from "@generated/types/core";
import type { ProfileSkills } from "@shared/CoreTypes";
import { keyedPost } from "@shared/keyedPost";
import { computed, ref, watch } from "vue";

const props = defineProps<{ editor: ProfileSettingsEditorData; skills?: ProfileSkills }>();

function settings(): EditableCopy<ProfileSettingsData> {
    return JSON.parse(JSON.stringify(props.editor.settings)) as EditableCopy<ProfileSettingsData>;
}

const form = ref(settings());
const rendered = ref(props.editor);
const notice = ref("");
const isSaving = ref(false);
const staged = computed(() => rendered.value.baseActiveRevision !== null);
const stale = computed(() => staged.value && rendered.value.baseActiveRevision !== rendered.value.activeRevision);
const dirty = computed(() => JSON.stringify(form.value) !== JSON.stringify(rendered.value.settings));

watch(() => props.editor, (editor) => {
    if (!isSaving.value && !dirty.value) {
        form.value = settings();
        rendered.value = editor;
    }
});

const availableSkills = computed(() => [
    ...(props.skills?.given ?? []).map(({ skill, access }) => ({ key: skill.key, access, isAlwaysOn: skill.isAlwaysOn })),
    ...(props.skills?.addable ?? []).map((skill) => ({ key: skill.key, access: "none" as const, isAlwaysOn: skill.isAlwaysOn })),
].filter((skill) => !skill.isAlwaysOn));
const skillChoices = [
    { value: "none", label: "No access" },
    { value: "access", label: "Access" },
    { value: "mandatory", label: "Mandatory" },
] as const;

type Grant = ProfileSettingsData["grants"][number];
type SkillAccess = ProfileSettingsData["skills"][number]["access"];

function hasGrant(grant: Grant): boolean {
    return form.value.grants.some((held) => held.policy === grant.policy && held.access === grant.access);
}

function changeGrant(grant: Grant): void {
    if (hasGrant(grant)) {
        form.value.grants = form.value.grants.filter((held) => held.policy !== grant.policy || held.access !== grant.access);
    } else {
        form.value.grants.push(grant);
    }
}

function changeDriver(driver: string, field: "model" | "effort", chosen: string | null): void {
    const current = form.value.defaults.drivers.find((entry) => entry.driver === driver);
    form.value.defaults.drivers = [
        ...form.value.defaults.drivers.filter((entry) => entry.driver !== driver),
        { driver, model: current?.model ?? null, effort: current?.effort ?? null, [field]: chosen || null },
    ];
}

function changeSkill(skill: string, expected: SkillAccess, access: SkillAccess | null): void {
    if (access === null) return;
    const kept = form.value.skills.find((entry) => entry.skill === skill)?.expected ?? expected;
    form.value.skills = form.value.skills.filter((entry) => entry.skill !== skill);
    if (kept !== access) {
        form.value.skills.push({ skill, expected: kept, access });
    }
}

function version() {
    return { settingsVersion: rendered.value.settingsVersion, activeRevision: rendered.value.activeRevision };
}

function submit(action: "save" | "apply"): void {
    const current = version();
    const data = action === "save" ? { version: current, settings: form.value } : current;
    isSaving.value = true;
    notice.value = "";
    keyedPost(rendered.value[action].url, data, crypto.randomUUID(), {
        onAccepted: () => {
            rendered.value = props.editor;
            form.value = settings();
            notice.value = action === "save" ? "Settings draft saved." : "Settings applied.";
        },
        onRefused: (reason) => (notice.value = reason ?? "The settings could not be changed."),
        onUncertain: () => (notice.value = "The journal did not answer. Your changes are still here."),
        onFinish: () => (isSaving.value = false),
    }, ["shown", "editor", "skills"]);
}
</script>

<template>
    <NativeDisclosure>
        <template #summary>Edit profile settings</template>
        <SettingGroup label="Profile settings">
            <SettingRow title="Display name">
                <Input v-model="form.label" aria-label="Profile display name" />
            </SettingRow>
            <SettingRow title="Description" block>
                <Textarea v-model="form.description" aria-label="Profile description" />
            </SettingRow>
            <SettingRow v-for="driver in editor.drivers" :key="driver.key" :title="driver.label">
                <Select
                    :aria-label="`${driver.label} default model`"
                    :options="[{ value: '', label: 'Inherit model' }, ...driver.models.map(model => ({ value: model, label: model }))]"
                    :model-value="form.defaults.drivers.find(entry => entry.driver === driver.key)?.model ?? ''"
                    @update:model-value="changeDriver(driver.key, 'model', $event)"
                />
                <Select
                    :aria-label="`${driver.label} default effort`"
                    :options="[{ value: '', label: 'Inherit effort' }, ...driver.efforts.map(effort => ({ value: effort, label: effort }))]"
                    :model-value="form.defaults.drivers.find(entry => entry.driver === driver.key)?.effort ?? ''"
                    @update:model-value="changeDriver(driver.key, 'effort', $event)"
                />
            </SettingRow>
            <SettingRow title="Grants" block>
                <div class="grid gap-1">
                    <label v-for="grant in editor.grantChoices" :key="`${grant.policy}:${grant.access}`">
                        <Input choice="checkbox" :checked="hasGrant(grant)" @change="changeGrant(grant)" />
                        {{ grant.policy }} · {{ grant.access }}
                    </label>
                </div>
            </SettingRow>
            <SettingRow v-if="availableSkills.length" title="Skill access" block>
                <div v-for="skill in availableSkills" :key="skill.key" class="flex items-center justify-between gap-2">
                    <span>{{ skill.key }}</span>
                    <Select
                        :aria-label="`Access to ${skill.key}`"
                        :model-value="form.skills.find(change => change.skill === skill.key)?.access ?? skill.access"
                        :options="skillChoices"
                        @update:model-value="changeSkill(skill.key, skill.access, $event)"
                    />
                </div>
            </SettingRow>
            <div class="flex flex-wrap gap-2">
                <Button :disabled="isSaving || (!dirty && !stale)" @click="submit('save')">{{ editor.save.sendLabel }}</Button>
                <Button :disabled="isSaving || dirty || !staged || stale" @click="submit('apply')">{{ editor.apply.sendLabel }}</Button>
            </div>
            <p v-if="stale" role="status">The active profile changed. Review and save the draft again before applying it.</p>
            <p v-if="notice" role="status">{{ notice }}</p>
        </SettingGroup>
    </NativeDisclosure>
</template>
