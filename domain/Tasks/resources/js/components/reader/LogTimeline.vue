<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import Checkbox from "@components/form/Checkbox.vue";
import TitledSection from "@components/display/TitledSection.vue";
import LogTimelineEntry from "./LogTimelineEntry.vue";
import { dayName } from "@shared/format";
import type { TimelineData, TimelineEntryData } from "@generated/types/tasks";

/**
 * A log grouped by the days of the viewer, each line with its time, writer and Important mark, and a filter that shows the important
 * lines only. An empty log says so in one line.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    timeline: TimelineData;
}>();

// ----------[ Computed ]----------

const days = computed(() => Map.groupBy(props.timeline.entries, dayOf));

const isImportantOnly = computed({
    get: () => props.timeline.isImportantOnly,
    set: (isOn) => show({ important: isOn ? "1" : undefined, lines: undefined }),
});

// ----------[ Methods ]----------

function dayOf(entry: TimelineEntryData): string {
    return dayName(entry.writtenAt, new Date());
}

function showMore(): void {
    show({ lines: props.timeline.nextLineCount ?? undefined });
}

function show(view: { important?: string; lines?: number }): void {
    router.reload({ only: ["timeline"], data: view, preserveErrors: true });
}
</script>

<template>
    <TitledSection :title="timeline.title" :level="3" :count="timeline.count" compact is-inset data-log-timeline>
        <template v-if="timeline.hasImportant || timeline.isImportantOnly" #aside>
            <label class="inline-flex items-center gap-1.5 text-small text-text-2">
                <Checkbox v-model="isImportantOnly" data-important-only />
                {{ timeline.importantOnlyLabel }}
            </label>
        </template>
        <template v-if="timeline.entries.length === 0">
            <p class="border-t border-line px-6 py-2.5 text-body text-text-3">{{ timeline.emptyText }}</p>
        </template>
        <template v-for="[day, entries] in days" :key="day">
            <p class="px-6 pt-3 pb-1.25 text-small font-medium text-text-3" data-timeline-day>{{ day }}</p>
            <ol class="m-0 list-none px-6 pt-1">
                <LogTimelineEntry
                    v-for="(entry, index) in entries"
                    :key="index"
                    :entry="entry"
                    :important-label="timeline.importantLabel"
                />
            </ol>
        </template>
        <template v-if="timeline.nextLineCount">
            <div class="px-6 pt-2">
                <GhostButton size="small" data-more-lines @click="showMore">
                    {{ timeline.moreLabel }}
                </GhostButton>
            </div>
        </template>
    </TitledSection>
</template>
