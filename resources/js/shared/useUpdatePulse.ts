import { computed, type ComputedRef } from "vue";
import { runTime } from "@shared/format";
import { useNow } from "@shared/useNow";
import type { UpdateBarData } from "@/generated/types/core";

const TICK_MILLISECONDS = 1000;

/**
 * What a running update does, and the time its step has taken, counted by the browser.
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

    const news = computed(() => bar()?.detail ?? "");

    return { elapsed, news };
}
