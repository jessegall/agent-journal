<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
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
        <p class="flex flex-wrap items-center gap-x-1.5 text-small text-text-3">
            <span class="font-medium text-text-2">{{ entry.writer }}</span>
            <span class="tabular-nums">{{ clockTime(entry.writtenAt) }}</span>
            <template v-if="entry.isImportant">
                <span class="flex items-center gap-1 text-tone-warn">
                    <Icon name="flag" :size="12" />
                    {{ importantLabel }}
                </span>
            </template>
        </p>
        <p class="whitespace-pre-wrap text-text [overflow-wrap:anywhere]" v-text="entry.text" />
    </li>
</template>
