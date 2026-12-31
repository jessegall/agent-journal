<script setup lang="ts">
import { computed } from "vue";
import { fillOf, shapeOf } from "./chartLooks";

/**
 * The mark of a name, in the colour around it: a shape on a line, or a filled square for columns and shares. A ringed
 * one keeps clear of the lines behind it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    series: number;
    isSwatch?: boolean;
    isRinged?: boolean;
}>();

const LOOKS = {
    circle: { mark: "inset-0 rounded-full bg-current", ring: "-inset-0.5 rounded-full" },
    square: { mark: "inset-px rounded-[1px] bg-current", ring: "-inset-px rounded-xs" },
    triangle: {
        mark: "inset-0 bg-current [clip-path:polygon(50%_4%,100%_94%,0_94%)]",
        ring: "-inset-x-[3px] -top-[3px] -bottom-[1.5px] [clip-path:polygon(50%_4%,100%_100%,0_100%)]",
    },
    diamond: { mark: "inset-px rotate-45 rounded-[1px] bg-current", ring: "-inset-px rotate-45 rounded-[1px]" },
    ring: {
        mark: "inset-0 rounded-full [background:radial-gradient(circle,var(--bg-2)_28%,currentColor_34%)]",
        ring: "-inset-0.5 rounded-full",
    },
};

// ----------[ Computed ]----------

const look = computed(() => LOOKS[shapeOf(props.series)]);
</script>

<template>
    <template v-if="isSwatch">
        <i class="block size-2.5 flex-none rounded-xs" :class="fillOf(series)" aria-hidden="true" data-chart-mark />
    </template>
    <template v-else>
        <i class="relative block size-2 flex-none" aria-hidden="true" :data-chart-mark="shapeOf(series)">
            <template v-if="isRinged"><span class="absolute bg-bg-2" :class="look.ring" /></template>
            <span class="absolute" :class="look.mark" />
        </i>
    </template>
</template>
