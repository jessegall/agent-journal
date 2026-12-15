<script setup lang="ts">
import SwitchCase from "@components/tabs/SwitchCase.vue";
import { clockTime, duration } from "@shared/format";
import type { RequestLogEntryResource } from "@/generated/types/core";

/**
 * One cell of the request log: the time, the method and path, the status or the time taken of a request.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    column: string;
    entry: RequestLogEntryResource;
}>();

const FAILED_STATUS = 400;

// ----------[ Methods ]----------

function statusClass(): string {
    return props.entry.status >= FAILED_STATUS ? "text-danger" : "text-text-2";
}
</script>

<template>
    <SwitchCase :value="column">
        <template #time>
            <span class="text-text-3">{{ clockTime(entry.createdAt) }}</span>
        </template>
        <template #request>
            <span class="font-mono text-small">
                <span class="text-text-3">{{ entry.method }}</span>
                {{ entry.path }}
            </span>
        </template>
        <template #status>
            <span :class="statusClass()">{{ entry.status }}</span>
        </template>
        <template #duration>
            <span class="text-text-2">{{ duration(entry.durationMs) }}</span>
        </template>
    </SwitchCase>
</template>
