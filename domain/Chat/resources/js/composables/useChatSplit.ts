import { computed, ref } from "vue";
import type { ComputedRef } from "vue";
import { useSidePanels } from "@shared/sidePanels";
import type { AgentPanel, ChatBesidePanel } from "@generated/types/chat";

/**
 * A record shown beside the chat: its record type and key, as a side panel would show it.
 */
export type SplitRecord = { recordType: string; recordKey: string; label: string };

/**
 * An agent's panels the chat shows beside it, each with its record type and label.
 */
export const AGENT_PANELS: Record<AgentPanel, { recordType: string; label: string }> = {
    terminal: { recordType: "chat.agent-terminal", label: "Terminal" },
    activity: { recordType: "chat.agent-tool-log", label: "Recent activity" },
};

/**
 * The record of the agent's panel the page's address opens beside the chat, such as the Agents page's Terminal.
 */
export function agentPanelRecord(beside: ChatBesidePanel): SplitRecord {
    const panel = AGENT_PANELS[beside.panel];

    return { recordType: panel.recordType, recordKey: beside.agentId, label: panel.label };
}

const NARROWEST_SPLIT = 760;

const shown = ref<SplitRecord | null>(null);

/**
 * The record the chat page shows beside the chat. Another record opened from the chat takes its place, and a window
 * too narrow for two shows it as a side panel instead.
 */
export function useChatSplit(): {
    shown: ComputedRef<SplitRecord | null>;
    open(record: SplitRecord): void;
    close(): void;
    toPanel(): void;
} {
    const { open: openPanel } = useSidePanels();

    function open(record: SplitRecord): void {
        if (window.innerWidth < NARROWEST_SPLIT) {
            openPanel(record.recordType, record.recordKey, record.label);

            return;
        }

        shown.value = record;
    }

    function toPanel(): void {
        const record = shown.value;
        shown.value = null;

        if (record !== null) openPanel(record.recordType, record.recordKey, record.label);
    }

    return { shown: computed(() => shown.value), open, close: () => (shown.value = null), toPanel };
}
