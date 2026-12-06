<script setup lang="ts">
import { timeOfDay } from "@shared/format";
import TextLink from "@components/Text/TextLink.vue";
import MarkLine from "./MarkLine.vue";
import { InfiniteScroll, useProp } from "@inertiajs/vue3";
import type { InfiniteScrollRef, ReloadOptions } from "@inertiajs/core";
import { computed, onMounted, onUnmounted, useTemplateRef, watch } from "vue";
import { isSessionMark, turnLog, type ChatRun } from "../../../chatRuns";
import DebugLines from "./DebugLines.vue";
import type { DockCardEnvelope } from "@generated/types/chat";
import { ACTING_AGENT, groupTurns } from "../../../chatTurns";
import { entriesByMessage, reactionsByMessage, type ReactionCount } from "../../../chatEntries";
import type { ChatEntryData, ChatItemsPageData, MessageEntryData } from "@generated/types/chat";
import type { ConversationIntent, ReplyTarget } from "../../../composables/useConversationIntents";
import type { RecoveryEntry } from "../../../composables/useMessageDrafts";
import { readingPosition, restoreReadingPosition, type ChatReadingPosition } from "../../../composables/chatReadingPosition";
import { useChatScroll } from "../../../composables/useChatScroll";
import MessageItem from "./MessageItem.vue";
import NoMessages from "./NoMessages.vue";
import PendingMessage from "./PendingMessage.vue";
import QuestionCard from "./QuestionCard.vue";
import RefusedSend from "./RefusedSend.vue";

/**
 * The entries of one chat in order: the viewer's own messages on the right, others on the left with their author and
 * driver, reactions on their message, questions as cards and events as lines. After them come the user's sends still
 * settling and the refused ones. Bodies show as text, never HTML.
 */
const props = withDefaults(
    defineProps<{
        entries: ChatEntryData[];
        scrollData?: string;
        anchored?: boolean;
        restore?: ChatReadingPosition;
        showingNewer?: boolean;
        scrollParams?: ReloadOptions;
        renderKey?: (entry: ChatEntryData) => string;
        pending: ConversationIntent[];
        refused: { entry: RecoveryEntry; reason: string }[];
        // The viewing actor as type:id, the author of the viewer's own entries.
        viewer: string;
        // The page prop a send or an answer reads again.
        conversationProp: string;
        // The chat the entries are in, which a reaction names.
        inboxId: string;
        // Whom the viewer's own messages go to, and what they wait for while only sent, such as the agent's start.
        addresseeName: string;
        startWait: string | null;
        runs?: ChatRun[];
    }>(),
    { runs: () => [] },
);

const history = props.scrollData === undefined ? undefined : useProp<ChatItemsPageData>(props.scrollData);
const entries = computed(() => history?.value.value?.entries ?? props.entries);

const emit = defineEmits<{
    reply: [target: ReplyTarget];
    seen: [ids: string[]];
    position: [position?: ChatReadingPosition];
    older: [];
    latest: [];
    checkAgain: [intent: ConversationIntent];
    restore: [intentKey: string];
    discard: [intentKey: string];
    openRecord: [card: DockCardEnvelope];
    retryDelivery: [messageId: string];
    openLog: [lineId: string];
}>();

const dayFormat = new Intl.DateTimeFormat(undefined, {
    weekday: "long",
    day: "numeric",
    month: "long",
});

/** The day an entry was made, as the divider above the first entry of that day names it. */
function dayLabel(madeAt: Date): string {
    const today = new Date();
    const yesterday = new Date(today.getFullYear(), today.getMonth(), today.getDate() - 1);

    if (madeAt.toDateString() === today.toDateString()) {
        return "Today";
    }

    return madeAt.toDateString() === yesterday.toDateString() ? "Yesterday" : dayFormat.format(madeAt);
}

/** One row of the log: an entry with its time and the day divider it starts when it is the first of its day. */
type LogItem = {
    entry: ChatEntryData;
    time: string;
    day: string | null;
};

/** Every entry but the reactions, which show on the message they answer, each with its time and the day it starts. */
const items = computed((): LogItem[] => {
    const shown = entries.value.filter((entry) => entry.type !== "reaction");

    return shown.map((entry, index): LogItem => {
        const at = new Date(entry.createdAt);
        const previous = index === 0 ? null : new Date(shown[index - 1].createdAt);
        const startsDay = previous === null || previous.toDateString() !== at.toDateString();

        return { entry, time: timeOfDay(at), day: startsDay ? dayLabel(at) : null };
    });
});

// A finished run after the last message, when that message is the agent's own, ended the turn of that reply: it joins
// the reply's log rather than standing alone.
function lastReplyAfter(run: ChatRun): string {
    const last = items.value.at(-1)?.entry;

    if (last === undefined || last.message === undefined || isSelf(last) || run.state === "active") {
        return "";
    }

    return last.id;
}

