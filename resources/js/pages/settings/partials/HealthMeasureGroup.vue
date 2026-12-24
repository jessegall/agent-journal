<script setup lang="ts">
import { health } from "@/routes/settings";
import HealthMeasureItem from "./HealthMeasureItem.vue";
import type { HealthMeasureGroupData } from "@/generated/types/core";

/**
 * The measures of the journal's health in one state, each with those of the same alert below it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    group: HealthMeasureGroupData;
    hasHeading: boolean;
    updated: string | null;
    now: Date;
}>();

// ----------[ Methods ]----------

function isFirstLed(index: number): boolean {
    return props.group.measures[index - 1]?.isLed !== true;
}
</script>

<template>
    <template v-if="hasHeading">
        <h3
            class="flex h-8 items-center gap-1.75 border-b border-line px-8 pt-1 text-small text-text-3 max-[760px]:px-4"
            data-health-group
        >
            {{ group.label }}
            <span class="flex-1 text-text-4">{{ group.count }}</span>
            <template v-if="updated">
                <time class="font-normal tabular-nums">{{ updated }}</time>
            </template>
        </h3>
    </template>
    <template v-for="(measure, index) in group.measures" :key="measure.measure">
        <HealthMeasureItem :measure="measure" :now="now" :close-href="health.url()" :is-first-led="isFirstLed(index)" />
    </template>
</template>
