<script setup lang="ts">
import { useLiveConnection } from "@/composables/useLiveConnection";

/**
 * The frame a setup's steps share outside the app shell: it holds the tab's live connection across the steps, so a step
 * that waits on something is told when it happens.
 */
useLiveConnection();
</script>

<template>
    <slot />
</template>
