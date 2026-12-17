<script setup lang="ts">
import { computed, shallowRef } from "vue";
import ChipButton from "@components/button/ChipButton.vue";
import IconButton from "@components/button/IconButton.vue";
import RichText from "@components/text/RichText.vue";
import TextBlocks from "@components/reader/TextBlocks.vue";
import { useCopy } from "@shared/useCopy";
import ChatAvatar from "../display/ChatAvatar.vue";
import { messageTime } from "@shared/format";
import MessageTicks from "../conversation/MessageTicks.vue";
import MessageFiles from "./MessageFiles.vue";
import BaseButton from "@components/button/BaseButton.vue";
import type { ChatConversationData, ChatEntryData } from "@generated/types/chat";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import { provideMenuCapability, type MenuPageActions } from "@shared/menuActions";
import { useMenuHost, useMenuTarget } from "@shared/useContextMenu";
import { chatMessage } from "../../menuActions";

/**
 * One message of a chat as the design draws it: your own on the right in its bubble, as you typed it; anyone else's on
 * the left in its card, drawn from its Markdown, under its author's name where the page asks for it. Its time, and the
 * ticks of your own, stand first in its controls.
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
    }>(),
    {
        showsReplyTo: true,
    },
);

const emit = defineEmits<{
    reply: [];
    quote: [];
    react: [reaction: string];
}>();

const BRAND_LOOK = "max-w-full self-end rounded-[10px_10px_4px_10px] bg-bubble px-3 py-2";
const DIFFERENT_LOOK = "w-fit max-w-[92%] self-start rounded-[10px_10px_10px_4px] bg-bubble-agent px-3 py-2";
const NO_PAGE_ACTIONS: MenuPageActions = { choose: () => undefined };

// ----------[ State ]----------

const reactionChoices = shallowRef<MenuItemData[]>([]);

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
            copy: () => void copy(props.message.text),
            react,
        }),
    ],
}));

// ----------[ Computed ]----------

const time = computed(() => messageTime(props.message.at, new Date()));
const look = computed(() => (props.message.isByViewer ? BRAND_LOOK : DIFFERENT_LOOK));

// ----------[ Methods ]----------

function react(reaction: string): void {
    reactionChoices.value = [];
    emit("react", reaction);
}

function runControl(control: MenuItemData): void {
    if (control.items.length > 0) {
        reactionChoices.value = control.items;

        return;
    }

    run(control);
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
        class="group/message relative flex flex-col gap-0.5 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus"
        :class="look"
        data-chat-message
        :data-context-menu="messageTarget.mark"
    >
        <template v-if="showsName">
            <span class="mb-0.5 flex items-center gap-[5px] text-badge text-text-3" data-chat-author>
                <ChatAvatar :author="message.author" />
                <span class="font-medium text-text-2">{{ message.author.name }}</span>
            </span>
        </template>
        <span
            class="absolute -top-6 right-2 items-center gap-0.5 rounded-field border border-line bg-bg p-0.5 transition-[width] group-focus-within/message:flex group-hover/message:flex"
            :class="reactionChoices.length > 0 ? 'flex' : 'hidden'"
            data-chat-message-actions
        >
            <template v-if="reactionChoices.length > 0">
                <template v-for="choice in reactionChoices" :key="choice.key">
                    <BaseButton
                        size="small"
                        class="px-1.5"
                        :data-chat-reaction-choice="choice.key"
                        @click="run(choice)"
                    >
                        {{ choice.label }}
                    </BaseButton>
                </template>
            </template>
            <template v-else>
                <span class="px-1.5 text-meta whitespace-nowrap text-text-3 tabular-nums" data-chat-time>
                    {{ time }}
                </span>
                <template v-if="message.isByViewer">
                    <MessageTicks :delivery="message.delivery" />
                </template>
                <template v-for="control in controls" :key="control.key">
                    <IconButton
                        :icon="control.icon ?? 'dots-vertical'"
                        size="xs"
                        :label="control.label"
                        :data-chat-control="control.key"
                        @click="runControl(control)"
                    />
                </template>
                <ItemMenuButton :mark="messageTarget.mark" :subject="message.author.name" />
            </template>
        </span>
        <template v-if="message.replyTo && showsReplyTo">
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
            <MessageFiles :message="message" :class="{ 'mb-0': !message.text }" />
        </template>
        <template v-if="message.isByViewer">
            <template v-if="message.text">
                <p class="text-body whitespace-pre-wrap text-text [overflow-wrap:anywhere]" v-text="message.text" />
            </template>
        </template>
        <template v-else-if="message.textBlocks.length > 0">
            <TextBlocks :blocks="message.textBlocks" />
        </template>
        <template v-else>
            <RichText class="text-body" :html="message.html" />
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
    </article>
</template>
