<script setup lang="ts">
/**
 * The column that opens beside a page and leaves the page in view; where there is no room for both it lies over the page. Escape asks
 * its owner to close it.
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
        class="flex min-w-0 flex-1 flex-col border-l border-border bg-bg @max-3xl/beside:absolute @max-3xl/beside:inset-y-0 @max-3xl/beside:right-0 @max-3xl/beside:z-(--z-strip) @max-3xl/beside:w-115 @max-3xl/beside:max-w-full @max-3xl/beside:shadow-pop @max-xl/beside:w-full"
        :aria-label="label"
        data-beside-panel
        @keydown.esc.stop="emit('close')"
    >
        <slot />
    </section>
</template>
