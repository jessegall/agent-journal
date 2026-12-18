<script setup lang="ts">
import { clockTime } from "@shared/format";
import type { ServiceLogData, LogLineData } from "@generated/types/core";

/**
 * The lines of a service log, each with its time and its text; the times stay at the left while long lines scroll sideways.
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
    <div class="bg-inherit py-2">
        <template v-for="(line, index) in serviceLog.lines" :key="index">
            <div class="flex w-max min-w-full bg-inherit">
                <span
                    class="sticky left-0 w-[5.5rem] flex-none bg-inherit pr-2.5 pl-3.5 text-term-dim tabular-nums"
                    data-log-line-time
                >
                    {{ timeOf(line) }}
                </span>
                <span class="pr-3.5 whitespace-pre text-term-out" v-text="line.text"></span>
            </div>
        </template>
    </div>
</template>
