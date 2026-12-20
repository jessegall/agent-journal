<script setup lang="ts">
import ChatBubble from "../display/ChatBubble.vue";

/**
 * Your message on its way, drawn as your own message rising into place, until the chat holds it and draws it in its place. The
 * first message of a chat has no page to glide along with, so it rises by itself.
 */

// ----------[ Setup ]----------

defineProps<{
    text: string;
    isFirst: boolean;
}>();
</script>

<template>
    <div class="flex max-w-[78%] flex-col items-end self-end">
        <ChatBubble is-own :class="isFirst ? 'chat-message-rise' : 'chat-message-land'" data-chat-pending-message>
            <p class="text-body whitespace-pre-wrap text-text [overflow-wrap:anywhere]" v-text="text" />
        </ChatBubble>
    </div>
</template>

<style>
.chat-message-rise {
    animation: chat-message-rise 420ms cubic-bezier(0.22, 0.7, 0.3, 1);
}

@keyframes chat-message-rise {
    from {
        opacity: 0;
        transform: translateY(60vh);
    }
}

@media (prefers-reduced-motion: reduce) {
    .chat-message-rise {
        animation: none;
    }
}
</style>
