import { computed, type ComputedRef } from "vue";
import { runTime } from "@shared/format";
import { useNow } from "@shared/useNow";
import type { UpdateBarData } from "@/generated/types/core";

const TICK_MILLISECONDS = 1000;
const SILENT_MILLISECONDS = 60_000;

/**
 * The signs of life of a running update, counted by the browser: the time its step has taken, and the line for an
 * updater that wrote nothing for a minute in place of what it does.
 */
export function useUpdatePulse(bar: () => UpdateBarData | null): {
    elapsed: ComputedRef<string>;
    news: ComputedRef<string>;
} {
    const now = useNow(TICK_MILLISECONDS);

    function millisecondsSince(time: string): number {
        return Math.max(0, now.value.getTime() - new Date(time).getTime());
    }

    const elapsed = computed(() => {
        const startedAt = bar()?.startedAt;

        return startedAt ? runTime(millisecondsSince(startedAt)) : "";
    });

    const news = computed(() => {
        const update = bar();

        if (update?.heartbeatAt && millisecondsSince(update.heartbeatAt) > SILENT_MILLISECONDS) {
            return update.silentLabel ?? "";
        }

        return update?.detail ?? "";
    });

    return { elapsed, news };
}
