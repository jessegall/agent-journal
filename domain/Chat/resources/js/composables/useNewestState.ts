import { shallowRef, watch, type ShallowRef } from "vue";
import type { ChatRunMomentData } from "@generated/types/chat";

type AtMoment = { moment: ChatRunMomentData | null };

/**
 * The newest of the values a chat was given: one read before the value shown, such as a broadcast that arrives late, is
 * left out. Another chat starts anew.
 */
export function useNewestState<T extends AtMoment>(chatKey: () => string, read: () => T): Readonly<ShallowRef<T>> {
    const newest = shallowRef(read()) as ShallowRef<T>;

    watch([chatKey, read], ([key, value], [keyBefore]) => {
        if (key === keyBefore && isOlder(value.moment, newest.value.moment)) return;

        newest.value = value;
    });

    return newest;
}

/** Whether the first was read before the second: an earlier run, an earlier call of it, or still in the turn. */
function isOlder(moment: ChatRunMomentData | null, shown: ChatRunMomentData | null): boolean {
    if (!moment || !shown) return false;
    if (moment.runId !== shown.runId) return moment.runId < shown.runId;
    if (moment.call !== shown.call) return moment.call < shown.call;

    return shown.isOver && !moment.isOver;
}
