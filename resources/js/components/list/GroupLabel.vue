<script setup lang="ts">
/**
 * The quiet name above a group of items. In a menu it has the room of the items below it; elsewhere its owner places it.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        place?: "section" | "menu" | "graph";
    }>(),
    {
        place: "section",
    },
);
</script>

<template>
    <div class="text-small text-text-3" :class="{ 'mx-2 mt-2 mb-1': place === 'menu' }">
        <slot />
    </div>
</template>
