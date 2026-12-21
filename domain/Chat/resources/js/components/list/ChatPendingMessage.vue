<script setup lang="ts">
import ChatDivider from "../conversation/ChatDivider.vue";
import MessageReplyLine from "../conversation/MessageReplyLine.vue";
import ChatBubble from "../display/ChatBubble.vue";
import WrittenText from "../display/WrittenText.vue";
import SentFiles from "./SentFiles.vue";
import type { ChatReplyData } from "@generated/types/chat";

/**
 * Your message on its way, drawn as your own message rising into place, until the chat holds it and draws it in its place. The
 * first message of a chat has no page to glide along with, so it rises by itself.
 */

// ----------[ Setup ]----------

defineProps<{
    text: string;
    files: File[];
    replyTo: ChatReplyData | null;
    timeLine: string | null;
    isFirst: boolean;
}>();
</script>

<template>
    <template v-if="timeLine">
        <ChatDivider class="mb-6" :text="timeLine" data-chat-time-line />
    </template>
    <div class="mb-9 flex flex-col" data-turn-pending>
        <div class="flex max-w-[78%] flex-col items-end self-end">
            <ChatBubble
                is-own
                class="flex flex-col gap-0.5"
                :class="isFirst ? 'chat-message-rise' : 'chat-message-land'"
                data-chat-pending-message
            >
                <template v-if="replyTo">
                    <MessageReplyLine :message="replyTo" />
                </template>
                <template v-if="files.length > 0">
                    <SentFiles :files="files" :class="{ 'mb-0': !text }" />
                </template>
                <template v-if="text">
                    <p class="text-body whitespace-pre-wrap text-text [overflow-wrap:anywhere]">
                        <WrittenText :text="text" />
                    </p>
                </template>
            </ChatBubble>
        </div>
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
