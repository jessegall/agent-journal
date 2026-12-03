<script setup lang="ts">
import { timeOfDay } from "@shared/format";
import TextLink from "@components/Text/TextLink.vue";
import QuietLine from "./QuietLine.vue";
import { computed, useTemplateRef } from "vue";
import { isSessionMark, turnLog, type ChatRun } from "../../../chatRuns";
import DebugLines from "./DebugLines.vue";
import type { DockCardEnvelope } from "@shared/dockCards";
import { ACTING_AGENT, groupTurns } from "../../../chatTurns";
import { entriesByMessage, reactionsByMessage, type ReactionCount } from "../../../chatEntries";
import type { ChatEntryData, MessageEntryData, ParticipantData } from "@generated/types/chat";
import type { ConversationIntent, ReplyTarget } from "../../../composables/useConversationIntents";
import type { RecoveryEntry } from "../../../composables/useMessageDrafts";
import { useChatScroll } from "../../../composables/useChatScroll";
import MessageRow from "./MessageRow.vue";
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
        // Whether older entries wait before the first one shown.
        hasOlder: boolean;
        pending: ConversationIntent[];
        refused: { entry: RecoveryEntry; reason: string }[];
        // The viewing actor as type:id, the author of the viewer's own entries.
        viewer: string;
        participants: ParticipantData[];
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

