<script setup lang="ts">
import { clockTime } from "@shared/format";
import type { ServiceLogData, LogLineData } from "@generated/types/core";

/**
 * The lines of a service log, each with its time and its text.
 */

// ----------[ Setup ]----------

defineProps<{
    serviceLog: ServiceLogData;
}>();

// ----------[ Methods ]----------

function timeOf(line: LogLineData): string {
    return line.time === null ? "" : clockTime(line.time);
}
</script>

<template>
    <div class="py-2">
        <template v-for="(line, index) in serviceLog.lines" :key="index">
            <div class="flex w-max gap-2.5 px-3.5">
                <span class="w-16 flex-none text-term-dim tabular-nums">{{ timeOf(line) }}</span>
                <span class="whitespace-pre text-term-out" v-text="line.text"></span>
            </div>
        </template>
    </div>
</template>
