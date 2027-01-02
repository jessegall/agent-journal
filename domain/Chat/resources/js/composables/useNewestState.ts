import type { GlobalEvent } from "@inertiajs/core";
import { router } from "@inertiajs/vue3";
import { onScopeDispose, shallowRef, watch, type ShallowRef } from "vue";
import type { ChatRunMomentData } from "@generated/types/chat";

type AtMoment = { moment: ChatRunMomentData | null };

/** A broadcast that brings values of the page whole. */
type SentValues = { __inertia?: { props?: Record<string, Partial<AtMoment> | null> } };

/**
 * The newest of the values a chat was given under this name: one read before the value shown, such as a broadcast that
 * arrives late, is left out. Another chat starts anew.
 */
export function useNewestState<T extends AtMoment>(
    name: string,
    chatKey: () => string,
    read: () => T,
): Readonly<ShallowRef<T>> {
    const newest = shallowRef(read()) as ShallowRef<T>;
    const sent = new Map<string, ChatRunMomentData>();

    watch([chatKey, read], ([key, value], [keyBefore]) => {
        if (key === keyBefore && isOlder(value.moment, newest.value.moment)) return;

        newest.value = value;
    });

    // The page shows only the last of the values that arrive together, so an older one is refused before it gets there.
    function refuseOlder({ detail }: GlobalEvent<"live">): boolean {
        const moment = (detail.payload as SentValues | undefined)?.__inertia?.props?.[name]?.moment;

        if (!moment) return true;
        if (isOlder(moment, sent.get(detail.event) ?? null)) return false;

        sent.set(detail.event, moment);

        return true;
    }

    onScopeDispose(router.on("live", refuseOlder));

    return newest;
}

/** Whether the first was read before the second: an earlier run, an earlier call of it, or still in the turn. */
function isOlder(moment: ChatRunMomentData | null, shown: ChatRunMomentData | null): boolean {
    if (!moment || !shown) return false;
    if (moment.runId !== shown.runId) return moment.runId < shown.runId;
    if (moment.call !== shown.call) return moment.call < shown.call;

    return shown.isOver && !moment.isOver;
}
