<script setup lang="ts">
/**
 * The text of a note.
 */
defineProps<{ text: string }>();
</script>

<template>
    <p class="whitespace-pre-wrap">{{ text }}</p>
    <p class="whitespace-pre-wrap" v-text="text" />
    <p class="truncate">{{ text }}</p>
</template>
