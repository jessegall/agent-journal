import type { ChatEntryData, ChatRowsPageData, ConversationData } from "@generated/types/chat";
import { onChatAccessEnded } from "@shared/chatAccess";
import type { DockNode } from "@shared/dockCards";
import { chatRows, load } from "@shared/loaders";
import { computed, onBeforeUnmount, ref, shallowRef, watch } from "vue";
import type { ComputedRef, Ref } from "vue";

/**
 * The server read the timeline makes: the page of entries before the one named, or the newest page.
 */
export type ChatTimelineClient = {
    rows(inboxId: string, beforeId: string | null): Promise<ChatRowsPageData>;
};

/**
 * The chat's rows could not be read for this viewer: the chat is gone or no longer visible to them.
 */
export class ChatRowsUnavailable extends Error {
    /** The rows of the chat could not be read, even from its newest page. */
    static unreadable(): ChatRowsUnavailable {
        return new ChatRowsUnavailable("The chat's rows are unavailable.");
    }
}

export function chatTimelineFor(editorPlacement: () => string | undefined): ChatTimelineClient {
    async function rows(inboxId: string, beforeId: string | null): Promise<ChatRowsPageData> {
        const placement = editorPlacement();
        const answer = await load(chatRows, {
            inboxId,
            beforeId,
            ...(placement === undefined ? {} : { editorPlacement: placement }),
        });

        if (answer.status === "ok") {
            return answer.value;
        }

        if (beforeId !== null) {
            return rows(inboxId, null);
        }

        throw ChatRowsUnavailable.unreadable();
    }

    return { rows };
}

export const chatTimelineClient = chatTimelineFor(() => undefined);

/** Whether a card's parts hold a time that has not ended, so what it shows still runs. */
export function isRunning(node: DockNode | null): boolean {
    if (node === null) {
        return false;
    }

    if (node.type === "duration") {
        return node.finishedAt === null;
    }

    return "children" in node && node.children.some((child) => isRunning(child));
}

/** Entries in the order the chat shows them: by when they were made, then by id. */
function ordered(entries: Iterable<ChatEntryData>): ChatEntryData[] {
    return [...entries].sort((one, other) =>
        one.createdAt === other.createdAt
            ? one.id.localeCompare(other.id)
            : one.createdAt.localeCompare(other.createdAt),
    );
}

export type ChatTimelineView = {
    /** The entries this view shows, oldest first, each once. */
    entries: Ref<ChatEntryData[]>;
    /** The ids of the messages by others shown that the viewer has not read: the only ones a read names. */
    unreadShown: ComputedRef<string[]>;
    hasOlder: Ref<boolean>;
    loadOlder(): Promise<void>;
    /** Whether this view lost the chat: it was removed, left or the chat closed. */
    accessEnded: Ref<boolean>;
};

/**
 * One chat view's entries: the newest page it opened with, every newer read of the window merged in by id, and the
 * older pages read on request. A changed entry, such as an answered question, replaces the one held under its id.
 */
export function useChatTimeline(
    conversation: Ref<ConversationData | undefined>,
    client: ChatTimelineClient = chatTimelineClient,
): ChatTimelineView {
    const held = new Map<string, ChatEntryData>();
    const entries = shallowRef<ChatEntryData[]>([]);
    const hasOlder = ref(false);
    const accessEnded = ref(false);
    let shownInboxId: string | undefined;

    function merge(incoming: ChatEntryData[]): void {
        incoming.forEach((entry) => held.set(entry.id, entry));
        entries.value = ordered(held.values());
    }

    function restart(opened: ConversationData | undefined): void {
        held.clear();
        shownInboxId = opened?.inboxId;
        accessEnded.value = false;
        hasOlder.value = opened?.hasOlder ?? false;
        merge(opened?.entries ?? []);
    }

    /** The view lost the chat: its entries go, and every read still under way for it is ignored. */
    function end(): void {
        held.clear();
        shownInboxId = undefined;
        entries.value = [];
        hasOlder.value = false;
        accessEnded.value = true;
    }

    watch(
        () => conversation.value?.inboxId,
        () => restart(conversation.value),
        { immediate: true },
    );

    // A read of the window brings its newest page; each entry joins or replaces the one held under its id.
    watch(
        () => conversation.value?.entries,
        (page) => {
            const opened = conversation.value;

            if (opened === undefined || page === undefined) {
                return;
            }

            if (shownInboxId !== opened.inboxId) {
                restart(opened);

                return;
            }

            merge(page);
        },
    );

    async function loadOlder(): Promise<void> {
        const inboxId = shownInboxId;
        const oldest = entries.value[0];

        if (inboxId === undefined || oldest === undefined || !hasOlder.value) {
            return;
        }

        const page = await client.rows(inboxId, oldest.id);

        if (shownInboxId !== inboxId) {
            return;
        }

        hasOlder.value = page.hasOlder;
        merge(page.entries);
    }

    const isFromAnother = (entry: ChatEntryData) => entry.author !== conversation.value?.viewer;
    const unreadShown = computed(() =>
        entries.value.flatMap((entry) => {
            const message = entry.message;

            if (message === undefined || !isFromAnother(entry) || message.isReadByViewer) {
                return [];
            }

            return [message.id];
        }),
    );

    // The live notice that this tab lost a chat ends the view of it at once, before the page is read again.
    const stopListening = onChatAccessEnded((inboxId) => {
        if (shownInboxId === inboxId) {
            end();
        }
    });
    onBeforeUnmount(stopListening);

    return { entries, unreadShown, hasOlder, loadOlder, accessEnded };
}
