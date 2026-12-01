// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { AgentToolCallRowData } from "@library/CoreTypes";

type Read = { key: string; input: Record<string, string> };
const reads: Read[] = [];
let calls: AgentToolCallRowData[] = [];

vi.mock("@library/loaders", () => ({
    load: async (loader: { key: string }, input: Record<string, string>) => {
        reads.push({ key: loader.key, input });

        if (loader.key === "web.agent-tool-calls") {
            return { status: "ok", value: { calls } };
        }

        return { status: "ok", value: { arguments: '{"title":"Fix it"}', answer: '{"task":7}' } };
    },
    LoaderCancelled: class extends Error {},
    webAgentToolCalls: { key: "web.agent-tool-calls", prop: "load_web_agent_tool_calls" },
    webAgentToolCall: { key: "web.agent-tool-call", prop: "load_web_agent_tool_call" },
}));

const { default: AgentToolLog } = await import("./AgentToolLog.vue");

function call(id: string, facts: Partial<AgentToolCallRowData> = {}): AgentToolCallRowData {
    return {
        id,
        tool: "task_make",
        outcome: "ok",
        isRefused: false,
        milliseconds: 42,
        calledAt: "2026-12-02T10:15:00+00:00",
        ...facts,
    };
}

async function openLog() {
    const log = mount(AgentToolLog, { props: { agentId: "agent-1", agentName: "Agent 1" }, attachTo: document.body });
    await flushPromises();

    return log;
}

describe("AgentToolLog", () => {
    beforeEach(() => {
        reads.length = 0;
        calls = [];
        document.body.innerHTML = "";
    });

    it("lists the calls collapsed, with each tool, a refusal's code and the duration", async () => {
        calls = [call("call-2", { tool: "plan_ready", outcome: "refused", isRefused: true }), call("call-1")];

        await openLog();

        const lines = [...document.querySelectorAll("[data-tool-call]")].map((line) => line.textContent ?? "");
        expect(lines).toHaveLength(2);
        expect(lines[0]).toContain("plan_ready");
        expect(lines[0]).toContain("refused");
        expect(lines[1]).toContain("42 ms");
        expect(document.querySelector("[data-tool-call-detail]")).toBeNull();
        expect(reads).toEqual([{ key: "web.agent-tool-calls", input: { agentId: "agent-1" } }]);
    });

    it("opens a call to show its arguments and answer as JSON, and closes it again", async () => {
        calls = [call("call-1")];
        await openLog();
        const line = document.querySelector<HTMLButtonElement>("[data-tool-call] button");

        line?.click();
        await flushPromises();
        expect(reads[1]).toEqual({ key: "web.agent-tool-call", input: { agentId: "agent-1", callId: "call-1" } });
        expect(document.querySelector("[data-tool-call-arguments]")?.textContent).toBe('{\n  "title": "Fix it"\n}');
        expect(document.querySelector("[data-tool-call-answer]")?.textContent).toBe('{\n  "task": 7\n}');

        line?.click();
        await flushPromises();
        expect(document.querySelector("[data-tool-call-detail]")).toBeNull();
    });

    it("says so when the agent made no tool calls yet", async () => {
        await openLog();

        expect(document.querySelector("[data-tool-log-empty]")).not.toBeNull();
    });
});
