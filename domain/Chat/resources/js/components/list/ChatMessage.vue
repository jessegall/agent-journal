<script setup lang="ts">
import { computed } from "vue";
import ChipButton from "@components/button/ChipButton.vue";
import RichText from "@components/text/RichText.vue";
import TextBlocks from "@components/reader/TextBlocks.vue";
import { useCopy } from "@shared/useCopy";
import ChatAvatar from "../display/ChatAvatar.vue";
import { messageTime } from "@shared/format";
import MessageControls from "../conversation/MessageControls.vue";
import MessageReplyLine from "../conversation/MessageReplyLine.vue";
import MessageFiles from "./MessageFiles.vue";
import MessageRecords from "./MessageRecords.vue";
import ChatBubble from "../display/ChatBubble.vue";
import WrittenText from "../display/WrittenText.vue";
import type { ChatConversationData, ChatEntryData } from "@generated/types/chat";
import { provideMenuCapability, type MenuPageActions } from "@shared/menuActions";
import { translate } from "@shared/translate";
import { useMenuHost, useMenuTarget } from "@shared/useContextMenu";
import { chatMessage } from "../../menuActions";

/**
 * One message of a chat as the design draws it: your own on the right in its bubble, as you typed it; anyone else's on
 * the left, drawn from its Markdown, under its author's name where the page asks for it. What can be done with it
 * stands in a line below, always shown on the newest message.
 */

// ----------[ Types ]----------

type MenuItemData = ChatConversationData["messageControls"][number];

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        message: ChatEntryData;
        showsName: boolean;
        controls: MenuItemData[];
        showsReplyTo?: boolean;
        isNewest?: boolean;
    }>(),
    {
        showsReplyTo: true,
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
const NO_PAGE_ACTIONS: MenuPageActions = { choose: () => undefined };

// ----------[ Composables ]----------

const { copy } = useCopy();
const menuHost = useMenuHost();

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
        }),
    ],
}));

// ----------[ Computed ]----------

const time = computed(() => messageTime(props.message.at, new Date()));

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
        :aria-label="`${message.author.name}, ${time}`"
        class="group/message flex max-w-full flex-col gap-1 rounded-field focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus"
        data-chat-message
        :data-context-menu="messageTarget.mark"
    >
        <ChatBubble :is-own="message.isByViewer" class="flex flex-col gap-0.5">
            <template v-if="showsName">
                <span class="mb-0.5 flex items-center gap-[5px] text-badge text-text-3" data-chat-author>
                    <ChatAvatar :author="message.author" />
                    <span class="font-medium text-text-2">{{ message.author.name }}</span>
                </span>
            </template>
            <template v-if="message.replyTo && showsReplyTo">
                <MessageReplyLine :message="message.replyTo" />
            </template>
            <template v-if="message.attachments.length > 0">
                <MessageFiles :message="message" :class="{ 'mb-0': !message.text }" />
            </template>
            <template v-if="message.isByViewer">
                <template v-if="message.text">
                    <p class="text-body whitespace-pre-wrap text-text [overflow-wrap:anywhere]">
                        <WrittenText :text="message.text" />
                    </p>
                </template>
            </template>
            <template v-else-if="message.textBlocks.length > 0">
                <TextBlocks :blocks="message.textBlocks" />
            </template>
            <template v-else>
                <RichText class="text-body" :html="message.html" />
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
