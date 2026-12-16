<script setup lang="ts">
import { computed } from "vue";
import { useHostedActions } from "@/composables/usePageActions";
import SelectSetting from "@components/form/SelectSetting.vue";
import type { ReaderSettingData } from "@/generated/types/core";

/**
 * One setting of a record, such as an agent's model, as a dropdown of one width at the right of its title; choosing a
 * value saves it at once.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    setting: ReaderSettingData;
}>();

// ----------[ Composables ]----------

const { choose: run } = useHostedActions();

// ----------[ Computed ]----------

const options = computed(() => props.setting.choices.map((choice) => ({ value: choice.label, label: choice.label })));
const current = computed(() => props.setting.choices.find((choice) => choice.isCurrent)?.label ?? null);

// ----------[ Methods ]----------

function choose(label: string | null): void {
    const choice = props.setting.choices.find((candidate) => candidate.label === label);

    if (choice === undefined) return;

    run(choice.action);
}
</script>

<template>
    <SelectSetting
        :title="setting.title"
        :options="options"
        :model-value="current"
        :data-agent-setting="setting.title.toLowerCase()"
        @update:model-value="choose"
    />
</template>
