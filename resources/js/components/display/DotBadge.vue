<script setup lang="ts">
import type { BadgeColour } from "@/generated/types/core";

/**
 * A very small word in a thin frame, with a dot in front in its colour.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
    colour: BadgeColour;
}>();

const DOTS: Record<BadgeColour, string> = {
    lime: "bg-badge-lime",
    pink: "bg-badge-pink",
    yellow: "bg-badge-yellow",
    teal: "bg-badge-teal",
    green: "bg-badge-green",
    orange: "bg-badge-orange",
    violet: "bg-badge-violet",
};
</script>

<template>
    <span
        class="inline-flex h-4 min-w-0 items-center gap-1 rounded-full border border-border-3 px-1.5 text-[10px] text-text-4"
        data-dot-badge
    >
        <span class="size-[5px] flex-none rounded-full" :class="DOTS[colour]" :data-dot="colour" aria-hidden="true" />
        <span class="truncate">{{ label }}</span>
    </span>
</template>
