<script setup lang="ts">
/**
 * What a chart shows at the place the pointer is over: a thin line there, and above it the value with when that was.
 */

// ----------[ Setup ]----------

defineProps<{
    position: number;
    value: string;
    time: string;
}>();

const EDGE = { start: 14, end: 86 };
</script>

<template>
    <div class="pointer-events-none absolute inset-0">
        <span class="absolute inset-y-0 w-px bg-text-3" :style="{ left: `${position}%` }" />
        <span
            class="absolute -top-2.5 z-10 -translate-x-1/2 -translate-y-full rounded-control border border-border-2 bg-raised px-1.75 py-0.75 whitespace-nowrap"
            :style="{ left: `${Math.min(EDGE.end, Math.max(EDGE.start, position))}%` }"
            data-chart-tip
        >
            <strong class="mr-1.5 font-semibold text-text">{{ value }}</strong>
            {{ time }}
        </span>
    </div>
</template>
