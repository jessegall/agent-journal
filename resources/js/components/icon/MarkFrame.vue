<script setup lang="ts">
/**
 * The small rounded square a mark stands in beside a name; a dashed one stands for something still to add.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        isDashed?: boolean;
    }>(),
    {
        isDashed: false,
    },
);
</script>

<template>
    <span
        aria-hidden="true"
        class="inline-flex size-4 shrink-0 items-center justify-center rounded-badge border border-border-2"
        :class="{ 'border-dashed': isDashed }"
        data-mark-frame
    >
        <slot />
    </span>
</template>
