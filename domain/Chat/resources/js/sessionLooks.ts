import type { AgentOptionData } from "@generated/types/chat";
import type { SessionActivityStatus } from "@library/CoreTypes";
import type { AgentState } from "@library/DriverMark";
import type { StatusState } from "@library/Status";

/**
 * Each session state as the kit's Status shows it: a spinner only while the agent starts, works or is verified, a hollow
 * dot otherwise, unknown with its own word, an alert when refused. The tabs, the agent row and the chat list draw the
 * same mark for the same state.
 */
export const sessionLooks: Record<SessionActivityStatus, StatusState> = {
    stopped: "stopped",
    starting: "connecting",
    working: "working",
    idle: "open",
    stopping: "stopped",
    interrupting: "interrupted",
    failed: "failed",
    refused: "failed",
    "waiting-for-sign-in": "not-signed-in",
    unknown: "unknown",
    retired: "ended",
    verifying: "connecting",
    unverified: "open",
};

/**
 * Each session state as one of the four agent states; a state the journal cannot show yet reads as idle.
 */
export const agentStates: Record<SessionActivityStatus, AgentState> = {
    idle: "idle",
    stopped: "idle",
    stopping: "idle",
    unverified: "idle",
    unknown: "idle",
    retired: "idle",
    starting: "working",
    working: "working",
    verifying: "working",
    interrupting: "working",
    "waiting-for-sign-in": "waiting",
    failed: "failed",
    refused: "failed",
};

/**
 * The agent's state: failed when its session failed, waiting while a question of it waits for you or its terminal
 * holds a prompt only you can answer, otherwise what its session state shows.
 */
export function agentStateOf(agent: Pick<AgentOptionData, "status" | "waitsOnYou" | "needsAttention">): AgentState {
    const state = agentStates[agent.status.sessionState];

    if (state !== "failed" && (agent.waitsOnYou || agent.needsAttention)) {
        return "waiting";
    }

    return state;
}

/**
 * The driver the agent's mark shows: its session's, or once the session ended the driver of its latest conversation, so
 * the mark stays the same between sessions; none for an agent that never ran.
 */
export function driverOf(agent: AgentOptionData): string | null {
    return agent.sessionDriver ?? agent.conversations[0]?.driver ?? null;
}
