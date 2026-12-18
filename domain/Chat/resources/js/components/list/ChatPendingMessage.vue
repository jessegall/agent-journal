<script setup lang="ts">
import ChatBubble from "../display/ChatBubble.vue";

/**
 * Your message on its way, drawn as your own message rising into place, until the chat holds it and draws it in its place.
 */

// ----------[ Setup ]----------

defineProps<{
    text: string;
}>();
</script>

<template>
    <ChatBubble side="right" color="primary" class="chat-message-land max-w-[78%]" data-chat-pending-message>
        <p class="text-body whitespace-pre-wrap text-text [overflow-wrap:anywhere]" v-text="text" />
    </ChatBubble>
</template>
