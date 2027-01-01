<script setup lang="ts">
import SettingsSection from "@components/settings/SettingsSection.vue";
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
    <SettingsSection
        :title="hasHeading ? group.label : null"
        :count="group.count"
        :data-health-group="hasHeading || null"
    >
        <template v-if="updated" #actions>
            <time class="text-small text-text-3 tabular-nums">{{ updated }}</time>
        </template>
        <template v-for="(measure, index) in group.measures" :key="measure.measure">
            <HealthMeasureItem
                :measure="measure"
                :now="now"
                :close-href="health.url()"
                :is-first-led="isFirstLed(index)"
            />
        </template>
    </SettingsSection>
</template>
