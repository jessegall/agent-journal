<script setup lang="ts">
import { computed, ref } from "vue";
import Button from "@components/button/Button.vue";
import IconButton from "@components/button/IconButton.vue";
import Icon from "@components/icon/Icon.vue";
import RichText from "@components/Text/RichText.vue";
import ChatAvatar from "../display/ChatAvatar.vue";
import type { ChatEntryData } from "@generated/types/chat";

/**
 * One message of a chat as the design draws it: your own on the right in its bubble, as you typed it; anyone else's on
 * the left in a fainter bubble, drawn from its Markdown, under a head of avatar, name and time unless it follows another
 * message of the same author.
 */
const props = withDefaults(
    defineProps<{
        message: ChatEntryData;
        continuesRun: boolean;
        showsReplyTo?: boolean;
        reactionChoices?: string[];
    }>(),
    { showsReplyTo: true, reactionChoices: () => [] },
);
const emit = defineEmits<{ reply: []; quote: []; react: [reaction: string] }>();

const isPicking = ref(false);

function react(reaction: string): void {
    isPicking.value = false;
    emit("react", reaction);
}

// The words of the message's own actions.
const REPLY_LABEL = "Reply";
const QUOTE_LABEL = "Quote";
const COPY_LABEL = "Copy";
const REACT_LABEL = "React";
const DELIVERED_LABEL = "Delivered";
const READ_LABEL = "Read";

function copyText(): void {
    void navigator.clipboard.writeText(props.message.text);
}

const time = computed(() => new Date(props.message.at).toLocaleTimeString([], { hour: "2-digit", minute: "2-digit" }));
const OWN_LOOK = "max-w-full self-end rounded-[10px_10px_4px_10px] bg-bubble";
const OTHER_LOOK = "w-fit max-w-[92%] self-start rounded-[10px_10px_10px_4px] bg-bubble-agent";
const RUN_LOOK = "-mt-1.5 rounded-tl-[4px]";

const look = computed(() => {
    if (props.message.isOwn) {
        return OWN_LOOK;
    }

    return props.continuesRun ? [OTHER_LOOK, RUN_LOOK] : OTHER_LOOK;
});
</script>

<template>
    <article
        :id="`message-${message.id}`"
        tabindex="0"
        :aria-label="`${message.author.name}, ${time}`"
        class="group/message relative flex flex-col gap-0.5 px-3 py-2 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus"
        :class="look"
        data-chat-message
    >
        <template v-if="!message.isOwn && !continuesRun">
            <span class="mb-0.5 flex items-center gap-[5px] text-badge text-text-3">
                <ChatAvatar :author="message.author" />
                <span class="font-medium text-text-2">{{ message.author.name }}</span>
                <span>· {{ time }}</span>
            </span>
        </template>
        <span
            class="absolute -top-3 right-2 hidden items-center gap-0.5 rounded-field border border-line bg-bg p-0.5 group-focus-within/message:flex group-hover/message:flex"
            data-chat-message-actions
        >
            <IconButton icon="reply" size="xs" :label="REPLY_LABEL" data-chat-reply @click="emit('reply')" />
            <IconButton icon="speech" size="xs" :label="QUOTE_LABEL" data-chat-quote @click="emit('quote')" />
            <IconButton icon="copy" size="xs" :label="COPY_LABEL" data-chat-copy @click="copyText" />
            <IconButton icon="smile" size="xs" :label="REACT_LABEL" data-chat-react @click="isPicking = !isPicking" />
        </span>
        <template v-if="message.replyTo !== null && showsReplyTo">
            <a
                :href="`#message-${message.replyTo.id}`"
                class="mb-1 flex min-w-0 items-center gap-1.5 border-l-2 border-line pl-2 text-small text-text-3 hover:text-text-2"
                data-chat-reply-to
            >
                <span class="font-medium text-text-2">{{ message.replyTo.authorName }}</span>
                <span class="truncate">{{ message.replyTo.text }}</span>
            </a>
        </template>
        <template v-if="message.attachments.length > 0">
            <ul class="mb-1 flex flex-wrap gap-1.5" data-chat-attachments>
                <template v-for="attachment in message.attachments" :key="attachment.id">
                    <li>
                        <a
                            :href="attachment.href"
                            download
                            class="inline-flex items-center gap-1.5 rounded-field border border-line px-2 py-1 text-small text-text-2 hover:bg-hover"
                            data-chat-attachment
                        >
                            <Icon name="attach" :size="12" />
                            <span class="max-w-[28ch] truncate">{{ attachment.name }}</span>
                            <span class="text-text-3">{{ attachment.size }}</span>
                        </a>
                    </li>
                </template>
            </ul>
        </template>
        <template v-if="message.isOwn">
            <p class="text-body whitespace-pre-wrap text-text [overflow-wrap:anywhere]">{{ message.text }}</p>
            <span
                class="flex items-center gap-0.5 self-end text-badge text-text-3"
                :title="message.isRead ? READ_LABEL : DELIVERED_LABEL"
                :aria-label="message.isRead ? READ_LABEL : DELIVERED_LABEL"
                :data-chat-delivery="message.isRead ? 'read' : 'delivered'"
            >
                <span>{{ time }}</span>
                <Icon name="tick" :size="12" :class="message.isRead && 'text-brand'" />
                <template v-if="message.isRead">
                    <Icon name="tick" :size="12" class="-ml-2 text-brand" />
                </template>
            </span>
        </template>
        <template v-else>
            <RichText class="text-body" :html="message.html" />
        </template>
        <template v-if="isPicking">
            <span
                class="flex items-center gap-0.5 self-start rounded-field border border-line bg-bg p-0.5"
                data-chat-reaction-picker
            >
                <template v-for="choice in reactionChoices" :key="choice">
                    <Button
                        variant="bare"
                        size="small"
                        class="px-1.5"
                        :data-chat-reaction-choice="choice"
                        @click="react(choice)"
                        >{{ choice }}</Button
                    >
                </template>
            </span>
        </template>
        <template v-if="message.reactions.length > 0">
            <span class="mt-1 flex flex-wrap gap-1" data-chat-reactions>
                <template v-for="given in message.reactions" :key="given.reaction">
                    <Button
                        variant="bare"
                        size="small"
                        class="rounded-full border px-2 text-small"
                        :class="given.isMine ? 'border-brand text-text' : 'border-line text-text-2'"
                        :aria-pressed="given.isMine"
                        :data-chat-reaction="given.reaction"
                        @click="react(given.reaction)"
                    >
                        {{ given.reaction }} {{ given.count }}
                    </Button>
                </template>
            </span>
        </template>
    </article>
</template>
