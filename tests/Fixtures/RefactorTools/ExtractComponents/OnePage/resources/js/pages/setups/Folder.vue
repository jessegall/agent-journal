<script setup lang="ts">
import Spinner from "@components/feedback/Spinner.vue";

/**
 * Waits for the chosen folder.
 */
defineProps<{ waitingText: string }>();
</script>

<template>
    <p class="flex items-center gap-2 text-small text-text-3" data-folder-waiting><Spinner />{{ waitingText }}</p>
</template>
