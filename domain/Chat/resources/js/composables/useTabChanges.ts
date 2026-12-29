import { computed, type ComputedRef } from "vue";
import { useViewerEvent } from "@shared/useViewerEvent";
import { useArrivals } from "./useArrivals";
import type { ChatLayoutData, ChatTabData, ChatTabStandingData } from "@generated/types/chat";

const COUNT_SHOWN = ".ChatTabCountShown";

const STANDING_SHOWN = ".ChatTabStandingShown";

/** What changed in the tab of one chat. */
type TabChange = { inboxId: string } & ({ count: number } | { standing: ChatTabStandingData });

/**
 * The tabs of the open chats with what changed in them since the page read them: how many messages are unread and what
 * the agent does. Each change comes from the server by itself, so the list is not read again for it.
 */
export function useTabChanges(layout: () => ChatLayoutData): ComputedRef<ChatTabData[]> {
    const changes = useArrivals<TabChange>("layout", () => layout().tabs);

    useViewerEvent<TabChange>(COUNT_SHOWN, take);
    useViewerEvent<TabChange>(STANDING_SHOWN, take);

    function take(change: TabChange): void {
        const others = changes.value.filter(
            (other) => other.inboxId !== change.inboxId || "count" in other !== "count" in change,
        );

        changes.value = [...others, change];
    }

    // The messages of the open chat are read as they come, so its tab counts none.
    function withChanges(tab: ChatTabData): ChatTabData {
        const ofTab = changes.value.filter(({ inboxId }) => inboxId === tab.key);

        return ofTab.reduce((shown, change) => {
            if ("standing" in change) return { ...shown, ...change.standing };

            return { ...shown, count: tab.key === layout().currentKey ? 0 : change.count };
        }, tab);
    }

    return computed(() => layout().tabs.map(withChanges));
}
