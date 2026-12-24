<script setup lang="ts">
import { computed } from "vue";
import type { ReaderMark } from "@/generated/types/core";

/**
 * How high a value stands, drawn small: a priority as one to three chevrons, the highest one on a filled square, and a
 * complexity as five rising bars, all pale while nobody said.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    mark: ReaderMark;
    level: number | null;
    isLarge?: boolean;
}>();

const CHEVRONS = [
    { from: 0, path: "M4.5 13 8 10.75 11.5 13" },
    { from: 20, path: "M4.5 9.25 8 7l3.5 2.25" },
    { from: 30, path: "M4.5 5.5 8 3.25l3.5 2.25" },
];

const HIGH = 30;
const HIGHEST = 40;
const BARS = [1, 2, 3, 4, 5];

// ----------[ Computed ]----------

const priorityLook = computed(() => {
    const level = props.level ?? 0;

    if (level >= HIGHEST) return "bg-brand text-on-brand";

    return level >= HIGH ? "text-text" : "text-text-3";
});
</script>

<template>
    <template v-if="mark === 'priority'">
        <span
            class="inline-grid flex-none place-items-center rounded-[4px]"
            :class="[isLarge ? 'size-4.5' : 'size-4', priorityLook]"
            :data-level-mark="level"
        >
            <svg
                viewBox="0 0 16 16"
                :class="isLarge ? 'size-4' : 'size-3.5'"
                fill="none"
                stroke="currentColor"
                stroke-width="1.7"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
            >
                <template v-for="chevron in CHEVRONS" :key="chevron.from">
                    <path :d="chevron.path" :opacity="(level ?? 0) >= chevron.from ? 1 : 0.25" />
                </template>
            </svg>
        </span>
    </template>
    <template v-else>
        <svg
            viewBox="0 0 16 16"
            class="flex-none"
            :class="isLarge ? 'size-4.5' : 'size-3.75'"
            aria-hidden="true"
            :data-level-mark="level"
        >
            <template v-for="bar in BARS" :key="bar">
                <rect
                    :x="1.6 + (bar - 1) * 2.7"
                    :y="12 - bar * 2"
                    width="1.8"
                    :height="1 + bar * 2"
                    rx="0.6"
                    :class="bar <= (level ?? 0) ? 'fill-text-2' : 'fill-border-2 dark:fill-border-3'"
                />
            </template>
        </svg>
    </template>
</template>
