<script setup lang="ts">
import { computed } from "vue";
import { translate } from "@shared/translate";
import type { ProcessProgressData } from "@/generated/types/core";

/**
 * How far a running process is: a small bar with the percentage, and before it a few words such as its running time. A
 * next step has a part of the bar for itself, so the bar never seems to go back; the parts that are done turn grey. The
 * words leave a narrow card, unless the bar is shown whole.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    progress: ProcessProgressData;
    note: string;
    isWhole?: boolean;
}>();

const PARTS_LIMIT = 4;
const LABEL = translate("core.frontend.process.progress");

// ----------[ Computed ]----------

const doneParts = computed(() => Math.min(props.progress.step, PARTS_LIMIT) - 1);
</script>

<template>
    <span class="inline-flex shrink-0 items-center gap-2 text-small tabular-nums" data-process-progress>
        <template v-if="note || $slots.default">
            <span class="text-text-3" :class="{ '@max-[480px]:hidden': !isWhole }" data-process-progress-note>
                {{ note }}
                <slot />
            </span>
        </template>
        <span
            class="flex h-1 w-[72px] flex-none gap-0.5 @max-[480px]:w-12"
            role="progressbar"
            :aria-label="LABEL"
            :aria-valuenow="progress.percentage"
            aria-valuemin="0"
            aria-valuemax="100"
        >
            <template v-for="part in doneParts" :key="part">
                <span class="h-full flex-1 rounded-full bg-text-3" data-process-progress-done />
            </template>
            <span class="h-full flex-1 overflow-hidden rounded-full bg-bar-track">
                <span
                    class="block h-full rounded-full bg-tone-work transition-[width] duration-(--duration-pop) ease-journal motion-reduce:transition-none"
                    :style="{ width: `${progress.percentage}%` }"
                    data-process-progress-bar
                />
            </span>
        </span>
        <span class="min-w-[29px] text-right text-tone-work">{{ progress.percentage }}%</span>
    </span>
</template>
