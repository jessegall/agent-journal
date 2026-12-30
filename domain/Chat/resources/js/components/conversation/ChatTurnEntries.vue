<script setup lang="ts">
import type { ChatShowPage } from "@generated/types/chat";
import { isMessage, type ChatEntry } from "../../chatEntries";
import type { ChatTurnsState } from "../../composables/useChatTurns";
import type { ChatWritingState } from "../../composables/useChatWriting";
import ChatAgentText from "../display/ChatAgentText.vue";
import ChatRefusedMessage from "../form/ChatRefusedMessage.vue";
import ChatPendingMessage from "../list/ChatPendingMessage.vue";
import AgentStarts from "../start/AgentStarts.vue";
import AgentChangeLine from "./AgentChangeLine.vue";
import ChatDivider from "./ChatDivider.vue";
import { spaceBelowTurn } from "./chatTurns";
import ChatTurn from "./ChatTurn.vue";
import MessageExtensions from "./MessageExtensions.vue";

/**
 * The turns of a chat in the order they were written, with what is still on its way, waits or was refused under them,
 * the text the agent writes now, and the ways to start with a new agent.
 */

// ----------[ Setup ]----------

const props = defineProps<
    Pick<ChatShowPage, "conversation" | "agentBar" | "childStates" | "connection"> &
        Partial<Pick<ChatShowPage, "messageExtensions">> & {
            turns: ChatTurnsState;
            writing: ChatWritingState;
            isStartShowing: boolean;
            startShown: ChatShowPage["agentStarts"];
            isStartFading: boolean;
        }
>();

// ----------[ Composables ]----------

const {
    turns: groups,
    shownEntries,
    arrivedIds,
    thought,
    reply,
    entriesBox,
    startsBlock,
    shownStarts,
    places: cardPlaces,
    toggleCard,
    openMark,
    readAgain,
    fadeWhereItStands,
    firstUntakenId,
    changePlace,
    newestChildIds,
    pendingTimeLine,
    isBlank,
    landsAnew,
    isLit,
} = props.turns;

const {
    pendingHere: pending,
    refusedHere: refused,
    waitingHere,
    sentPercentage,
    isSendingAgain,
    sendAgain,
    dropRefused,
    putBackRefused,
    replyTo,
    quote,
    startEdit,
    react,
} = props.writing;

// ----------[ Methods ]----------

function factsFor({ type }: ChatEntry) {
    switch (type) {
        case "talk":
            return {
                childStates: props.childStates,
                newestChildIds: newestChildIds.value,
                arrivedIds: arrivedIds.value,
            };
        case "card":
            return { cardPlaces: cardPlaces.value };
        case "message":
            return { waitingIds: props.connection?.waitingIds, held: props.connection?.held };
        default:
            return {};
    }
}
</script>

<template>
    <div ref="entriesBox" class="contents" data-chat-entries>
        <template v-if="isBlank">
            <div class="m-auto flex flex-col items-center gap-1 text-center">
                <p class="text-empty text-text-2">{{ conversation.emptyText }}</p>
            </div>
        </template>
        <template v-for="(turn, index) in groups" :key="turn.entry.id">
            <template v-if="agentBar.change && turn.entry.id === firstUntakenId">
                <AgentChangeLine class="mb-6" :change="agentBar.change" />
            </template>
            <template v-if="turn.timeLine">
                <ChatDivider class="mb-6" :text="turn.timeLine" data-chat-time-line />
            </template>
            <div
                class="relative flex flex-col gap-2"
                :class="[
                    spaceBelowTurn(groups, index),
                    { 'chat-message-land': landsAnew(turn.entry), 'chat-message-lit': isLit(turn) },
                ]"
                data-turn
            >
                <ChatTurn
                    @open-mark="openMark"
                    :turn="turn"
                    :conversation="conversation"
                    v-bind="factsFor(turn.entry)"
                    @toggle-card="toggleCard"
                    @read-again="readAgain"
                    @reply-to="replyTo"
                    @quote="quote"
                    @edit="startEdit"
                    @react="react"
                />
                <template v-if="messageExtensions?.length && isMessage(turn.entry)">
                    <MessageExtensions :extensions="messageExtensions" :message="turn.entry" />
                </template>
            </div>
        </template>
        <template v-if="agentBar.change && changePlace === 'pending'">
            <AgentChangeLine class="mb-6" :change="agentBar.change" />
        </template>
        <template v-if="pending && reply.length === 0">
            <ChatPendingMessage
                :text="pending.body"
                :files="pending.files"
                :percentage="sentPercentage"
                :is-again="isSendingAgain"
                :reply-to="pending.replyTo"
                :time-line="pendingTimeLine"
                :is-first="shownEntries.length === 0"
            />
        </template>
        <Transition name="turn-writing" @before-leave="fadeWhereItStands">
            <template v-if="thought || reply.length > 0">
                <div class="flex flex-col" :class="pending && reply.length > 0 ? 'mb-2' : 'mb-9'" data-turn-writing>
                    <ChatAgentText :label="agentBar.thinkingLabel" :thought="thought" :reply="reply" />
                </div>
            </template>
        </Transition>
        <template v-if="agentBar.change && changePlace === 'end'">
            <AgentChangeLine class="mb-6" :change="agentBar.change" />
        </template>
        <template v-if="pending && reply.length > 0">
            <ChatPendingMessage
                :text="pending.body"
                :files="pending.files"
                :percentage="sentPercentage"
                :is-again="isSendingAgain"
                :reply-to="pending.replyTo"
                :time-line="pendingTimeLine"
                :is-first="false"
            />
        </template>
        <template v-for="(message, index) in waitingHere" :key="`waiting-${index}`">
            <ChatPendingMessage
                :text="message.body"
                :files="message.files"
                :percentage="null"
                :is-again="false"
                :reply-to="message.replyTo"
                :time-line="null"
                :is-first="false"
            />
        </template>
        <template v-if="startShown">
            <div
                class="mx-auto mb-9 w-full max-w-[460px] transition-opacity duration-[600ms]"
                :class="isStartFading ? 'pointer-events-none opacity-0' : 'opacity-100'"
                data-chat-start-show
            >
                <AgentStarts :starts="startShown" />
            </div>
        </template>
        <Transition name="agent-starts" @before-leave="fadeWhereItStands">
            <template v-if="shownStarts && !isStartShowing">
                <div ref="startsBlock" class="mb-9 w-full" data-chat-starts>
                    <AgentStarts :starts="shownStarts" />
                </div>
            </template>
        </Transition>
        <template v-for="{ sent, reason } in refused" :key="sent.key">
            <div class="mb-6 flex flex-col" data-turn-refused>
                <ChatRefusedMessage
                    :text="sent.body"
                    :files="sent.files"
                    :reason="reason"
                    @send-again="sendAgain(sent.key)"
                    @put-back="putBackRefused(sent.key)"
                    @discard="dropRefused(sent.key)"
                />
            </div>
        </template>
    </div>
</template>
