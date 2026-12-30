<script setup lang="ts">
import { computed } from "vue";
import { translate } from "@shared/translate";
import ChatDivider from "../conversation/ChatDivider.vue";
import ChatBubble from "../display/ChatBubble.vue";
import ChatMessageBody from "./ChatMessageBody.vue";
import type { ChatReplyData } from "@generated/types/chat";

/**
 * Your message on its way, drawn as your own message rising into place, until the chat holds it and draws it in its place. The
 * first message of a chat has no page to glide along with, so it rises by itself. Files that take long to send show how
 * far they are, and one that is sent again after a failure says so.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    text: string;
    files: File[];
    percentage: number | null;
    isAgain: boolean;
    replyTo: ChatReplyData | null;
    timeLine: string | null;
    isFirst: boolean;
}>();

// ----------[ Computed ]----------

const progressLine = computed(() => {
    if (props.files.length > 0 && props.percentage !== null) {
        return translate("chat.frontend.list.pending_message.sending", { percentage: props.percentage });
    }

    return props.isAgain ? translate("chat.frontend.list.pending_message.sending_again") : null;
});
</script>

<template>
    <template v-if="timeLine">
        <ChatDivider class="mb-6" :text="timeLine" data-chat-time-line />
    </template>
    <div class="mb-9 flex flex-col" data-turn-pending>
        <div class="relative flex max-w-[78%] flex-col items-end self-end">
            <ChatBubble
                is-own
                class="flex flex-col gap-0.5"
                :class="isFirst ? 'chat-message-rise' : 'chat-message-land'"
                data-chat-pending-message
            >
                <ChatMessageBody :text="text" :files="files" :reply-to="replyTo" is-written removes-file-margin />
            </ChatBubble>
            <template v-if="progressLine">
                <span
                    class="chat-message-progress absolute top-full right-0 mt-1 text-small whitespace-nowrap text-text-3"
                    data-chat-pending-progress
                >
                    {{ progressLine }}
                </span>
            </template>
        </div>
    </div>
</template>

<style>
.chat-message-rise {
    animation: chat-message-rise 420ms cubic-bezier(0.22, 0.7, 0.3, 1);
}

.chat-message-progress {
    animation: chat-message-progress 200ms 800ms backwards;
}

@keyframes chat-message-progress {
    from {
        opacity: 0;
    }
}

@keyframes chat-message-rise {
    from {
        opacity: 0;
        transform: translateY(60vh);
    }
}
</style>
