<script setup lang="ts">
/**
 * The backdrop under a modal dialog, the full scrim or a light one that only sets a panel apart. A click on it asks the
 * dialog to close.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        strength?: "full" | "light";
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
        :class="strength === 'full' ? 'bg-scrim' : 'bg-black/5'"
        data-scrim
        @click="$emit('close')"
    />
</template>
