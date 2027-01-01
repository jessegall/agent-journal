import { computed, type ComputedRef } from "vue";
import { router } from "@inertiajs/vue3";
import { useViewerEvent } from "@shared/useViewerEvent";
import type { TalkMessageData } from "@generated/types/chat";
import { useArrivals } from "./useArrivals";

const NARRATION_SHOWN = ".StartedAgentNarrationShown";

type NarrationShown = { agentId: string; message?: TalkMessageData };

/**
 * The talk with a child agent with the lines of narration that came since it was read: each broadcast brings its line,
 * so nothing is asked for, but for one too big to send.
 */
export function useTalkArrivals(
    agentId: () => string,
    messages: () => TalkMessageData[],
): ComputedRef<TalkMessageData[]> {
    const arrived = useArrivals<TalkMessageData>("childMessages", messages);

    useViewerEvent<NarrationShown>(NARRATION_SHOWN, (shown) => {
        if (shown.agentId !== agentId()) return;

        if (shown.message === undefined) router.reload({ only: ["childMessages"] });
        else arrived.value = [...arrived.value, shown.message];
    });

    return computed(() => {
        const read = new Set(messages().map(({ id }) => id));

        return [...messages(), ...arrived.value.filter(({ id }) => !read.has(id))];
    });
}
