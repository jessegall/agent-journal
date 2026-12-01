import { computed, ref } from "vue";
import type { ComputedRef } from "vue";
import { useSidePanels } from "@library/sidePanels";

/**
 * A record shown beside the chat: its record type and key, as a side panel would show it.
 */
export type SplitRecord = { recordType: string; recordKey: string; label: string };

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
