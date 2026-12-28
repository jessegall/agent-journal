import { ref, watch, type ComputedRef } from "vue";
import type { ProcessItemData } from "@/generated/types/core";
import { readProcessLines, useProcessLines } from "@shared/processProgress";

/**
 * What a process of a list printed, once its row is open: followed while it runs, and read one last time when it ended. A
 * closed row asks for nothing and keeps what it had.
 */
export function useProcessOutput(process: () => ProcessItemData, isOpen: () => boolean): ComputedRef<string | null> {
    const printed = ref<string | null>(null);
    const output = useProcessLines(followedId, () => printed.value);

    watch(output, (lines) => (printed.value = lines));
    watch(() => isOpen() && process().hasEnded, readEnd, { immediate: true });

    function followedId(): string | null {
        return isOpen() && !process().hasEnded ? process().id : null;
    }

    async function readEnd(isShown: boolean): Promise<void> {
        if (isShown) printed.value = (await readProcessLines(process().id)) ?? printed.value;
    }

    return output;
}
