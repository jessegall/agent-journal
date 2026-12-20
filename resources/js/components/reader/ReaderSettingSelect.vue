<script setup lang="ts">
import { computed } from "vue";
import { useHostedActions } from "@shared/usePageActions";
import QuietSelect from "@components/form/QuietSelect.vue";
import SettingLine from "@components/form/SettingLine.vue";
import type { ReaderSettingData } from "@/generated/types/core";

/**
 * One setting of a record, such as an agent's model, as a quiet choice at the end of its line; choosing a value
 * saves it at once.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    setting: ReaderSettingData;
}>();

// ----------[ Composables ]----------

const { choose: run } = useHostedActions();

// ----------[ Computed ]----------

const options = computed(() => props.setting.choices.map((choice) => ({ value: choice.label, label: choice.label })));
const current = computed(() => props.setting.choices.find((choice) => choice.isCurrent)?.label ?? "");

// ----------[ Methods ]----------

function choose(label: string): void {
    const choice = props.setting.choices.find((candidate) => candidate.label === label);

    if (choice === undefined) return;

    run(choice.action);
}
</script>

<template>
    <SettingLine :label="setting.title" :data-agent-setting="setting.title.toLowerCase()">
        <QuietSelect :label="setting.title" :options="options" :model-value="current" @update:model-value="choose" />
    </SettingLine>
</template>
