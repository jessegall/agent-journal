<script setup lang="ts">
/**
 * The backdrop under a modal dialog, the full scrim or a light one that only sets a panel apart. A click on it asks the
 * dialog to close.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        strength?: "full" | "light" | "none";
    }>(),
    {
        strength: "full",
    },
);

defineEmits<{
    close: [];
}>();
</script>

<template>
    <div
        aria-hidden="true"
        class="absolute inset-0 z-(--z-scrim)"
        :class="{ full: 'bg-scrim', light: 'bg-black/5', none: '' }[strength]"
        data-scrim
        @click="$emit('close')"
    />
</template>
