import { computed, ref, watch, type ComputedRef, type Ref } from "vue";
import { liveReloads } from "@shared/liveReloadQueue";
import { useConversationHost } from "../conversationHost";
import { joinedHtmlBlocks } from "../textBlocks";
import { useGradualBlocks } from "./useGradualBlocks";
import { useViewerEvent } from "@shared/useViewerEvent";
import type { ChatAgentTextData, ChatShowPage } from "@generated/types/chat";

const WORDS_WRITTEN = ".ChatAgentWordsWritten";

type TextBlocks = ChatAgentTextData["blocks"];

type WordsWritten = { inboxId: string; words: ChatAgentTextData };

/**
 * What the chat's agent is writing, as it comes in: its reply so far in the blocks its message will have, and the line it
 * thinks about. The reply stays until its message shows in the chat, and the written ids are those of the messages
 * that took the place of a reply shown here.
 */
export function useAgentText(
    props: Pick<ChatShowPage, "conversation" | "agentText">,
    newestOthersId: () => string | undefined,
): { thought: ComputedRef<string>; reply: ComputedRef<TextBlocks>; writtenIds: Ref<ReadonlySet<string>> } {
    const { nameOf } = useConversationHost();
    const text = ref<ChatAgentTextData | null>(props.agentText);
    const writtenIds = ref<ReadonlySet<string>>(new Set());
    const missed: ChatAgentTextData[] = [];

    const thought = computed(() => text.value?.thought ?? "");
    const shownBlocks = useGradualBlocks(() => text.value?.blocks ?? []);
    const reply = computed(() => joinedHtmlBlocks(shownBlocks.value));

    function take({ inboxId, words }: WordsWritten): void {
        if (inboxId === props.conversation.key) add(words);
    }

    // A reply from its first block on is whole; a later part goes on from the one before it.
    function add(next: ChatAgentTextData): void {
        const held = text.value;
        const followsHeld = held?.runId === next.runId && held.position >= next.position - 1;

        if (isBehind(next)) return;

        if (next.from === 0) {
            text.value = next;
        } else if (followsHeld) {
            text.value = { ...next, from: 0, blocks: [...held.blocks.slice(0, next.from), ...next.blocks] };
        } else {
            missed.push(next);
            liveReloads.gather([nameOf("agentText")]);
        }
    }

    function forget(): void {
        text.value = null;
        missed.length = 0;
    }

    // Once the agent is done its reply waits for its message, without the line it thought about last.
    function stopThinking(): void {
        if (text.value === null) return;

        text.value = text.value.blocks.length > 0 ? { ...text.value, thought: null } : null;
    }

    function giveWayTo(messageId: string | undefined): void {
        if (messageId && reply.value.length > 0) writtenIds.value = new Set([...writtenIds.value, messageId]);

        forget();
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
    watch(newestOthersId, giveWayTo);

    useViewerEvent(WORDS_WRITTEN, take);

    return { thought, reply, writtenIds };
}
