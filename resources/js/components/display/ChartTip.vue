<script setup lang="ts">
import { computed } from "vue";

/**
 * What a chart shows at the place the pointer is over: a thin line there, and above it the value with when that was. On
 * the axis it names the place below the line instead.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    position: number;
    time: string;
    value?: string;
    isOnAxis?: boolean;
    isBare?: boolean;
    isActive?: boolean;
}>();

const EDGE = { start: 14, end: 86 };
const LETTER_HALF = 3.6;
const PADDING = 8;
const WIDEST_HALF = 90;

// ----------[ Computed ]----------

const axisLeft = computed(() => {
    const half = Math.min(WIDEST_HALF, props.time.length * LETTER_HALF + PADDING);

    return `clamp(${half}px, ${props.position}%, 100% - ${half}px)`;
});
</script>

<template>
    <div class="pointer-events-none absolute inset-0">
        <template v-if="!isBare">
            <span
                class="absolute top-0 w-px"
                :class="[isOnAxis ? 'bottom-5.5' : 'bottom-0', isOnAxis && !isActive ? 'bg-border-3' : 'bg-text-3']"
                :style="{ left: `${position}%` }"
                data-chart-line
            />
        </template>
        <template v-if="isOnAxis">
            <span
                class="absolute bottom-0 z-10 max-w-45 -translate-x-1/2 truncate rounded-control border border-border-2 bg-raised px-1.75 py-0.5 leading-3.5 font-semibold whitespace-nowrap text-text"
                :style="{ left: axisLeft }"
                data-chart-tip
            >
                {{ time }}
            </span>
        </template>
        <template v-else>
            <span
                class="absolute -top-2.5 z-10 -translate-x-1/2 -translate-y-full rounded-control border border-border-2 bg-raised px-1.75 py-0.75 whitespace-nowrap"
                :style="{ left: `${Math.min(EDGE.end, Math.max(EDGE.start, position))}%` }"
                data-chart-tip
            >
                <strong class="mr-1.5 font-semibold text-text">{{ value }}</strong>
                {{ time }}
            </span>
        </template>
    </div>
</template>
