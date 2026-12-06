// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { reactive } from "vue";
import type { SessionActivityStatus } from "@shared/CoreTypes";
import type { SubagentData } from "@generated/types/chat";

const props = reactive<{ subagents: { children: SubagentData[] } }>({ subagents: { children: [] } });
vi.mock("@inertiajs/vue3", async (importOriginal) => ({
    ...(await importOriginal<typeof import("@inertiajs/vue3")>()),
    usePage: () => ({ props }),
}));

const reads: { key: string; input: Record<string, unknown> }[] = [];
let children: SubagentData[] = [];
const heldTasks = [{ id: "task-7", number: 7, title: "Read the code", status: "started", focusedBy: null, project: null }];

function child(id: string, name: string, sessionStatus: SessionActivityStatus, label: string): SubagentData {
    return {
        id,
        name,
        status: {
            sessionStatus,
            isStartRefused: false,
            label,
            reason: null,
            remedy: null,
            operation: null,
            commandOutcome: null,
            observationAgeSeconds: null,
            actions: [],
            isProcessConfirmed: false,
        },
        sessionDriver: "claude",
        childCount: 0,
    };
}

vi.mock("@shared/loaders", () => ({
    load: async (loader: { key: string }, input: Record<string, unknown>) => {
        reads.push({ key: loader.key, input });

        if (loader.key === "chat.subagent-chat") return { status: "ok", value: { entries: [], hasOlder: false } };
        if (loader.key === "tasks.agent-tasks") return { status: "ok", value: { items: heldTasks, total: 1, page: 1, lastPage: 1 } };

        return { status: "ok", value: { children } };
    },
    LoaderCancelled: class extends Error {},
    chatSubagents: { key: "chat.subagents", replyKey: "load_chat_subagents" },
    chatSubagentChat: { key: "chat.subagent-chat", replyKey: "load_chat_subagent_chat" },
    webAgentToolCalls: { key: "web.agent-tool-calls", replyKey: "load_web_agent_tool_calls" },
    tasksAgentTasks: { key: "tasks.agent-tasks", replyKey: "load_tasks_agent_tasks" },
    webAgentToolCall: { key: "web.agent-tool-call", replyKey: "load_web_agent_tool_call" },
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

    it("lists the tasks a chosen child holds on its Tasks tab", async () => {
        children = [child("reader", "Reader", "working", "Working")];
        const panel = mount(AgentsAtWork, { props: { recordKey: "lead" } });
        await flushPromises();
        await panel.get('[data-agent-row="reader"] button').trigger("click");
        await flushPromises();
        await panel.findAll('[role="tab"]')[2].trigger("click");
        await flushPromises();

        expect(panel.get("[data-subagent-tasks]").text()).toContain("Read the code");
        expect(reads.at(-1)).toEqual({ key: "tasks.agent-tasks", input: { agentId: "reader" } });
    });

    it("says so when the agent dispatched none", async () => {
        children = [];
        const panel = mount(AgentsAtWork, { props: { recordKey: "lead" } });
        await flushPromises();

        expect(panel.text()).toContain("No subagents");
    });
});

describe("AgentsAtWorkButton", () => {
    it("hides while the chat's agent dispatched none and shows how many children it has otherwise", async () => {
        props.subagents = { children: [] };
        const isHiddenShown = mount(AgentsAtWorkButton).find("[data-agents-at-work-button]").exists();
        props.subagents = { children: [child("reader", "Reader", "working", "Working")] };
        const shown = mount(AgentsAtWorkButton);

        expect(isHiddenShown).toBe(false);
        expect(shown.get("[data-agents-at-work-button]").text()).toBe("Subagents · 1");
    });

    it("appears once the page's live subagents name a child, reading nothing of its own", async () => {
        props.subagents = { children: [] };
        reads.length = 0;
        const button = mount(AgentsAtWorkButton);
        expect(button.find("[data-agents-at-work-button]").exists()).toBe(false);

        props.subagents = { children: [child("reader", "Reader", "working", "Working")] };
        await flushPromises();

        expect(button.get("[data-agents-at-work-button]").text()).toBe("Subagents · 1");
        expect(reads).toEqual([]);
    });
});
