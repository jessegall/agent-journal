// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { SessionActivityStatus } from "@library/CoreTypes";
import type { SubagentData } from "@generated/types/chat";

const reads: { key: string; input: Record<string, unknown> }[] = [];
let children: SubagentData[] = [];

function child(id: string, name: string, sessionState: SessionActivityStatus, label: string): SubagentData {
    return {
        id,
        name,
        status: {
            sessionState,
            isStartRefused: false,
            label,
            reason: null,
            remedy: null,
            commandOutcome: null,
            observationAgeSeconds: null,
            actions: [],
            isProcessConfirmed: false,
        },
        sessionDriver: "claude",
        childCount: 0,
    };
}

vi.mock("@library/loaders", () => ({
    load: async (loader: { key: string }, input: Record<string, unknown>) => {
        reads.push({ key: loader.key, input });

        if (loader.key === "chat.subagent-chat") return { status: "ok", value: { entries: [], hasOlder: false } };

        return { status: "ok", value: { children } };
    },
    LoaderCancelled: class extends Error {},
    chatSubagents: { key: "chat.subagents", prop: "load_chat_subagents" },
    chatSubagentChat: { key: "chat.subagent-chat", prop: "load_chat_subagent_chat" },
    webAgentToolCalls: { key: "web.agent-tool-calls", prop: "load_web_agent_tool_calls" },
    webAgentToolCall: { key: "web.agent-tool-call", prop: "load_web_agent_tool_call" },
}));

const { default: AgentsAtWork } = await import("./AgentsAtWork.vue");
const { default: AgentsAtWorkButton } = await import("../pages/chat/partials/AgentsAtWorkButton.vue");

describe("AgentsAtWork", () => {
    it("lists the agent's children with their status and opens a child when one is chosen", async () => {
        children = [child("reader", "Reader", "working", "Working"), child("checker", "Checker", "stopped", "Stopped")];
        const panel = mount(AgentsAtWork, { props: { recordKey: "lead" } });
        await flushPromises();

        expect(panel.findAll("[data-agent-row]").map((row) => row.text())).toEqual(["ReaderWorking", "CheckerStopped"]);
        await panel.get('[data-agent-row="checker"] button').trigger("click");
        await flushPromises();
        expect(panel.get("[data-agent-detail]").attributes("data-agent-detail")).toBe("checker");
        expect(reads.map((read) => read.key)).toContain("chat.subagent-chat");
        expect(reads[0]?.input).toEqual({ agentId: "lead" });
    });

    it("says so when the agent dispatched none", async () => {
        children = [];
        const panel = mount(AgentsAtWork, { props: { recordKey: "lead" } });
        await flushPromises();

        expect(panel.text()).toContain("No agents at work");
    });
});

describe("AgentsAtWorkButton", () => {
    it("hides while the agent dispatched none and shows how many children it has otherwise", async () => {
        children = [];
        const hidden = mount(AgentsAtWorkButton, { props: { agentId: "lead" } });
        await flushPromises();
        children = [child("reader", "Reader", "working", "Working")];
        const shown = mount(AgentsAtWorkButton, { props: { agentId: "lead" } });
        await flushPromises();

        expect([
            hidden.find("[data-agents-at-work-button]").exists(),
            shown.get("[data-agents-at-work-button]").text(),
        ]).toEqual([false, "Agents at work · 1"]);
    });

    it("appears once a child is dispatched after the chat opened", async () => {
        vi.useFakeTimers();
        children = [];
        const button = mount(AgentsAtWorkButton, { props: { agentId: "lead" } });
        await flushPromises();
        children = [child("reader", "Reader", "working", "Working")];
        await vi.advanceTimersByTimeAsync(5_000);
        await flushPromises();
        vi.useRealTimers();

        expect(button.get("[data-agents-at-work-button]").text()).toBe("Agents at work · 1");
    });
});
