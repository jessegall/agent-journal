<script setup lang="ts">
import Button from "@components/button/Button.vue";
import SettingGroup from "@components/display/SettingGroup.vue";
import SettingItem from "@components/display/SettingItem.vue";
import Select from "@components/form/Select.vue";
import Icon from "@components/icon/Icon.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import type { SkillAccess } from "@generated/types/core";
import type { ProfileSettingsData, ProfileSkillList } from "@generated/types/profiles";
import { computed } from "vue";

const props = defineProps<{
    skills: ProfileSkillList;
    texts: Record<string, string>;
    editing: boolean;
    locked: boolean;
}>();
const changes = defineModel<ProfileSettingsData["skills"]>({ required: true });

const offered = computed(() =>
    [...props.skills.given, ...props.skills.addable.map((skill) => ({ skill, access: "none" as const }))].map(
        ({ skill, access }) => ({
            ...skill,
            expected: access,
            access: changes.value.find((change) => change.skill === skill.key)?.access ?? access,
        }),
    ),
);
const displayed = computed(() =>
    offered.value.filter((skill) => skill.access !== "none" || (props.editing && skill.expected !== "none")),
);
const addable = computed(() =>
    offered.value
        .filter((skill) => skill.access === "none" && skill.expected === "none")
        .map((skill) => ({ value: skill.key, label: skill.key })),
);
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
            <template v-if="editing && !locked && addable.length">
                <Select
                    :options="addable"
                    :model-value="null"
                    :aria-label="texts.chooseSkill"
                    :placeholder="texts.chooseSkill"
                    @update:model-value="$event && change($event, 'access')"
                />
            </template>
        </header>
        <template v-if="displayed.length">
            <SettingGroup :label="texts.skills">
                <template v-for="skill in displayed" :key="skill.key">
                    <SettingItem
                        :title="skill.key"
                        :hint="skill.description"
                        :change-label="editing && skill.expected !== skill.access ? texts.changed : undefined"
                    >
                        <div class="flex flex-wrap items-center justify-end gap-2">
                            <template v-if="editing && !locked && !skill.isAlwaysOn">
                                <SegmentedControl
                                    :items="segments"
                                    :label="skill.key"
                                    :model-value="skill.access"
                                    @update:model-value="change(skill.key, $event)"
                                />
                            </template>
                            <template v-else>
                                <span class="text-small text-text-2">{{ texts[skill.access] }}</span>
                            </template>
                            <template v-if="skill.isAlwaysOn || locked">
                                <Icon name="lock" :size="12" :aria-label="texts.alwaysOn" />
                            </template>
                            <template v-if="editing && !locked && !skill.isAlwaysOn && skill.access !== 'none'">
                                <Button
                                    variant="icon"
                                    :aria-label="texts.removeSkill"
                                    @click="change(skill.key, 'none')"
                                >
                                    <Icon name="close" :size="12" />
                                </Button>
                            </template>
                        </div>
                    </SettingItem>
                </template>
            </SettingGroup>
        </template>
        <p class="text-small text-text-3">{{ texts.skillsHint }}</p>
    </section>
</template>
