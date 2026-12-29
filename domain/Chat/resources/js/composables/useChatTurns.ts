import { computed, nextTick, provide, shallowRef, watch } from "vue";
import type { ChatShowPage, TalkEntryData } from "@generated/types/chat";
import { hasEntryAfter, isMessage, joinWriting, type ChatEntry } from "../chatEntries";
import { timeLineOf } from "../components/conversation/chatTimes";
import { continueTurns, keepSameSet, type ChatTurnGroup, type MadeTurns } from "../components/conversation/chatTurns";
import { cardsIn, talkEntriesIn } from "../components/conversation/turnEntries";
import { newReplies } from "../newReplies";
import { joinedHtmlBlocks } from "../textBlocks";
import type { useAgentText } from "./useAgentText";
import type { useChatEntries } from "./useChatEntries";
import { useChatMarks } from "./useChatMarks";
import { useChatScroll } from "./useChatScroll";
import type { ChatWritingState } from "./useChatWriting";
import { useMissedReplies } from "./useMissedReplies";
import { useShownStarts } from "./useShownStarts";

type ChatTurnsOptions = {
    props: Pick<
        ChatShowPage,
        "conversation" | "entries" | "newestEntries" | "dock" | "agentBar" | "agentStarts" | "missedReplies"
    >;
    list: ReturnType<typeof useChatEntries>;
    text: ReturnType<typeof useAgentText>;
    writing: ChatWritingState;
};

export type ChatTurnsState = ReturnType<typeof useChatTurns>;

/**
 * The turns of a chat as they are shown: grouped, with the cards and marks in them, the place the reader stands at, and
 * the replies they missed. The list that draws them fills in the three elements.
 */
export function useChatTurns({ props, list, text, writing }: ChatTurnsOptions) {
    const { shownEntries, generation, arrivedIds, isAtEnd } = list;
    const { thought, replies, writtenIds } = text;
    const { pendingHere, refusedHere } = writing;
    const messageLog = shallowRef<HTMLElement | null>(null);
    const entriesBox = shallowRef<HTMLElement | null>(null);
    const startsBlock = shallowRef<HTMLElement | null>(null);
    const isAnswering = computed(() => thought.value !== "" || replies.value.length > 0);

    // What the agent writes at the end of the chat; a text something came in after stands among the entries.
    const reply = computed(() =>
        joinedHtmlBlocks(
            replies.value
                .filter(({ position }) => !hasEntryAfter(shownEntries.value, position))
                .flatMap(({ blocks }) => blocks),
        ),
    );
    const chatKey = () => props.conversation.key;
    const entries = () => shownEntries.value;

    const starts = useShownStarts(
        () => props.agentStarts,
        () => isAnswering.value,
        chatKey,
        entriesBox,
        startsBlock,
    );
    const marks = useChatMarks({ props, entries, isAtEnd, messageLog, entriesBox });

    const scroll = useChatScroll({
        chatKey,
        entryWindow: () => props.entries,
        entries,
        isAtEnd,
        messageLog,
        shownText,
        joinedIds: marks.joinedIds,
    });

    const { missed, hasArrived, newIds, readAll } = useMissedReplies({
        chatKey,
        entries,
        missedReplies: () => props.missedReplies,
        list: messageLog,
    });

    const made = computed<MadeTurns>((before) =>
        continueTurns(before, joinWriting(shownEntries.value, replies.value), new Date()),
    );
    const turns = computed(() => made.value.turns);

    const firstUntakenId = computed(() => {
        if (props.agentBar.change === null) return undefined;

        const agentId = props.agentBar.agentActorId;

        return turns.value.find(({ entry }) => isMessage(entry) && entry.actorId !== agentId && !entry.delivery.isRead)
            ?.entry.id;
    });

    const changePlace = computed(() => {
        if (props.agentBar.change === null || firstUntakenId.value !== undefined) return null;

        return pendingHere.value !== null && reply.value.length === 0 ? "pending" : "end";
    });

    const cardGroups = computed(() => turns.value.map(cardsIn).filter((group) => group.length > 0));

    const newestChildIds = computed<ReadonlySet<string>>((before) => {
        if (!isAtEnd.value) return keepSameSet(new Set(), before);

        const newest = new Map<string, TalkEntryData>();

        for (const entry of turns.value.flatMap(talkEntriesIn)) {
            const { agentId } = entry.message;

            if (agentId === null) continue;

            if (entry.position > (newest.get(agentId)?.position ?? "")) newest.set(agentId, entry);
        }

        return keepSameSet(new Set([...newest.values()].map(({ id }) => id)), before);
    });

    const pendingTimeLine = computed(() => {
        if (pendingHere.value === null) return null;

        const sentAt = new Date().toISOString();

        return timeLineOf(sentAt, shownEntries.value.at(-1)?.at, new Date());
    });

    const isBlank = computed(
        () => shownEntries.value.length === 0 && pendingHere.value === null && refusedHere.value.length === 0,
    );

    watch(generation, openAtNewest);
    watch(cardGroups, marks.joinDone, { immediate: true });
    provide(newReplies, newIds);

    function shownText(): string {
        return [
            shownEntries.value.at(-1)?.id,
            pendingHere.value?.body,
            starts.shown.value?.starts.length,
            thought.value,
            replies.value.map(({ blocks }) => blocks.map(({ html, code }) => html ?? code?.code)),
        ].join();
    }

    async function openAtNewest(): Promise<void> {
        marks.stopLooking();
        await nextTick();
        scroll.standAtNewest();
        marks.startLooking();
    }

    function authorIdOf(messageId: string): string {
        return shownEntries.value.filter(isMessage).find(({ id }) => id === messageId)?.actorId ?? "";
    }

    function landsAnew(entry: ChatEntry): boolean {
        const isStart = entry.type === "talk" && entry.message.type === "job";

        return arrivedIds.value.has(entry.id) && !writtenIds.value.has(entry.id) && !isStart;
    }

    function isLit(turn: ChatTurnGroup): boolean {
        return turn.marks.some(({ id }) => id === scroll.litId.value);
    }

    return {
        ...marks,
        ...scroll,
        shownEntries,
        generation,
        arrivedIds,
        thought,
        reply,
        messageLog,
        entriesBox,
        startsBlock,
        isAnswering,
        shownStarts: starts.shown,
        keptHeight: starts.keptHeight,
        areStartsInSight: starts.isInSight,
        missed,
        hasMissedArrived: hasArrived,
        readAll,
        turns,
        firstUntakenId,
        changePlace,
        newestChildIds,
        pendingTimeLine,
        isBlank,
        openAtNewest,
        authorIdOf,
        landsAnew,
        isLit,
    };
}
