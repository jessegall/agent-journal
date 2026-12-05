import { describe, expect, it } from "vitest";
import type { SessionActivityStatus } from "@shared/CoreTypes";
import { chatAgent, chatAgentStatus } from "./testing/chatAgent";
import type { AgentState } from "@components/display/agentState";
import { agentStateOf, agentStates, driverOf } from "./sessionStyles";


describe("agentStates", () => {
    const expected: Record<SessionActivityStatus, AgentState> = {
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

    it.each(Object.entries(expected))("maps %s to %s", (status, state) => {
        expect(agentStates[status as SessionActivityStatus]).toBe(state);
    });


    it("reads an agent with an open question as waiting, but a failed one stays failed", () => {
        const working = chatAgentStatus("working", "Working");
        const failed = chatAgentStatus("failed", "Failed");

        expect(agentStateOf(chatAgent("1", "Agent 1", { status: working, waitsOnYou: true }))).toBe("waiting");
        expect(agentStateOf(chatAgent("3", "Agent 3", { status: failed, waitsOnYou: true }))).toBe("failed");
        expect(agentStateOf(chatAgent("4", "Agent 4", { status: working }))).toBe("working");
    });

    it("marks an agent with the driver of its session, and one with no session with none", () => {
        const running = chatAgent("agent-1", "Running", { sessionDriver: "codex" });
        const idle = chatAgent("agent-2", "Idle", { sessionDriver: null });

        expect([driverOf(running), driverOf(idle)]).toEqual(["codex", null]);
    });
});
