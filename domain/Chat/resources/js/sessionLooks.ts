import type { AgentOptionData } from "@generated/types/chat";
import type { SessionActivityStatus } from "@shared/CoreTypes";
import type { AgentState } from "@components/display/agentState";

/**
 * Each session state as one of the four agent states; a state the journal cannot show yet reads as idle.
 */
export const agentStates: Record<SessionActivityStatus, AgentState> = {
    idle: "idle",
    stopped: "idle",
    stopping: "idle",
    unknown: "idle",
    retired: "idle",
    starting: "working",
    working: "working",
    interrupting: "working",
    "waiting-for-sign-in": "waiting",
    failed: "failed",
    refused: "failed",
};

/**
 * The agent's state: failed when its session failed, waiting while a question of it waits for you, otherwise what its
 * session state shows.
 */
export function agentStateOf(agent: Pick<AgentOptionData, "status" | "waitsOnYou">): AgentState {
    const state = agentStates[agent.status.sessionStatus];

    if (state !== "failed" && agent.waitsOnYou) {
        return "waiting";
    }

    return state;
}

/**
 * The driver the agent's mark shows: its session's; none for an agent with no session.
 */
export function driverOf(agent: AgentOptionData): string | null {
    return agent.sessionDriver;
}
