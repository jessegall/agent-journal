import { computed, onMounted, ref, watch, type WritableComputedRef } from "vue";
import { keepStoredJson, readStoredJson } from "@shared/browserStorage";
import { useStoredChoice } from "@shared/useStoredChoice";
import type { ChatSubagentData } from "@generated/types/chat";

/** The tabs of a subagent's view, in their order. */
export const SUBAGENT_TABS = ["overview", "chat", "activity", "files", "terminal"] as const;

export type SubagentTab = (typeof SUBAGENT_TABS)[number];

const TAB_KEY = "chat-subagent-tab";
const SEEN_KEY = "chat-subagents-seen";
const SEEN_LIMIT = 100;

/**
 * The open tab of a subagent's view: the one the viewer used last, for every subagent alike, but the overview for one
 * that finished since the viewer last saw it, as its report stands there.
 */
export function useSubagentTab(subagent: () => ChatSubagentData): WritableComputedRef<SubagentTab> {
    const chosen = useStoredChoice(TAB_KEY, SUBAGENT_TABS);
    const isReportNew = ref(false);

    const finish = computed(() => {
        const { key, changedAt, reportHtml } = subagent();

        return reportHtml === null ? null : `${key}@${changedAt}`;
    });

    onMounted(() => {
        isReportNew.value = finish.value !== null && !seenFinishes().includes(finish.value);
        keepSeen(finish.value);
    });

    watch(finish, keepSeen);

    return computed({
        get: () => (isReportNew.value ? "overview" : chosen.value),
        set: (tab) => {
            isReportNew.value = false;
            chosen.value = tab;
        },
    });
}

function seenFinishes(): string[] {
    return readStoredJson("local", SEEN_KEY, (seen) => (Array.isArray(seen) ? seen.map(String) : null)) ?? [];
}

function keepSeen(finish: string | null): void {
    if (finish === null) return;

    const others = seenFinishes().filter((seen) => seen !== finish);

    keepStoredJson("local", SEEN_KEY, [finish, ...others].slice(0, SEEN_LIMIT));
}
