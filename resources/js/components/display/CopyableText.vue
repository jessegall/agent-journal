<script setup lang="ts">
import CopyButton from "@components/button/CopyButton.vue";

/**
 * A short text to use elsewhere, such as a line to run, with Copy beside it.
 */

// ----------[ Setup ]----------

defineProps<{
    text: string;
}>();
</script>

<template>
    <span class="inline-flex max-w-full items-center gap-2" data-copyable-text>
        <code class="min-w-0 font-mono text-small wrap-anywhere text-text" v-text="text" />
        <CopyButton :text="text" />
    </span>
</template>