// Each turn's runs as one log at the top of the agent's reply they led to; a turn still waiting for its reply keeps its
// log after the last message, below the message it answers.
const runsByItem = computed(() => {
    const runs = new Map<string, ChatRun[]>();

    for (const run of props.runs) {
        const mark = isSessionMark(run);
        const time = Date.parse(run.at);
        const reply = items.value.find(({ entry }) => {
            if (entry.message === undefined) return false;

            const written = Date.parse(entry.createdAt);
            return mark ? written > time : !isSelf(entry) && written >= time;
        });
        const key = reply?.entry.id ?? (mark ? "" : lastReplyAfter(run));
        runs.set(key, [...(runs.get(key) ?? []), run]);
    }

    return new Map(
        [...runs].map(([key, turnRuns]) => [
            key,
            groupTurns(
                turnRuns,
                (run) => (isSessionMark(run) ? null : ACTING_AGENT),
                () => false,
            ).map((group) => (isSessionMark(group[0]) ? group[0] : turnLog(group, key !== ""))),
        ]),
    );
});

const reactions = computed(() => reactionsByMessage(entries.value, props.viewer));
const messages = computed(() => entriesByMessage(entries.value));

// The message a reply answers, when it answers one this conversation shows.
function originalOf(message: MessageEntryData): ChatEntryData | undefined {
    return message.targetMessageId === null ? undefined : messages.value.get(message.targetMessageId);
}

function reactionsOf(message: MessageEntryData): ReactionCount[] {
    return reactions.value.get(message.id) ?? [];
}

/**
 * The agent whose turn a row belongs to: an agent's own entry names it, an event belongs to whichever agent is
 * acting, and a user's entry is no part of a turn.
 */
function turnOf(item: LogItem): string | null {
    if (item.entry.type === "event") {
        return ACTING_AGENT;
    }

    return item.entry.author?.startsWith("agent:") === true && !isSelf(item.entry) ? item.entry.author : null;
}

const turns = computed(() =>
    groupTurns(items.value, turnOf, (item) => item.day !== null).flatMap((turn) =>
        turn.map((item, index) => {
            const previous = turn[index - 1]?.entry;
            return {
                ...item,
                continuesTurn: index > 0,
                continuesRun: previous?.type === "message"
                    && !isSelf(item.entry)
                    && previous.groupNumber === item.entry.groupNumber,
            };
        }),
    ),
);

const historyScroll = useTemplateRef<InfiniteScrollRef>("historyScroll");
defineExpose({ historyScroll });

const log = useTemplateRef<HTMLElement>("log");
const content = useTemplateRef<HTMLElement>("content");
const spacer = useTemplateRef<HTMLElement>("spacer");

const visibleMessages = new Set<string>();
let observer: IntersectionObserver | undefined;
function moved(): void {
    if (log.value !== null) emit("position", readingPosition(log.value));
}

function restorePosition(): void {
    if (log.value !== null && props.restore !== undefined) restoreReadingPosition(log.value, props.restore);
}

watch(() => props.restore, restorePosition, { flush: "post" });
onMounted(restorePosition);

function reportVisible(): void {
    if (document.visibilityState === "visible") emit("seen", [...visibleMessages]);
}

function observeMessages(): void {
    observer?.disconnect();
    visibleMessages.clear();

    if (log.value === null || typeof IntersectionObserver === "undefined") return;

    observer = new IntersectionObserver((changes) => {
        for (const change of changes) {
            const id = (change.target as HTMLElement).dataset.unreadMessage;
            if (id === undefined) continue;
            if (change.isIntersecting) visibleMessages.add(id);
            else visibleMessages.delete(id);
        }
        reportVisible();
    }, { root: log.value });

    log.value.querySelectorAll("[data-unread-message]").forEach((item) => observer?.observe(item));
}

watch(entries, observeMessages, { flush: "post" });
onMounted(() => {
    observeMessages();
    document.addEventListener("visibilitychange", reportVisible);
});
onUnmounted(() => {
    observer?.disconnect();
    document.removeEventListener("visibilitychange", reportVisible);
});

function unreadId(entry: ChatEntryData): string | undefined {
    if (isSelf(entry) || entry.message?.isReadByViewer !== false) return undefined;
    return entry.message.id;
}


useChatScroll(
    log,
    content,
    spacer,
    () => items.value.map((item) => item.entry.id),
    () => props.pending.at(-1)?.key,
    () => entries.value.filter((entry) => entry.type === "message" && isSelf(entry)).at(-1)?.id,
);

function isSelf(entry: ChatEntryData): boolean {
    return entry.author === props.viewer;
}

function nameOf(entry: ChatEntryData): string {
    return entry.authorLabel ?? "someone who left";
}

/**
 * The driver an agent wrote an entry on, kept with its message; none when its message recorded none, and none for a
 * user.
 */
function driverOf(entry: ChatEntryData): string | null {
    return entry.message?.driverKey ?? null;
}

