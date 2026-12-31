<script setup lang="ts">
import { computed, inject } from "vue";
import ChipButton from "@components/button/ChipButton.vue";
import { useCopy } from "@shared/useCopy";
import { newReplies } from "../../newReplies";
import AnswerRequested from "../display/AnswerRequested.vue";
import ChatAvatar from "../display/ChatAvatar.vue";
import { messageTime } from "@shared/format";
import AnswerLine from "../conversation/AnswerLine.vue";
import WrittenForLine from "../display/WrittenForLine.vue";
import MessageControls from "../conversation/MessageControls.vue";
import ChatMessageBody from "./ChatMessageBody.vue";
import MessageRecords from "./MessageRecords.vue";
import ChatBubble from "../display/ChatBubble.vue";
import type { ChatConversationData, ChatMessageEntryData } from "@generated/types/chat";
import { provideMenuCapability, type MenuPageActions } from "@shared/menuActions";
import { translate } from "@shared/translate";
import { useConversationHost } from "../../conversationHost";
import { useMenuHost, useMenuTarget } from "@shared/useContextMenu";
import { chatMessage } from "../../menuActions";

/**
 * One message of a chat as the design draws it: your own on the right in its bubble, as you typed it; anyone else's on
 * the left, drawn from its Markdown, under its author's name where the page asks for it, with whom it answers above it.
 * What can be done with it stands in a line below, always shown on the newest message.
 */

// ----------[ Types ]----------

type MenuItemData = ChatConversationData["messageControls"][number];

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        message: ChatMessageEntryData;
        showsName: boolean;
        controls: MenuItemData[];
        isNewest?: boolean;
    }>(),
    {
        isNewest: false,
    },
);

const emit = defineEmits<{
    reply: [];
    quote: [];
    edit: [];
    react: [reaction: string];
}>();

const EDITED = translate("chat.frontend.list.message.edited");
const IMPORTANT = translate("chat.frontend.list.message.important");
const NO_PAGE_ACTIONS: MenuPageActions = { choose: () => undefined };

// ----------[ Composables ]----------

const { copy } = useCopy();
const { nameOf } = useConversationHost();
const menuHost = useMenuHost();
const newIds = inject(newReplies, undefined);

const messageTarget = useMenuTarget(() => ({
    key: "chat.message",
    subject: props.message.id,
    capabilities: [
        provideMenuCapability(chatMessage, {
            reply: () => emit("reply"),
            quote: () => emit("quote"),
            edit: () => emit("edit"),
            copy: () => void copy(props.message.text),
            react,
            nameOf,
        }),
    ],
}));

// ----------[ Computed ]----------

const author = computed(() => props.message.author);
const time = computed(() => messageTime(props.message.at, new Date()));
const isNew = computed(() => newIds?.value.has(props.message.id) ?? false);

// ----------[ Methods ]----------

function react(reaction: string): void {
    emit("react", reaction);
}

function run(item: MenuItemData): void {
    menuHost.run(item, document.body, NO_PAGE_ACTIONS, menuHost.bindingOf(messageTarget.mark));
}
</script>

<template>
    <article
        :id="`message-${message.id}`"
        tabindex="0"
        :aria-label="`${author.name}, ${time}`"
        class="group/message flex max-w-full flex-col gap-1 rounded-field focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus"
        :class="{
            'relative before:absolute before:top-0 before:bottom-1 before:-left-2.5 before:w-[3px] before:rounded-full':
                isNew || message.isImportant,
            'before:bg-tone-warn': message.isImportant,
            'before:bg-brand': isNew && !message.isImportant,
        }"
        :data-new-reply="isNew || undefined"
        data-chat-message
        :data-context-menu="messageTarget.mark"
    >
        <template v-if="showsName">
            <span class="flex items-center gap-[5px] text-badge text-text-3" data-chat-author>
                <ChatAvatar :author="author" />
                <span class="font-medium text-text-2">{{ author.name }}</span>
                <template v-if="author.journalName">
                    <span class="truncate" data-chat-author-journal>· {{ author.journalName }}</span>
                </template>
            </span>
        </template>
        <template v-if="message.writtenFor">
            <WrittenForLine :agent="message.writtenFor" />
        </template>
        <ChatBubble
            :is-own="message.isByViewer"
            :is-person="author.isPerson"
            :is-narration="message.isNarration"
            class="flex flex-col gap-0.5"
        >
            <template v-if="message.replyTo && !message.isByViewer">
                <AnswerLine :message="message.replyTo" :is-new="isNew" />
            </template>
            <template v-if="message.isImportant">
                <span class="sr-only" data-chat-important>{{ IMPORTANT }}</span>
            </template>
            <ChatMessageBody
                :text="message.text"
                :html="message.html"
                :blocks="message.textBlocks"
                :places="message.places"
                :reply-to="message.isByViewer ? message.replyTo : null"
                :attachments="message.attachments"
                :is-written="message.isByViewer"
                removes-file-margin
            />
            <template v-if="message.requestsAnswer">
                <AnswerRequested :class="{ 'self-end': message.isByViewer }" />
            </template>
            <template v-if="message.isEdited">
                <span class="text-meta text-text-3" :class="{ 'self-end': message.isByViewer }" data-chat-edited>
                    {{ EDITED }}
                </span>
            </template>
            <template v-if="message.reactions.length > 0">
                <span class="mt-1 flex flex-wrap gap-1" data-chat-reactions>
                    <template v-for="given in message.reactions" :key="given.reaction">
                        <ChipButton
                            shape="pill"
                            :count="given.count"
                            :own="given.isViewers"
                            :pressed="given.isViewers"
                            :data-chat-reaction="given.reaction"
                            @click="react(given.reaction)"
                        >
                            {{ given.reaction }}
                        </ChipButton>
                    </template>
                </span>
            </template>
        </ChatBubble>
        <template v-if="message.records.length > 0">
            <MessageRecords :records="message.records" :class="{ 'self-end': message.isByViewer }" />
        </template>
        <MessageControls
            :message="message"
            :controls="controls"
            :menu-mark="messageTarget.mark"
            :is-shown="isNewest"
            @run="run"
        />
    </article>
</template>
