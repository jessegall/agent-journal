<script setup lang="ts">
import LogLineBody from "@components/list/LogLineBody.vue";
import { clockTime } from "@shared/format";
import type { TimelineEntryData } from "@generated/types/tasks";

/**
 * One line of a log on the line down the log: by whom and when it was written, the Important mark when it is important,
 * and its text.
 */

// ----------[ Setup ]----------

defineProps<{
    entry: TimelineEntryData;
    importantLabel: string;
}>();
</script>

<template>
    <li class="group/entry relative pb-4 pl-5 text-body last:pb-2" data-timeline-entry>
        <span class="absolute top-4 bottom-0 left-[3px] w-px bg-line group-last/entry:hidden" aria-hidden="true" />
        <span
            class="absolute top-1.5 left-0 size-1.75 rounded-full"
            :class="entry.isImportant ? 'bg-tone-warn' : 'bg-border-3'"
            aria-hidden="true"
        />
        <LogLineBody :text="entry.text" :important="entry.isImportant" :important-label="importantLabel">
            <span class="font-medium text-text-2">{{ entry.writer }}</span>
            <span class="tabular-nums">{{ clockTime(entry.writtenAt) }}</span>
        </LogLineBody>
    </li>
</template>
