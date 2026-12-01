// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import type { AgentToolCallRowData } from "@library/CoreTypes";

type Read = { key: string; input: Record<string, string> };
type Answer = { status: "ok"; value: unknown } | { status: "unavailable" };
const reads: Read[] = [];
let logAnswer: () => Answer;
let callAnswer: () => Answer;

vi.mock("@library/loaders", () => ({
    load: async (loader: { key: string }, input: Record<string, string>) => {
        reads.push({ key: loader.key, input });

        return loader.key === "web.agent-tool-calls" ? logAnswer() : callAnswer();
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
        milliseconds: 1204,
        calledAt: "2026-12-02T10:15:07+00:00",
        ...facts,
    };
}

function logOf(calls: AgentToolCallRowData[]): () => Answer {
    return () => ({ status: "ok", value: { agentName: "Ada", calls } });
}

async function openPanel() {
    const panel = mount(AgentToolLog, { props: { recordKey: "agent-1" }, attachTo: document.body });
    await flushPromises();

    return panel;
}

describe("AgentToolLog panel", () => {
    beforeEach(() => {
        reads.length = 0;
        logAnswer = logOf([]);
        callAnswer = () => ({ status: "ok", value: { arguments: '{"task":7}', answer: '{"done":true}' } });
        document.body.innerHTML = "";
    });

    afterEach(() => vi.useRealTimers());

    it("lists the calls collapsed under the agent's name: tool, refusal code and duration", async () => {
        const refused = call("call-2", { tool: "plan_ready", outcome: "not_entitled", isRefused: true });
        logAnswer = logOf([refused, call("call-1")]);

        const panel = await openPanel();

        expect(panel.text()).toContain("Ada's tool calls, newest first");
        const lines = panel.findAll("[data-tool-call]");
        expect(lines).toHaveLength(2);
        expect(lines[0]?.get("[data-tool-call-refused]").text()).toBe("not_entitled");
        expect(lines[1]?.text()).toContain("1,204 ms");
        expect(panel.find("[data-tool-call-detail]").exists()).toBe(false);
        expect(reads).toEqual([{ key: "web.agent-tool-calls", input: { agentId: "agent-1" } }]);
    });

    it("opens a call to its arguments and answer as highlighted JSON, and closes it again", async () => {
        logAnswer = logOf([call("call-1")]);
        const panel = await openPanel();
        const line = panel.get("[data-tool-call] button");

        await line.trigger("click");
        await flushPromises();

        expect(line.attributes("aria-expanded")).toBe("true");
        expect(reads[1]).toEqual({ key: "web.agent-tool-call", input: { agentId: "agent-1", callId: "call-1" } });
        const json = panel.get('[data-tool-call-json="arguments"]');
        expect(json.text()).toBe('{  "task": 7}');
        expect(json.get('[data-json-piece="key"]').text()).toBe('"task"');
        expect(json.get('[data-json-piece="number"]').classes()).toContain("text-sx-num");
        expect(panel.get('[data-tool-call-json="answer"] [data-json-piece="literal"]').text()).toBe("true");

        await line.trigger("click");
        expect(panel.find("[data-tool-call-detail]").exists()).toBe(false);
    });

    it("shows a long tool name whole once opened, and says so when a call could not be read", async () => {
        const longName = "task_overview_with_children_linked_documents_and_open_questions";
        logAnswer = logOf([call("call-1", { tool: longName })]);
        callAnswer = () => ({ status: "unavailable" });
        const panel = await openPanel();

        await panel.get("[data-tool-call] button").trigger("click");
        await flushPromises();

        expect(panel.get("[data-tool-call-name]").text()).toBe(longName);
        expect(panel.find("[data-tool-call-detail] [role=alert]").exists()).toBe(true);
    });

    it("says so when the agent made no tool calls yet", async () => {
        const panel = await openPanel();

        expect(panel.get("[data-tool-log-empty]").text()).toContain("Ada");
    });

    it("offers Try again when the log could not be read, which reads it anew", async () => {
        logAnswer = () => ({ status: "unavailable" });
        const panel = await openPanel();

        expect(panel.find("[data-tool-log-unreadable]").exists()).toBe(true);
        logAnswer = logOf([call("call-1")]);
        await panel.get("[data-tool-log-retry]").trigger("click");
        await flushPromises();

        expect(panel.findAll("[data-tool-call]")).toHaveLength(1);
    });

    it("keeps newer calls behind New calls while the list is scrolled down, and shows them on its click", async () => {
        vi.useFakeTimers({ toFake: ["setInterval", "clearInterval"] });
        logAnswer = logOf([call("call-1")]);
        const panel = await openPanel();
        const body = panel.get<HTMLElement>("[data-tool-log]").element;
        Object.defineProperty(body, "scrollTop", { value: 120, writable: true, configurable: true });

        logAnswer = logOf([call("call-2"), call("call-1")]);
        await vi.advanceTimersByTimeAsync(10_000);
        await flushPromises();

        expect(panel.findAll("[data-tool-call]")).toHaveLength(1);
        await panel.get("[data-tool-log-new-calls]").trigger("click");

        expect(panel.findAll("[data-tool-call]")).toHaveLength(2);
        expect(panel.find("[data-tool-log-new-calls]").exists()).toBe(false);
    });

    it("asks its owner to close it", async () => {
        const panel = await openPanel();

        await panel.get('button[aria-label="Close Recent activity"]').trigger("click");

        expect(panel.emitted("close")).toHaveLength(1);
    });
});
