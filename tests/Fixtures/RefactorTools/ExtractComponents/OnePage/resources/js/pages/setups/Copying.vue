<script setup lang="ts">
import Spinner from "@components/feedback/Spinner.vue";

/**
 * Waits for a repository to be copied, and says how far it is.
 */
defineProps<{ isCopied: boolean; done: number }>();
</script>

<template>
    <template v-if="!isCopied">
        <div class="space-y-2">
            <p class="flex items-center gap-2 py-1 text-small text-text-3">
                <Spinner />Copying the "main" branch
            </p>
            <progress :value="done" max="100" />
        </div>
    </template>
</template>
