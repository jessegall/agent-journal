import type { ComputedRef } from "vue";
import type { StartedAgentStateData } from "@generated/types/chat";
import { useStatesInPlace } from "./useStatesInPlace";

/**
 * How the child agents of the chat do: what the page read, with each state that came in a broadcast since in its place.
 */
export function useChildStates(read: () => StartedAgentStateData[]): ComputedRef<StartedAgentStateData[]> {
    return useStatesInPlace(read, {
        value: "childStates",
        event: ".ChildStateShown",
        keyOf: ({ agentId }) => agentId,
        readSent: ({ state }: { state: StartedAgentStateData }) => ({ key: state.agentId, state }),
    });
}
