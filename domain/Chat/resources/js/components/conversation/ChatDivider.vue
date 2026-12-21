<script setup lang="ts">
/**
 * A few quiet words between the entries of a chat, such as the time after a pause.
 */

// ----------[ Setup ]----------

defineProps<{
    text: string;
}>();
</script>

<template>
    <p class="self-center text-meta text-text-4 tabular-nums" data-chat-divider>{{ text }}</p>
</template>
