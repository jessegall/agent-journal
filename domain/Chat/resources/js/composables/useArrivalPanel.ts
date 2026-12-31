import { watch } from "vue";
import { visitAutomatically } from "@shared/automaticRequests";
import { useFullScreen } from "@shared/fullScreen";
import { useMediaMatch } from "@shared/useMediaMatch";
import type { PagePanelData } from "@generated/types/core";
import type { ChatEntry } from "../chatEntries";

/** Wide enough for the panel to stand beside the chat, instead of over it. */
const BESIDE = "(min-width: 64rem)";

/** The chats whose panel the viewer closed after their last message, kept across the pages of a chat. */
const closedChats = new Set<string>();

/**
 * Opens the panel beside a chat on what an agent just made, such as a task. A panel that shows something stays as it is,
 * and one the viewer closed stays closed until they write again.
 */
export function useArrivalPanel(
    chatKey: () => string,
    panel: () => PagePanelData,
): {
    openArrival: (arrived: readonly ChatEntry[]) => void;
    allowOpening: () => void;
} {
    const isBeside = useMediaMatch(BESIDE);
    const { isFullScreen } = useFullScreen();

    function openArrival(arrived: readonly ChatEntry[]): void {
        const href = arrived.map(panelHrefOf).findLast((address) => address !== null);

        const isPanelFree = isBeside.value && panel().openKey === undefined && !closedChats.has(chatKey());

        // Opening a panel goes to another address, which ends full screen.
        if (!href || !isPanelFree || isFullScreen.value) return;

        visitAutomatically(href, { preserveScroll: true, preserveState: true });
    }

    function allowOpening(): void {
        closedChats.delete(chatKey());
    }

    watch(
        () => [chatKey(), panel().openKey] as const,
        ([chat, open], [chatBefore, openBefore]) => {
            if (chat === chatBefore && open === undefined && openBefore !== undefined) closedChats.add(chat);
        },
    );

    return { openArrival, allowOpening };
}

/** Where the entry opens a closed panel; null for one that opens nothing. */
function panelHrefOf(entry: ChatEntry): string | null {
    return "panelHref" in entry ? entry.panelHref : null;
}
