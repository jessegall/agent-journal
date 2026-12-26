<script setup lang="ts">
import GhostButton from "@components/button/GhostButton.vue";
import CloseButton from "@components/button/CloseButton.vue";
import { translate } from "@shared/translate";
import ChatBubble from "../display/ChatBubble.vue";
import ChatMessageBody from "../list/ChatMessageBody.vue";

/**
 * Your message that was not sent, in its place in the chat: faded, with why it was not sent, Try again, Edit to put it
 * back into the box, and Discard.
 */

// ----------[ Setup ]----------

defineProps<{
    text: string;
    files: File[];
    reason: string | null;
}>();

const emit = defineEmits<{
    sendAgain: [];
    putBack: [];
    discard: [];
}>();

const NOT_SENT_LABEL = translate("chat.frontend.form.refused_message.not_sent");
const TRY_AGAIN_LABEL = translate("core.frontend.words.try_again");
const PUT_BACK_LABEL = translate("core.frontend.words.edit");
const DISCARD_LABEL = translate("chat.frontend.form.refused_message.discard");
</script>

<template>
    <article class="flex max-w-[78%] flex-col items-end gap-1 self-end" data-chat-refused-message>
        <ChatBubble is-own faded>
            <ChatMessageBody :text="text" :files="files" removes-file-margin>
                <template #text>
                    <template v-if="text">
                        <p class="text-body whitespace-pre-wrap text-text [overflow-wrap:anywhere]" v-text="text" />
                    </template>
                </template>
            </ChatMessageBody>
        </ChatBubble>
        <div class="flex min-w-0 items-center gap-1 text-small" role="alert">
            <span class="flex-none text-danger">{{ NOT_SENT_LABEL }}</span>
            <template v-if="reason">
                <span class="min-w-0 truncate text-text-3" data-chat-refused-reason>{{ reason }}</span>
            </template>
            <GhostButton size="small" data-chat-send-again @click="emit('sendAgain')">
                {{ TRY_AGAIN_LABEL }}
            </GhostButton>
            <GhostButton size="small" data-chat-put-back @click="emit('putBack')">{{ PUT_BACK_LABEL }}</GhostButton>
            <CloseButton size="xs" :label="DISCARD_LABEL" data-chat-discard-refused @click="emit('discard')" />
        </div>
    </article>
</template>
