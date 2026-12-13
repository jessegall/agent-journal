<script setup lang="ts">
import Mark from "@components/feedback/Mark.vue";

/**
 * Three marks beside each other.
 */
defineProps<{ tone: string }>();
</script>

<template>
    <Mark tone="good" class="ml-1">Ready</Mark>
    <Mark label="Waiting" />
    <Mark :tone="tone" />
</template>
