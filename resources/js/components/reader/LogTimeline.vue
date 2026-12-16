<script setup lang="ts">
import { computed, ref } from "vue";
import Checkbox from "@components/form/Checkbox.vue";
import TitledSection from "@components/display/TitledSection.vue";
import LogTimelineEntry from "@components/reader/LogTimelineEntry.vue";
import type { TimelineData, TimelineDayData } from "@/generated/types/core";

/**
 * A log grouped by day, each line with its time, writer and Important mark, and a filter that shows the important
 * lines only. An empty log says so in one line.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    timeline: TimelineData;
}>();

// ----------[ State ]----------

const isImportantOnly = ref(false);

// ----------[ Computed ]----------

const count = computed(() => props.timeline.days.reduce((total, day) => total + day.entries.length, 0));
const shownDays = computed(() => props.timeline.days.map(shownDayOf).filter((day) => day.entries.length > 0));

// ----------[ Methods ]----------

function shownDayOf(day: TimelineDayData): TimelineDayData {
    if (!isImportantOnly.value) return day;

    return { ...day, entries: day.entries.filter((entry) => entry.isImportant) };
}
</script>

<template>
    <TitledSection :title="timeline.title" :level="3" :count="count" compact is-inset data-log-timeline>
        <template #aside>
            <label class="inline-flex items-center gap-1.5 text-small text-text-2">
                <Checkbox v-model="isImportantOnly" data-important-only />
                {{ timeline.importantOnlyLabel }}
            </label>
        </template>
        <template v-if="count === 0">
            <p class="border-t border-line px-6 py-2.5 text-body text-text-3">{{ timeline.emptyText }}</p>
        </template>
        <template v-for="day in shownDays" :key="day.label">
            <p class="px-6 pt-3 pb-1.25 text-small font-medium text-text-3" data-timeline-day>{{ day.label }}</p>
            <template v-for="(entry, index) in day.entries" :key="index">
                <LogTimelineEntry :entry="entry" :important-label="timeline.importantLabel" />
            </template>
        </template>
    </TitledSection>
</template>
