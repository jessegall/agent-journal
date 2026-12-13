<script setup lang="ts">
/**
 * A column in the middle of the room its parent leaves.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        element?: "div" | "main";
    }>(),
    {
        element: "div",
    },
);
</script>

<template>
    <component :is="element" class="flex min-h-0 flex-1 flex-col items-center justify-center gap-3"><slot /></component>
</template>
