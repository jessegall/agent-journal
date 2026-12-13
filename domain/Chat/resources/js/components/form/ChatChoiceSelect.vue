<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed } from "vue";
import SelectSetting from "@components/form/SelectSetting.vue";
import type { ChatAgentSettingData } from "@generated/types/chat";

/**
 * One setting of the chat's agent, such as its model, as a dropdown of one width at the right of its title; choosing a
 * value saves it on the agent at once, for its next run.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    setting: ChatAgentSettingData;
}>();

// ----------[ Computed ]----------

const options = computed(() => props.setting.choices.map((choice) => ({ value: choice.label, label: choice.label })));
const current = computed(() => props.setting.choices.find((choice) => choice.isCurrent)?.label ?? null);

// ----------[ Methods ]----------

function choose(label: string | null): void {
    const choice = props.setting.choices.find((candidate) => candidate.label === label);

    if (choice === undefined) return;

    router.post(choice.url, {}, { preserveScroll: true, preserveState: true });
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
