<script setup lang="ts">
import CaptionBar from "@components/layout/CaptionBar.vue";

/**
 * A line above the script editor that says something about the script, with its buttons after it.
 */

// ----------[ Setup ]----------

defineProps<{
    text: string;
}>();
</script>

<template>
    <CaptionBar :caption="text" edge="top" role="status">
        <slot />
    </CaptionBar>
</template>
