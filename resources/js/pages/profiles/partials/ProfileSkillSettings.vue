<script setup lang="ts">
import Button from "@components/button/Button.vue";
import SettingGroup from "@components/display/SettingGroup.vue";
import SettingRow from "@components/display/SettingRow.vue";
import Select from "@components/form/Select.vue";
import Icon from "@components/icon/Icon.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import type { ProfileSettingsData, ProfileSkills, SkillAccess } from "@generated/types/core";
import { computed } from "vue";

const props = defineProps<{ skills: ProfileSkills; texts: Record<string, string>; editing: boolean; locked: boolean }>();
const changes = defineModel<ProfileSettingsData["skills"]>({ required: true });

const offered = computed(() => [
    ...props.skills.given,
    ...props.skills.addable.map((skill) => ({ skill, access: "none" as const })),
].map(({ skill, access }) => ({
    ...skill,
    expected: access,
    access: changes.value.find((change) => change.skill === skill.key)?.access ?? access,
})));
const displayed = computed(() => offered.value.filter((skill) =>
    skill.access !== "none" || (props.editing && skill.expected !== "none")));
const addable = computed(() => offered.value.filter((skill) => skill.access === "none" && skill.expected === "none")
    .map((skill) => ({ value: skill.key, label: skill.key })));
const segments = computed<{ value: SkillAccess; label: string }[]>(() => [
    { value: "access", label: props.texts.access },
    { value: "mandatory", label: props.texts.mandatory },
]);

function change(key: string, access: SkillAccess): void {
    const skill = offered.value.find((option) => option.key === key);
    if (!skill || skill.isAlwaysOn) return;

    const expected = changes.value.find((entry) => entry.skill === key)?.expected ?? skill.expected;
    changes.value = changes.value.filter((entry) => entry.skill !== key);
    if (access !== expected) changes.value.push({ skill: key, access, expected });
}
</script>

<template>
    <section>
        <header class="mb-1 flex items-center justify-between gap-2">
            <h3 class="text-body font-medium">{{ texts.skills }}</h3>
            <Select v-if="editing && !locked && addable.length" :options="addable" :model-value="null"
                :aria-label="texts.chooseSkill" :placeholder="texts.chooseSkill" @update:model-value="$event && change($event, 'access')" />
        </header>
        <SettingGroup v-if="displayed.length" :label="texts.skills">
            <SettingRow v-for="skill in displayed" :key="skill.key" :title="skill.key" :hint="skill.description"
                :change-label="editing && skill.expected !== skill.access ? texts.changed : undefined">
                <div class="flex flex-wrap items-center justify-end gap-2">
                    <SegmentedControl v-if="editing && !locked && !skill.isAlwaysOn" :items="segments" :label="skill.key"
                        :model-value="skill.access" @update:model-value="change(skill.key, $event)" />
                    <span v-else class="text-small text-text-2">{{ texts[skill.access] }}</span>
                    <Icon v-if="skill.isAlwaysOn || locked" name="lock" :size="12" :aria-label="texts.alwaysOn" />
                    <Button v-if="editing && !locked && !skill.isAlwaysOn && skill.access !== 'none'" variant="icon"
                        :aria-label="texts.removeSkill" @click="change(skill.key, 'none')">
                        <Icon name="close" :size="12" />
                    </Button>
                </div>
            </SettingRow>
        </SettingGroup>
        <p class="text-small text-text-3">{{ texts.skillsHint }}</p>
    </section>
</template>
