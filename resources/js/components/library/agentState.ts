/** The four states an agent's mark and the dot above the composer show. */
export type AgentState = "idle" | "working" | "waiting" | "failed";

/** The word each agent state reads as: the mark's accessible label and the dot's word. */
export const agentStateWords: Record<AgentState, string> = {
    idle: "Idle",
    working: "Working",
    waiting: "Waiting on you",
    failed: "Failed",
};
