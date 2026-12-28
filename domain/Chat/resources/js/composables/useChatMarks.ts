import { router } from "@inertiajs/vue3";
import { watch, type Ref } from "vue";
import { AUTOMATIC, CAUSE_HEADER } from "@shared/automaticRequests";
import { useDialog } from "@shared/useDialog";
import type { ChatCardEntryData, ChatMarkEntryData, ChatShowPage, DockItemData } from "@generated/types/chat";
import type { ChatEntry } from "../chatEntries";
import { useConversationHost } from "../conversationHost";
import { useCardPlaces } from "./useCardPlaces";

type ChatMarkOptions = {
    props: Pick<ChatShowPage, "conversation" | "dock" | "newestEntries">;
    entries: () => readonly ChatEntry[];
    isAtEnd: Ref<boolean>;
    messageLog: Ref<HTMLElement | null>;
    entriesBox: Ref<HTMLElement | null>;
};

/** Opens a mark and keeps its dialog and any docked cards current with the conversation. */
export function useChatMarks({ props, entries, isAtEnd, messageLog, entriesBox }: ChatMarkOptions) {
    const { nameOf } = useConversationHost();
    const cards = useCardPlaces({
        list: messageLog,
        content: entriesBox,
        dock: () => props.dock,
        entries,
        isAtEnd,
        seen: closeSeen,
        lost: readAgain,
    });
    const dialog = useDialog();

    watch(() => props.newestEntries, readOpenMark);
    watch(() => props.dock, readOpenMark);
    // The broadcast of a step changes its line alone, without a read of the entries.
    watch(openedMark, (changed, before) => {
        if (changed !== undefined && changed.id === before?.id) readOpenMark();
    });

    function readAgain(entry: ChatCardEntryData): void {
        router.reload({
            only: [nameOf("entries")],
            data: { entries: `around:${entry.position}` },
            preserveUrl: true,
            preserveErrors: true,
        });
    }

    /** Closes the docked card of a record whose end the reader has seen in the chat. */
    function closeSeen({ close }: DockItemData): void {
        if (!close || !props.conversation.mayWrite || close.href === null) return;

        router.visit(close.href, {
            method: close.method,
            only: [nameOf("dock")],
            headers: { [CAUSE_HEADER]: AUTOMATIC },
            async: true,
            showProgress: false,
            preserveScroll: true,
            preserveState: true,
            preserveUrl: true,
        });
    }

    function openMark(id: string): void {
        const found = markOf(id);

        if (!found) return;

        if (found.href !== null) {
            router.visit(found.href, { preserveScroll: true, preserveState: true });

            return;
        }

        dialog.open(
            { ...props.conversation.markDialog, recordId: id },
            { title: found.text, props: () => ({ mark: markOf(id) ?? found }) },
        );
    }

    function openedMark(): ChatMarkEntryData | undefined {
        return markOf(dialog.opened.value?.reference.recordId);
    }

    function markOf(id: string | null | undefined): ChatMarkEntryData | undefined {
        return entries()
            .filter((entry) => entry.type === "mark")
            .find((entry) => entry.id === id);
    }

    function readOpenMark(): void {
        if (dialog.opened.value?.reference.key === props.conversation.markDialog.key) dialog.reload();
    }

    return { ...cards, openMark, readAgain };
}
