import { computed, shallowRef, watch, type ComputedRef } from "vue";
import type { StartedAgentStateData } from "@generated/types/chat";
import { useViewerEvent } from "@shared/useViewerEvent";

const STATE_SHOWN = ".ChildStateShown";

/**
 * How the child agents of the chat do: what the page read, with each state that came in a broadcast since in its place.
 */
export function useChildStates(read: () => StartedAgentStateData[]): ComputedRef<StartedAgentStateData[]> {
    const shown = shallowRef<Record<string, StartedAgentStateData>>({});

    watch(read, () => (shown.value = {}));

    useViewerEvent<{ state: StartedAgentStateData }>(STATE_SHOWN, ({ state }) => {
        shown.value = { ...shown.value, [state.agentId]: state };
    });

    return computed(() => {
        const known = read();
        const isNew = (state: StartedAgentStateData): boolean => known.every(({ agentId }) => agentId !== state.agentId);

        return [...known.map((state) => shown.value[state.agentId] ?? state), ...Object.values(shown.value).filter(isNew)];
    });
}
