<script setup lang="ts">
import { computed } from "vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import type { ReaderStateData } from "@/generated/types/core";

/**
 * The line under a record's title: its state as a badge and up to two short facts, such as who works on it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    state?: ReaderStateData;
    facts: readonly string[];
}>();

const SHOWN_FACT_COUNT = 2;

// ----------[ Computed ]----------

const shownFacts = computed(() => props.facts.slice(0, SHOWN_FACT_COUNT));
</script>

<template>
    <p class="flex flex-wrap items-center gap-x-3.5 gap-y-1 text-field text-text-3" data-reader-state>
        <template v-if="state">
            <StateBadge v-bind="state" />
        </template>
        <template v-for="fact in shownFacts" :key="fact">
            <span>{{ fact }}</span>
        </template>
    </p>
</template>
