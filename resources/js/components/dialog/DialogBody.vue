<script setup lang="ts">
import type { BodyHeight } from "@components/dialog/dialogSizes";

/**
 * The room between the header and the footer of a dialog, where the content scrolls by itself. It is as high as its
 * content, or has one height that never changes, for what is read or has steps. It has no padding: the content brings its
 * own.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        height?: BodyHeight;
    }>(),
    {
        height: "hug",
    },
);

const HEIGHTS: Record<BodyHeight, string> = {
    hug: "",
    short: "h-42",
    middle: "h-80",
    tall: "h-105",
    window: "h-dvh",
};
</script>

<template>
    <div class="min-h-0 overflow-y-auto [scrollbar-gutter:stable]" :class="HEIGHTS[height]" data-dialog-body>
        <slot />
    </div>
</template>
