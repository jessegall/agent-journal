<script setup lang="ts">
/**
 * A panel beside a page's own content, such as its child pages: a raised column with a line on its left, named for screen readers, that asks its owner to close it on Escape.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
}>();

const emit = defineEmits<{
    close: [];
}>();
</script>

<template>
    <section
        class="flex min-w-0 flex-1 flex-col border-l border-border bg-raised"
        :aria-label="label"
        data-beside-panel
        @keydown.esc.stop="emit('close')"
    >
        <slot />
    </section>
</template>
