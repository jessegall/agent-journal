<script setup lang="ts">
import { computed } from "vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import { chosenAmong } from "@shared/askedActions";
import { useHostedActions } from "@shared/usePageActions";
import type { ReaderChoiceData } from "@generated/types/core";

/**
 * What agents may do with an account, as a few words of which one is chosen; one press saves another, which shows at once.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    label: string;
    choices: ReaderChoiceData[];
    fills?: boolean;
}>();

// ----------[ Composables ]----------

const { choose } = useHostedActions();

// ----------[ Computed ]----------

const items = computed(() => props.choices.map((choice) => ({ value: choice.label, label: choice.label })));

const chosen = computed({
    get: () => chosenAmong(props.choices)?.label ?? "",
    set: (label) => {
        const choice = props.choices.find((candidate) => candidate.label === label);

        if (choice && !choice.isCurrent) choose(choice.action);
    },
});
</script>

<template>
    <SegmentedControl v-model="chosen" :label="label" :items="items" :fills="fills" data-access-control />
</template>
