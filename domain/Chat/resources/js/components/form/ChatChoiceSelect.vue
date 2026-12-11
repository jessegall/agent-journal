<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed } from "vue";
import SettingItem from "@components/display/SettingItem.vue";
import Select from "@components/form/Select.vue";
import type { ChatAgentSettingData } from "@generated/types/chat";

/**
 * One setting of the chat's agent, such as its model, as a dropdown of one width at the right of its title; choosing a
 * value saves it on the agent at once, for its next run.
 */
const props = defineProps<{ setting: ChatAgentSettingData }>();

const options = computed(() => props.setting.choices.map((choice) => ({ value: choice.label, label: choice.label })));
const current = computed(() => props.setting.choices.find((choice) => choice.isCurrent)?.label ?? null);

function choose(label: string | null): void {
    const choice = props.setting.choices.find((candidate) => candidate.label === label);

    if (choice === undefined) return;

    router.post(choice.url, {}, { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <SettingItem
        v-slot="{ titleId }"
        compact
        width="short"
        :title="setting.title"
        class="py-1.5"
        :data-agent-setting="setting.title.toLowerCase()"
    >
        <div class="flex justify-end">
            <Select
                class="w-32"
                :model-value="current"
                :options="options"
                :aria-labelledby="titleId"
                @update:model-value="choose"
            />
        </div>
    </SettingItem>
</template>
