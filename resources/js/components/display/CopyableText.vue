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
    <span class="inline-flex items-center gap-2" data-copyable-text>
        <code class="font-mono text-small text-text" v-text="text" />
        <CopyButton :text="text" />
    </span>
</template>
