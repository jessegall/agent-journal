<script setup lang="ts">
/**
 * A thin bar along the top or the bottom of a panel with a caption and its small actions, such as Copy or Run again.
 */

// ----------[ Setup ]----------

defineProps<{
    caption: string;
    edge: "top" | "bottom";
}>();
</script>

<template>
    <header
        class="flex flex-none items-center gap-2 border-line px-3 py-1.5 text-badge text-text-3"
        :class="edge === 'top' ? 'border-b' : 'border-t'"
        data-caption-bar
    >
        <span class="min-w-0 flex-1" data-caption>{{ caption }}</span>
        <slot />
    </header>
</template>
