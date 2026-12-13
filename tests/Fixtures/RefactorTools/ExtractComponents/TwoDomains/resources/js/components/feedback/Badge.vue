<script setup lang="ts">
/**
 * A small mark in a colour.
 */
defineProps<{ tone: "good" | "bad"; size?: "sm" | "md" }>();
</script>

<template>
    <i :class="tone === 'good' ? 'bg-tone-good' : 'bg-danger'" :data-size="size" />
</template>
