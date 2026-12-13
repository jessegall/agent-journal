<script setup lang="ts">
import LoadingText from "./partials/LoadingText.vue";

/**
 * Waits for the chosen folder.
 */
defineProps<{ waitingText: string }>();
</script>

<template>
    <LoadingText :text="waitingText" data-folder-waiting />
</template>
