<script setup lang="ts">
/**
 * Grey bars that stand where text is still being read: a short heading bar, then lines of a page.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
}>();

const LINE_WIDTHS = ["w-full", "w-9/10", "w-3/4", "w-17/20"];
</script>

<template>
    <div class="flex flex-col gap-2.5 p-5" role="status" :aria-label="label" data-skeleton-lines>
        <span class="h-3.5 w-11/20 animate-pulse rounded-xs bg-skel" />
        <template v-for="(width, index) in LINE_WIDTHS" :key="index">
            <span class="h-2.5 animate-pulse rounded-xs bg-skel" :class="width" />
        </template>
    </div>
</template>
