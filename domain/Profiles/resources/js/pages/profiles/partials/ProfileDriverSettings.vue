<script setup lang="ts">
import SettingGroup from "@components/display/SettingGroup.vue";
import SettingItem from "@components/display/SettingItem.vue";
import Select from "@components/form/Select.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import type { ProfileDriverDefault } from "@generated/types/core";
import type { ProfileDriverChoice } from "@generated/types/profiles";
import { computed } from "vue";

const props = defineProps<{
    driver: ProfileDriverChoice;
    active: ProfileDriverDefault | undefined;
    texts: Record<string, string>;
    editing: boolean;
    disabled: boolean;
}>();
const defaults = defineModel<ProfileDriverDefault>({ required: true });
const model = computed(() => defaults.value.model ?? "");
const effort = computed(() => defaults.value.effort ?? "");
const badModel = computed(() => model.value !== "" && !props.driver.models.includes(model.value));
const badEffort = computed(() => effort.value !== "" && !props.driver.efforts.includes(effort.value));

function choices(offered: readonly string[], selected: string) {
    return [
        { value: "", label: props.texts.inherit },
        ...offered.map((value) => ({ value, label: value })),
        ...(!selected || offered.includes(selected) ? [] : [{ value: selected, label: selected, disabled: true }]),
    ];
}
</script>

<template>
    <SettingGroup :label="driver.label">
        <SettingItem
            :title="texts.model"
            :hint="texts.modelHint"
            :change-label="editing && model !== (active?.model ?? '') ? texts.changed : undefined"
        >
            <div class="flex flex-col items-end gap-1">
                <template v-if="editing">
                    <Select
                        :options="choices(driver.models, model)"
                        :model-value="model"
                        :aria-label="texts.model"
                        :invalid="badModel"
                        :disabled="disabled"
                        @update:model-value="defaults = { ...defaults, model: $event || null }"
                    />
                </template>
                <template v-else>
                    <span>{{ model || texts.inherit }}</span>
                </template>
                <template v-if="editing && badModel">
                    <span class="text-small text-danger">{{ texts.removedChoice }}</span>
                </template>
            </div>
        </SettingItem>
        <SettingItem
            :title="texts.effort"
            :hint="texts.effortHint"
            :change-label="editing && effort !== (active?.effort ?? '') ? texts.changed : undefined"
        >
            <div class="flex flex-col items-end gap-1">
                <template v-if="editing && !badEffort">
                    <SegmentedControl
                        :label="texts.effort"
                        :items="choices(driver.efforts, effort)"
                        :model-value="effort"
                        :disabled="disabled"
                        @update:model-value="defaults = { ...defaults, effort: $event || null }"
                    />
                </template>
                <template v-else-if="editing">
                    <Select
                        :options="choices(driver.efforts, effort)"
                        :model-value="effort"
                        :aria-label="texts.effort"
                        invalid
                        :disabled="disabled"
                        @update:model-value="defaults = { ...defaults, effort: $event || null }"
                    />
                </template>
                <template v-else>
                    <span>{{ effort || texts.inherit }}</span>
                </template>
                <template v-if="editing && badEffort">
                    <span class="text-small text-danger">{{ texts.removedChoice }}</span>
                </template>
            </div>
        </SettingItem>
    </SettingGroup>
</template>
