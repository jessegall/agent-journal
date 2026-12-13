<script setup lang="ts">
import LoadingText from "./partials/LoadingText.vue";

/**
 * Waits for a repository to be copied, and says how far it is.
 */
defineProps<{ isCopied: boolean; done: number }>();
</script>

<template>
    <template v-if="!isCopied">
        <div class="space-y-2">
            <LoadingText class="py-1" text='Copying the "main" branch' />
            <progress :value="done" max="100" />
        </div>
    </template>
</template>
