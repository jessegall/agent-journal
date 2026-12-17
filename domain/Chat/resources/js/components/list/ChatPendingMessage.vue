<script setup lang="ts">
/**
 * Your message on its way, drawn as your own message rising into place, until the chat holds it and draws it in its place.
 */

// ----------[ Setup ]----------

defineProps<{
    text: string;
}>();
</script>

<template>
    <article
        class="chat-message-land max-w-[78%] self-end rounded-[10px_10px_4px_10px] bg-bubble px-3 py-2"
        data-chat-pending-message
    >
        <p class="text-body whitespace-pre-wrap text-text [overflow-wrap:anywhere]" v-text="text" />
    </article>
</template>
