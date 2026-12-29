<script setup lang="ts">
import { useTemplateRef } from "vue";
import PageScroll from "@components/list/PageScroll.vue";
import type { ChatShowPage } from "@generated/types/chat";
import type { ChatTurnsState } from "../../composables/useChatTurns";
import type { ChatWritingState } from "../../composables/useChatWriting";
import { useConversationHost } from "../../conversationHost";
import ChatTurnEntries from "./ChatTurnEntries.vue";
import QuoteOffer from "./QuoteOffer.vue";
import WordsOffers from "./WordsOffers.vue";

/**
 * The part of a chat that scrolls: its turns, with older ones read as the reader goes up, and what can be done with
 * words that are selected in them. The chat holds the place of the reader itself, so Inertia gets no turns to hold.
 */

// ----------[ Setup ]----------

const props = defineProps<
    Pick<ChatShowPage, "conversation" | "agentBar" | "childStates" | "connection"> &
        Partial<Pick<ChatShowPage, "wordsOffers" | "messageExtensions">> & {
            turns: ChatTurnsState;
            writing: ChatWritingState;
            isStartShowing: boolean;
            startShown: ChatShowPage["agentStarts"];
            isStartFading: boolean;
        }
>();

const SCROLL_BUFFER = 2_000;

// ----------[ State ]----------

const nothingToHold = useTemplateRef("nothingToHold");

// ----------[ Composables ]----------

const { generation, messageLog, keptHeight, followReplyLine, isBlank, authorIdOf } = props.turns;
const { quoteWords } = props.writing;
const { nameOf } = useConversationHost();
</script>

<template>
    <div
        ref="messageLog"
        class="chat-scroll relative min-h-0 flex-1 overflow-y-auto transition-opacity duration-[600ms]"
        role="log"
        data-reader-scroll
        aria-live="off"
        :aria-label="conversation.title"
        @click="followReplyLine"
    >
        <div ref="nothingToHold" hidden />
        <PageScroll
            :key="`${conversation.key}:${generation}`"
            :data="nameOf('entries')"
            :buffer="SCROLL_BUFFER"
            :items-element="() => nothingToHold"
            class="flex flex-col pt-[22px] pb-[18px]"
            :class="{ 'min-h-full': isBlank }"
            :style="keptHeight > 0 ? { minHeight: `${keptHeight}px` } : undefined"
        >
            <ChatTurnEntries
                :turns="turns"
                :writing="writing"
                :conversation="conversation"
                :agent-bar="agentBar"
                :child-states="childStates"
                :connection="connection"
                :message-extensions="messageExtensions"
                :is-start-showing="isStartShowing"
                :start-shown="startShown"
                :is-start-fading="isStartFading"
            />
        </PageScroll>
        <template v-if="conversation.mayWrite">
            <QuoteOffer :log="messageLog" @quote="quoteWords">
                <template #offers="{ words, messageId, letGo }">
                    <WordsOffers
                        :offers="wordsOffers ?? []"
                        :words="words"
                        :message="{ id: messageId, authorId: authorIdOf(messageId) }"
                        @taken="letGo"
                    />
                </template>
            </QuoteOffer>
        </template>
    </div>
</template>

<style>
.chat-scroll {
    overflow-anchor: none;
    scrollbar-width: none;
}

.chat-scroll::-webkit-scrollbar {
    display: none;
}

.turn-writing-enter-active,
.turn-writing-leave-active {
    transition:
        opacity 180ms ease,
        translate 320ms cubic-bezier(0.22, 0.7, 0.3, 1);
}

.turn-writing-leave-active {
    position: absolute;
}

.turn-writing-enter-from {
    opacity: 0;
    translate: 0 10px;
}

.turn-writing-leave-to {
    opacity: 0;
}

.agent-starts-enter-active,
.agent-starts-leave-active {
    transition: opacity 180ms ease;
}

.agent-starts-leave-active {
    position: absolute;
}

.agent-starts-enter-from,
.agent-starts-leave-to {
    opacity: 0;
}

/* The message a link went to: a wash behind it that stays a moment and then fades. */
.chat-message-lit::before {
    content: "";
    position: absolute;
    inset: -8px -10px;
    border-radius: 10px;
    background: color-mix(in srgb, var(--tone-work) 16%, transparent);
    pointer-events: none;
    animation: chat-message-lit 1600ms ease-in both;
}

@keyframes chat-message-lit {
    60% {
        opacity: 1;
    }
    to {
        opacity: 0;
    }
}

.chat-message-land {
    animation: chat-message-land 320ms cubic-bezier(0.22, 0.7, 0.3, 1);
}

@keyframes chat-message-land {
    from {
        opacity: 0;
        transform: translateY(6px);
    }
}
</style>
