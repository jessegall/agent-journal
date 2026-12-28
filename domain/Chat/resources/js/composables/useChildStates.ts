import { http } from "@inertiajs/vue3";
import { computed, onScopeDispose, shallowRef, watch, type ComputedRef } from "vue";
import type { StartedAgentStateData } from "@generated/types/chat";
import { CHANGES } from "@shared/actionChanges";
import { requestedNames } from "@shared/automaticRequests";
import { useViewerEvent } from "@shared/useViewerEvent";
import { useConversationHost } from "../conversationHost";

const STATE_SHOWN = ".ChildStateShown";

/**
 * How the child agents of the chat do: what the page read, with each state that came in a broadcast since in its place.
 * One that came while the page was reading stays, as that read may be older.
 */
export function useChildStates(read: () => StartedAgentStateData[]): ComputedRef<StartedAgentStateData[]> {
    const { isWindow, nameOf } = useConversationHost();
    const name = nameOf("childStates");
    const shown = shallowRef<Record<string, StartedAgentStateData>>({});
    let newerIds = new Set<string>();

    watch(read, () => {
        shown.value = Object.fromEntries(Object.entries(shown.value).filter(([agentId]) => newerIds.has(agentId)));
    });

    onScopeDispose(
        http.onRequest((config) => {
            const names = requestedNames(config);

            if (names.includes(name) || (!isWindow && names.includes(CHANGES))) newerIds = new Set();

            return config;
        }),
    );

    useViewerEvent<{ state: StartedAgentStateData }>(STATE_SHOWN, ({ state }) => {
        newerIds.add(state.agentId);
        shown.value = { ...shown.value, [state.agentId]: state };
    });

    return computed(() => {
        const known = read();
        const isNew = (state: StartedAgentStateData): boolean => known.every(({ agentId }) => agentId !== state.agentId);

        return [...known.map((state) => shown.value[state.agentId] ?? state), ...Object.values(shown.value).filter(isNew)];
    });
}
