import { computed, ref, shallowRef, watch, type ComputedRef, type Ref } from "vue";
import { liveReloads } from "@shared/liveReloadQueue";
import { isMessage, type ChatEntry } from "../chatEntries";
import { useConversationHost } from "../conversationHost";
import { joinedHtmlBlocks } from "../textBlocks";
import { useGradualBlocks } from "./useGradualBlocks";
import { useViewerEvent } from "@shared/useViewerEvent";
import type { ChatAgentTextData, ChatShowPage, ChatWrittenReplyData } from "@generated/types/chat";

const WORDS_WRITTEN = ".ChatAgentWordsWritten";

/** A text the agent is writing, with its place among the entries of the chat, which its message keeps. */
export type WrittenReply = Pick<ChatWrittenReplyData, "position" | "blocks"> & { actorId: string };

type WordsWritten = { inboxId: string; words: ChatAgentTextData };

/**
 * What the chat's agent is writing, as it comes in: each text of its reply so far, in the blocks and at the place its
 * message will have, and the line it thinks about. A text stays until a message of the agent from its own place on shows
 * in the chat; the written ids are those of the messages that took the place of a text shown here.
 */
export function useAgentText(
    props: Pick<ChatShowPage, "conversation" | "agentText">,
    entries: () => readonly ChatEntry[],
): { thought: ComputedRef<string>; replies: ComputedRef<WrittenReply[]>; writtenIds: Ref<ReadonlySet<string>> } {
    const { nameOf } = useConversationHost();
    const text = shallowRef<ChatAgentTextData | null>(props.agentText);
    const writtenIds = ref<ReadonlySet<string>>(new Set());
    const missed: ChatAgentTextData[] = [];

    const newestMessage = computed(() => entries().findLast(isByAgent));

    const thought = computed(() => {
        const held = text.value;

        return held !== null && !isInMessage(held.beganAt) ? (held.thought ?? "") : "";
    });

    const written = computed(() => (text.value?.replies ?? []).filter(({ position }) => !isInMessage(position)));
    const shownBlocks = useGradualBlocks(() => written.value.flatMap(({ blocks }) => blocks));

    const replies = computed(() => {
        const actorId = text.value?.actorId;
        let start = 0;

        if (actorId === undefined) return [];

        return written.value.flatMap(({ position, blocks }): WrittenReply[] => {
            const shown = shownBlocks.value.slice(start, start + blocks.length);

            start += blocks.length;

            return shown.length > 0 ? [{ position, actorId, blocks: joinedHtmlBlocks(shown) }] : [];
        });
    });

    function isByAgent(entry: ChatEntry): boolean {
        return isMessage(entry) && entry.actorId === text.value?.actorId;
    }

    // Every message after the place of a text took it in: the agent writes no message before what it wrote earlier.
    function isInMessage(position: string): boolean {
        return newestMessage.value !== undefined && newestMessage.value.position > position;
    }

    function take({ inboxId, words }: WordsWritten): void {
        if (inboxId === props.conversation.key) add(words);
    }

    // All a run shows takes the place of what it showed before; words that follow go on from the ones before them.
    function add(next: ChatAgentTextData): void {
        if (isBehind(next)) return;

        const held = text.value?.runId === next.runId ? text.value : null;

        if (next.isWhole) {
            text.value = next;
        } else if (held === null ? startsAnew(next) : held.position === next.position - 1) {
            text.value = { ...next, replies: grown(held?.replies ?? [], next.replies) };
        } else {
            missed.push(next);
            liveReloads.gather([nameOf("agentText")]);
        }
    }

    function startsAnew(next: ChatAgentTextData): boolean {
        return next.replies.every(({ from }) => from === 0);
    }

    function grown(held: ChatWrittenReplyData[], next: ChatWrittenReplyData[]): ChatWrittenReplyData[] {
        const others = held.filter(({ position }) => !next.some((reply) => reply.position === position));

        const joined = next.map((reply) => {
            const before = held.find(({ position }) => position === reply.position)?.blocks ?? [];

            return { ...reply, from: 0, blocks: [...before.slice(0, reply.from), ...reply.blocks] };
        });

        return [...others, ...joined].sort((one, other) => (one.position < other.position ? -1 : 1));
    }

    function forget(): void {
        text.value = null;
        missed.length = 0;
    }

    // Once the agent is done its reply waits for its message, without the line it thought about last.
    function stopThinking(): void {
        if (text.value === null) return;

        text.value = written.value.length > 0 ? { ...text.value, thought: null } : null;
    }

    // The words that stand in a message now are let go of; what the agent began since goes on.
    function giveWay(): void {
        const held = text.value;

        if (held === null) return;

        const taken = entries().filter(
            (entry) => isByAgent(entry) && held.replies.some(({ position }) => entry.position > position),
        );

        if (taken.length > 0) writtenIds.value = new Set([...writtenIds.value, ...taken.map(({ id }) => id)]);

        if (written.value.length > 0 || thought.value !== "") text.value = { ...held, replies: written.value };
        else forget();
    }

    function takeRead(read: ChatAgentTextData | null): void {
        const held = missed.splice(0);

        if (!read) {
            stopThinking();

            return;
        }

        if (!isBehind(read)) text.value = read;
        held.forEach(add);
    }

    function isBehind(next: ChatAgentTextData): boolean {
        return text.value?.runId === next.runId && text.value.position >= next.position;
    }

    watch(() => props.agentText, takeRead);
    watch(() => props.conversation.key, forget);
    watch(() => newestMessage.value?.id, giveWay);

    useViewerEvent(WORDS_WRITTEN, take);

    return { thought, replies, writtenIds };
}
