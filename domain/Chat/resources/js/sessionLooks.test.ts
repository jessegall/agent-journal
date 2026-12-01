// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import Status from "@library/Status";
import type { SessionActivityStatus } from "@library/CoreTypes";
import { chatAgent, chatAgentStatus } from "./testing/chatAgent";
import type { AgentState } from "@library/DriverMark";
import { agentStateOf, agentStates, driverOf, sessionLooks } from "./sessionLooks";

function shown(state: SessionActivityStatus) {
    return mount(Status, { props: { state: sessionLooks[state] } });
}

describe("sessionLooks", () => {
    it("spins only while the agent starts, works or is verified", () => {
        const spinning = (Object.keys(sessionLooks) as SessionActivityStatus[]).filter((state) =>
            shown(state).find(".spinner").exists(),
        );

        expect(spinning.sort()).toEqual(["starting", "verifying", "working"]);
    });

    it("shows an idle agent with the hollow mark and an unknown one with its own word, never a spinner", () => {
        const idle = shown("idle");
        const unknown = shown("unknown");

        expect(idle.text()).toBe("Open");
        expect(unknown.text()).toBe("Unknown");
        expect(unknown.find(".spinner").exists()).toBe(false);
    });
});

describe("agentStates", () => {
    const expected: Record<SessionActivityStatus, AgentState> = {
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

    it.each(Object.entries(expected))("maps %s to %s", (status, state) => {
        expect(agentStates[status as SessionActivityStatus]).toBe(state);
    });

    it("maps every session state to exactly one agent state", () => {
        expect(Object.keys(agentStates).sort()).toEqual(Object.keys(sessionLooks).sort());
    });

    it("reads an agent with an open question or a terminal prompt as waiting, but a failed one stays failed", () => {
        const working = chatAgentStatus("working", "Working");
        const failed = chatAgentStatus("failed", "Failed");

        expect(agentStateOf(chatAgent("1", "Agent 1", { status: working, waitsOnYou: true }))).toBe("waiting");
        expect(agentStateOf(chatAgent("2", "Agent 2", { needsAttention: true }))).toBe("waiting");
        expect(agentStateOf(chatAgent("3", "Agent 3", { status: failed, waitsOnYou: true }))).toBe("failed");
        expect(agentStateOf(chatAgent("4", "Agent 4", { status: working }))).toBe("working");
    });

    it("marks an agent whose session ended with the driver of its latest conversation", () => {
        const running = chatAgent("agent-1", "Running", { sessionDriver: "codex" });
        const ended = chatAgent("agent-2", "Ended", {
            sessionDriver: null,
            conversations: [{ id: "conversation-2", driver: "codex", startedAt: "2026-12-01T03:00:00Z" }],
        });
        const neverRan = chatAgent("agent-3", "New", { sessionDriver: null, conversations: [] });

        expect([driverOf(running), driverOf(ended), driverOf(neverRan)]).toEqual(["codex", "codex", null]);
    });
});
