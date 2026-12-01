import { computed, ref } from "vue";
import type { ComputedRef } from "vue";

/**
 * One side panel: the type of record it shows, whose owner ships its panel content, the record it shows, the
 * name a screen reader reads for it, and the element that had focus when it opened, which gets it back on close.
 */
export type SidePanel = { id: string; recordType: string; recordKey: string; label: string; opener: HTMLElement | null };

/**
 * A page that can show a record beside its own content, such as the chat page beside the chat, under the label of
 * the button that moves a panel there.
 */
export type BesideHost = { label: string; show(recordType: string, recordKey: string, label: string): void };

const panels = ref<SidePanel[]>([]);
const besideHost = ref<BesideHost | null>(null);

/**
 * Registers the page shown as the place a panel can move beside; the answer unregisters it as the page goes.
 */
export function offerBeside(host: BesideHost): () => void {
    besideHost.value = host;

    return () => {
        if (besideHost.value === host) besideHost.value = null;
    };
}

export function useBesideHost(): ComputedRef<BesideHost | null> {
    return computed(() => besideHost.value);
}

/**
 * The shell's stack of side panels: each new one lies on top, Back returns to a lower one and closes those above it,
 * and Close takes off the top one. Going to another page closes them all.
 */
export function useSidePanels(): {
    panels: ComputedRef<readonly SidePanel[]>;
    open(recordType: string, recordKey: string, label: string): void;
    closeFrom(index: number): void;
    closeTop(): void;
    closeAll(): void;
} {
    function open(recordType: string, recordKey: string, label: string): void {
        const top = panels.value[panels.value.length - 1];
        if (top?.recordType === recordType && top.recordKey === recordKey) return;

        const opener = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        panels.value = [...panels.value, { id: crypto.randomUUID(), recordType, recordKey, label, opener }];
    }

    function closeFrom(index: number): void {
        const closed = panels.value[index];
        panels.value = panels.value.slice(0, index);
        closed?.opener?.focus();
    }

    return {
        panels: computed(() => panels.value),
        open,
        closeFrom,
        closeTop: () => closeFrom(panels.value.length - 1),
        closeAll: () => closeFrom(0),
    };
}
