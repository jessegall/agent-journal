<script setup lang="ts">
import { computed } from "vue";
import FilterButton from "@components/list/FilterButton.vue";
import type { FindingChoiceData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import FindingFilterChoices from "./FindingFilterChoices.vue";

/**
 * One filter of the findings: a button that names what they are narrowed to, and opens the rules or folders to choose
 * from with how many findings each has.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    label: string;
    choices: readonly FindingChoiceData[];
    chosen: readonly string[];
    isWide?: boolean;
}>();

const emit = defineEmits<{
    toggle: [value: string];
    clear: [];
}>();

// ----------[ Computed ]----------

const chosenText = computed(() => {
    if (props.chosen.length === 0) return null;

    return props.chosen
        .map((value) => props.choices.find((choice) => choice.value === value)?.label ?? value)
        .join(", ");
});
</script>

<template>
    <FilterButton
        :label="label"
        :chosen-text="chosenText"
        :clear-label="translate('plugins.frontend.findings.clear')"
        :width="280"
        :is-wide="isWide"
        @clear="emit('clear')"
    >
        <FindingFilterChoices :label="label" :choices="choices" :chosen="chosen" @toggle="emit('toggle', $event)" />
    </FilterButton>
</template>
