<script setup lang="ts">
import { computed } from "vue";
import { chosenAmong } from "@shared/askedActions";
import { useHostedActions } from "@shared/usePageActions";
import LevelMark from "@components/display/LevelMark.vue";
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
const chosen = computed(() => chosenAmong(props.setting.choices));

// ----------[ Methods ]----------

function choose(label: string): void {
    const choice = props.setting.choices.find((candidate) => candidate.label === label);

    if (choice === undefined) return;

    run(choice.action);
}
</script>

<template>
    <SettingLine :label="setting.title" :data-agent-setting="setting.title.toLowerCase()">
        <span class="flex items-center">
            <template v-if="setting.mark">
                <LevelMark :mark="setting.mark" :level="chosen?.level ?? null" />
            </template>
            <QuietSelect
                :label="setting.title"
                :options="options"
                :model-value="chosen?.label ?? ''"
                @update:model-value="choose"
            />
        </span>
    </SettingLine>
</template>