const emit = defineEmits<{
    reply: [target: ReplyTarget];
    older: [];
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
type LogRow = {
    entry: ChatEntryData;
    time: string;
    day: string | null;
};

/** Every entry but the reactions, which show on the message they answer, each with its time and the day it starts. */
const rows = computed((): LogRow[] => {
    const shown = props.entries.filter((entry) => entry.type !== "reaction");

    return shown.map((entry, index): LogRow => {
        const at = new Date(entry.createdAt);
        const previous = index === 0 ? null : new Date(shown[index - 1].createdAt);
        const startsDay = previous === null || previous.toDateString() !== at.toDateString();

        return { entry, time: timeOfDay(at), day: startsDay ? dayLabel(at) : null };
    });
});

// A finished run after the last message, when that message is the agent's own, ended the turn of that reply: it joins
// the reply's log rather than standing alone.
function lastReplyAfter(run: ChatRun): string {
    const last = rows.value.at(-1)?.entry;

    if (last === undefined || last.message === undefined || isOwn(last) || run.state === "active") {
        return "";
    }

    return last.id;
}

// Each turn's runs as one log at the top of the agent's reply they led to; a turn still waiting for its reply keeps its
// log after the last message, below the message it answers.
const runsByRow = computed(() => {
    const runs = new Map<string, ChatRun[]>();

    for (const run of props.runs) {
        const mark = isSessionMark(run);
        const time = Date.parse(run.at);
        const reply = rows.value.find(({ entry }) => {
            if (entry.message === undefined) return false;

            const written = Date.parse(entry.createdAt);
            return mark ? written > time : !isOwn(entry) && written >= time;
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

const reactions = computed(() => reactionsByMessage(props.entries, props.viewer));
const messages = computed(() => entriesByMessage(props.entries));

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
function turnOf(row: LogRow): string | null {
    if (row.entry.type === "event") {
        return ACTING_AGENT;
    }

    return row.entry.author?.startsWith("agent:") === true && !isOwn(row.entry) ? row.entry.author : null;
}

/** The rows as the design spaces them: each agent turn close together, with the day that starts above it. */
const turns = computed(() =>
    groupTurns(rows.value, turnOf, (row) => row.day !== null).map((turn) => ({
        key: turn[0].entry.id,
        day: turn[0].day,
        rows: turn,
    })),
);

/** Whether a row joins the one above in one bubble run: the same group, by another than the viewer. */
function continuesRun(turnRows: LogRow[], index: number): boolean {
    const entry = turnRows[index].entry;
    const previous = index === 0 ? null : turnRows[index - 1].entry;

    return (
        previous !== null && previous.type === "message" && !isOwn(entry) && previous.groupNumber === entry.groupNumber
    );
}

const log = useTemplateRef<HTMLElement>("log");
const content = useTemplateRef<HTMLElement>("content");
const spacer = useTemplateRef<HTMLElement>("spacer");

useChatScroll(
    log,
    content,
    spacer,
    () => rows.value.map((row) => row.entry.id),
    () => props.pending.at(-1)?.key,
    () => props.entries.filter((entry) => entry.type === "message" && isOwn(entry)).at(-1)?.id,
);

function isOwn(entry: ChatEntryData): boolean {
    return entry.author === props.viewer;
}

function nameOf(entry: ChatEntryData): string {
    return entry.authorLabel ?? "someone who left";
}

/**
 * The driver an agent wrote an entry on, kept with its message; for an entry without one, the driver the roster names
 * for its author now. A user has none.
 */
function driverOf(entry: ChatEntryData): string | null {
    return entry.message?.driverKey ?? props.participants.find((member) => member.actor === entry.author)?.driver ?? null;
}

/** What a screen reader says for a message: who wrote it, with the driver for an agent. */
function rowLabel(entry: ChatEntryData): string {
    if (isOwn(entry)) {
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
        rows.value.length === 0 && props.runs.length === 0 && props.pending.length === 0 && props.refused.length === 0,
);
</script>

<template>
    <div
        ref="log"
        class="chat-scroll relative min-h-0 flex-1 overflow-y-auto"
        role="log"
        aria-live="polite"
        aria-label="Messages"
    >
        <div ref="content" class="flex flex-col gap-6 pt-[22px] pb-[18px]" :class="{ 'min-h-full': isEmpty }">
            <template v-if="isEmpty">
                <NoMessages />
            </template>
            <template v-if="hasOlder">
                <TextLink variant="quiet" class="self-center" @click="emit('older')"> Show earlier messages </TextLink>
            </template>
            <template v-for="turn in turns" :key="turn.key">
                <template v-if="turn.day !== null">
                    <p class="self-center text-badge text-text-3">{{ turn.day }}</p>
                </template>
                <div class="flex flex-col gap-2" data-turn>
                    <template v-for="({ entry, time }, index) in turn.rows" :key="entry.id">
                        <template v-for="run in runsByRow.get(entry.id)" :key="run.id">
                            <DebugLines :run="run" @open="emit('openLog', $event)" />
                        </template>
                        <template v-if="entry.event !== undefined">
                            <QuietLine
                                icon="sequence"
                                class="self-start"
                                :title="time"
                                @click="entry.event && emit('openRecord', entry.event)"
                            >
                                {{ entry.event.accessibleName }}
                                <time :datetime="entry.createdAt" class="ml-1.5 text-text-3 tabular-nums" data-event-time>{{
                                    time
                                }}</time>
                            </QuietLine>
                        </template>
                        <template v-else-if="entry.question !== undefined">
                            <QuestionCard
                                :question="entry.question"
                                :asked-by="isOwn(entry) ? 'you' : nameOf(entry)"
                                :time="time"
                                :conversation-prop="conversationProp"
                            />
                        </template>
                        <template v-else-if="entry.message !== undefined">
                            <div
                                :data-scroll-key="entry.id"
                                :class="
                                    isOwn(entry)
                                        ? 'group/own relative flex max-w-[78%] flex-col items-end gap-[3px] self-end'
                                        : 'contents'
                                "
                            >
                                <MessageRow
                                    :message="entry.message"
                                    :time="time"
                                    :is-own="isOwn(entry)"
                                    :continues-run="continuesRun(turn.rows, index)"
                                    :label="rowLabel(entry)"
                                    :name="nameOf(entry)"
                                    :driver="driverOf(entry)"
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
                    </template>
                </div>
            </template>
            <template v-for="run in runsByRow.get('')" :key="run.id">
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
        <div ref="spacer" aria-hidden="true" />
    </div>
</template>
