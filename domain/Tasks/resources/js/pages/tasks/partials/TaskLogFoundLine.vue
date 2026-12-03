<script setup lang="ts">
import MetaLine from "@library/MetaLine";
/**
 * The log line a search opened the Logs tab at, marked apart above the entries: its run and line, then its text.
 */
import type { TaskStreamEntryData } from "@generated/types/tasks";

defineProps<{ run: string; entry: TaskStreamEntryData }>();
</script>

<template>
    <section aria-label="Log line found by search" class="flex flex-col gap-0.5 border-l-2 border-brand pl-2">
        <MetaLine>
            <span>Found by search</span>
            <span class="tabular-nums">{{ run }}</span>
        </MetaLine>
        <p class="text-body whitespace-pre-wrap text-text-2 [overflow-wrap:anywhere]" v-text="entry.text" />
    </section>
</template>
