<script setup lang="ts">
import { computed } from "vue";

/**
 * A thin share bar from 0 to its maximum (100 unless given): a meter with its value, maximum and a label such as 72%
 * used, read aloud with its unit. A meter can use a fixed width, fit its container, or grow up to 220 px.
 */
const props = withDefaults(
    defineProps<{
        value: number;
        max?: number;
        unit?: string;
        size?: "sm" | "md" | "lg";
        width?: number | "full";
        fluid?: boolean;
        label: string;
        valueText?: string;
        progress?: boolean;
        tone?: "brand" | "progress" | "warn" | "danger";
    }>(),
    { max: 100, unit: undefined, size: "sm", width: 56, fluid: false },
);

const reading = computed(() => Math.min(props.max, Math.max(0, props.value)));
const share = computed(() => (props.max === 0 ? 0 : (reading.value / props.max) * 100));
const spoken = computed(() =>
    props.valueText ?? (props.unit === undefined ? undefined : `${reading.value} of ${props.max} ${props.unit}`),
);
const widthStyle = computed(() => {
    if (props.fluid) return undefined;

    return { width: props.width === "full" ? "100%" : `${props.width}px` };
});
const defaultTone = computed(() => (props.progress ? "progress" : "brand"));
const fillTone = computed(() => props.tone ?? defaultTone.value);
</script>

<template>
    <span
        :role="progress ? 'progressbar' : 'meter'"
        :aria-valuenow="reading"
        aria-valuemin="0"
        :aria-valuemax="max"
        :aria-valuetext="spoken"
        :aria-label="label"
        class="inline-block overflow-hidden"
        :class="[
            fluid ? 'w-full max-w-55 min-w-0' : 'shrink-0',
            progress ? 'bg-bar-track' : 'bg-sel in-aria-selected:bg-border-3 in-data-selected:bg-border-3',
            {
                'h-1 rounded-xs': size === 'sm',
                'h-1.25 rounded-[3px]': size === 'md',
                'h-1.5 rounded-[3px]': size === 'lg',
            },
        ]"
        :style="widthStyle"
    >
        <span class="block h-full" :class="{ brand: 'bg-brand', progress: 'bg-progress', warn: 'bg-tone-warn', danger: 'bg-danger' }[fillTone]" :style="{ width: `${share}%` }" />
    </span>
</template>
