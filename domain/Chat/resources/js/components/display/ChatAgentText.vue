<script setup lang="ts">
/**
 * What the agent is writing under the last message: its reply so far, as words on the page, or what it thinks in one
 * quiet line with a light passing over it.
 */

// ----------[ Setup ]----------

defineProps<{
    thought: string;
    reply: string;
}>();
</script>

<template>
    <template v-if="reply">
        <p class="text-body whitespace-pre-wrap text-text [overflow-wrap:anywhere]" data-chat-reply v-text="reply" />
    </template>
    <template v-else-if="thought">
        <p class="text-shimmer truncate text-body" role="status" data-chat-thought v-text="thought" />
    </template>
</template>
