import type { ComputedRef } from "vue";
import type { AgentMessageStateData } from "@generated/types/chat";
import { useStatesInPlace } from "./useStatesInPlace";

interface SentState {
    inboxId: string;
    state: AgentMessageStateData | null;
}

/**
 * What the agents do that the agent of the chat writes with: what the page read, with each state that came in a broadcast
 * since in its place. Agents that neither work nor are done have none.
 */
export function useAgentMessageStates(read: () => AgentMessageStateData[]): ComputedRef<AgentMessageStateData[]> {
    return useStatesInPlace(read, {
        value: "agentMessageStates",
        event: ".AgentMessageStateShown",
        keyOf: ({ inboxId }) => inboxId,
        readSent: ({ inboxId, state }: SentState) => ({ key: inboxId, state }),
    });
}