/** What a screen reader says for a message: who wrote it, with the driver for an agent. */
function itemLabel(entry: ChatEntryData): string {
    if (isSelf(entry)) {
        return "You";
    }

    const driver = driverOf(entry);

    return driver === null ? nameOf(entry) : `${nameOf(entry)} · ${driver}`;
}

function replyTo(message: MessageEntryData): void {
    emit("reply", { id: message.id, number: message.number, body: message.body });
}

// Nothing to show yet: no entry, none being sent and none refused.
const isEmpty = computed(
    () =>
        items.value.length === 0 && props.runs.length === 0 && props.pending.length === 0 && props.refused.length === 0,
);
</script>

<template>
    <div
        ref="log"
        class="chat-scroll relative min-h-0 flex-1 overflow-y-auto"
        role="log"
        aria-live="off"
        aria-label="Messages"
        @scroll.passive="moved"
    >
        <component
            :is="scrollData ? InfiniteScroll : 'div'"
            ref="historyScroll"
            :data="scrollData"
            :params="scrollParams"
            :items-element="() => content"
            manual
            :only-previous="!anchored"
            preserve-url
        >
            <template #previous="{ hasMore, loading }">
                <TextLink v-if="hasMore" variant="quiet" class="mx-auto" @click="emit('older')">
                    {{ loading ? "Reading earlier messages…" : "Show earlier messages" }}
                </TextLink>
            </template>
            <template #next="{ fetch, hasMore, loading }">
                <TextLink v-if="anchored && hasMore && !loading" variant="quiet" @click="fetch">Show newer messages</TextLink>
                <TextLink v-if="showingNewer" variant="quiet" @click="emit('latest')">Jump to latest</TextLink>
            </template>
            <div ref="content" class="flex flex-col pt-[22px] pb-[18px]" :class="{ 'min-h-full': isEmpty }">
                <template v-if="isEmpty">
                    <NoMessages />
                </template>
                <template v-for="{ entry, time, day, continuesTurn, continuesRun } in turns" :key="renderKey?.(entry) ?? entry.id">
                    <div class="flex flex-col gap-2" :class="continuesTurn ? 'mb-2' : 'mb-6'" :data-history-entry="entry.id" :data-unread-message="unreadId(entry)" data-turn>
                        <p v-if="day !== null" class="self-center text-badge text-text-3">{{ day }}</p>
                        <template v-for="run in runsByItem.get(entry.id)" :key="run.id">
                            <DebugLines :run="run" @open="emit('openLog', $event)" />
                        </template>
                        <template v-if="entry.event !== undefined">
                            <MarkLine
                                :card="entry.event"
                                @open="entry.event && emit('openRecord', entry.event)"
                            />
                        </template>
                        <template v-else-if="entry.question !== undefined">
                            <QuestionCard
                                :question="entry.question"
                                :asked-by="isSelf(entry) ? 'you' : nameOf(entry)"
                                :time="time"
                                :conversation-prop="conversationProp"
                            />
                        </template>
                        <template v-else-if="entry.message !== undefined">
                            <div
                                :data-scroll-key="entry.id"
                                :class="
                                    isSelf(entry)
                                        ? 'group/own relative flex max-w-[78%] flex-col items-end gap-[3px] self-end'
                                        : 'contents'
                                "
                            >
                                <MessageItem
                                    :message="entry.message"
                                    :time="time"
                                    :is-self="isSelf(entry)"
                                    :continues-run="continuesRun"
                                    :label="itemLabel(entry)"
                                    :name="nameOf(entry)"
                                    :driver="driverOf(entry)"
                                    :author-type="entry.authorType"
                                    :original="originalOf(entry.message)"
                                    :reactions="reactionsOf(entry.message)"
                                    :viewer="viewer"
                                    :inbox-id="inboxId"
                                    :conversation-prop="conversationProp"
                                    :addressee-name="addresseeName"
                                    :start-wait="startWait"
                                    @reply="entry.message && replyTo(entry.message)"
                                    @retry="entry.message && emit('retryDelivery', entry.message.id)"
                                />
                            </div>
                        </template>
                    </div>
                </template>
            <template v-for="run in runsByItem.get('')" :key="run.id">
                <DebugLines :run="run" @open="emit('openLog', $event)" />
            </template>
            <template v-for="intent in pending" :key="intent.key">
                <PendingMessage
                    :intent="intent"
                    :data-scroll-key="intent.key"
                    @check-again="(shown) => emit('checkAgain', shown)"
                />
            </template>
            <template v-for="item in refused" :key="item.entry.intentKey">
                <RefusedSend
                    :entry="item.entry"
                    :reason="item.reason"
                    @restore="(intentKey) => emit('restore', intentKey)"
                    @discard="(intentKey) => emit('discard', intentKey)"
                />
            </template>
            </div>
        </component>
        <div ref="spacer" aria-hidden="true" />
    </div>
</template>
