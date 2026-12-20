<script setup lang="ts">
/**
 * A line over the bottom of a page about what you are doing there, with the ways on at its end.
 */

// ----------[ Setup ]----------

defineProps<{
    text: string;
}>();
</script>

<template>
    <div
        role="status"
        class="absolute inset-x-4 bottom-4 z-(--z-strip) mx-auto flex w-fit max-w-full flex-wrap items-center gap-3 rounded-card border border-border-2 bg-raised py-2 pr-2 pl-3.5 text-field text-text shadow-pop"
        data-floating-notice
    >
        <span>{{ text }}</span>
        <slot />
    </div>
</template>
