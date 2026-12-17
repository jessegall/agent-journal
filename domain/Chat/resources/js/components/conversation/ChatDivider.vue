<script setup lang="ts">
/**
 * A quiet line of a few words between the entries of a chat, such as the time after a pause or where the chat was
 * compacted.
 */

// ----------[ Setup ]----------

defineProps<{
    text: string;
}>();
</script>

<template>
    <p class="self-center text-meta text-text-4 tabular-nums" data-chat-divider>{{ text }}</p>
</template>
