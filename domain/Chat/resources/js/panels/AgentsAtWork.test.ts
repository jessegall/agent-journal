// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { reactive } from "vue";
import type { SessionActivityStatus } from "@shared/CoreTypes";
import type { SubagentData } from "@generated/types/chat";

type Reload = { only: string[]; data: Record<string, unknown>; onSuccess: () => void };

const props = reactive<Record<string, unknown>>({ subagents: { children: [] } });
const reads: { key: string; data: Record<string, unknown> }[] = [];

// Each occurrence key answers with its own record, as the panel readers would.
function replyOf(key: string): unknown {
    if (key.startsWith("branchChat_")) return { entries: [], hasOlder: false };
    if (key.startsWith("agentTasks_")) return { items: heldTasks, total: 1, page: 1, lastPage: 1 };
    if (key.startsWith("agentToolCalls_")) return { agentName: "Reader", items: [] };

    return { children };
}

vi.mock("@inertiajs/vue3", async (importOriginal) => {
    const inertia = await importOriginal<typeof import("@inertiajs/vue3")>();

    return {
        ...inertia,
        usePage: () => ({ props }),
        router: Object.assign(Object.create(inertia.router), {
            replaceProp: (key: string, value: unknown) => (props[key] = value),
            reload: (options: Reload) => {
                options.only.forEach((key) => {
                    reads.push({ key, data: options.data });
                    props[key] = replyOf(key);
                });
                options.onSuccess();
            },
        }),
    };
});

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

const { default: AgentsAtWork } = await import("./AgentsAtWork.vue");
const { default: AgentsAtWorkButton } = await import("../pages/chat/partials/AgentsAtWorkButton.vue");

describe("AgentsAtWork", () => {
    beforeEach(() => {
        reads.length = 0;
    });

    it("lists the agent's children with their status and opens a child when one is chosen", async () => {
        children = [child("reader", "Reader", "working", "Working"), child("checker", "Checker", "stopped", "Stopped")];
        const panel = mount(AgentsAtWork, { props: { recordKey: "lead" } });
        await flushPromises();

        expect(panel.findAll("[data-agent-row]").map((row) => row.text())).toEqual(["ReaderWorking", "CheckerStopped"]);
        await panel.get('[data-agent-row="checker"] button').trigger("click");
        await flushPromises();
        expect(panel.get("[data-agent-detail]").attributes("data-agent-detail")).toBe("checker");
        expect(reads.map((read) => read.key)).toContain("branchChat_checker");
        expect(reads[0]).toEqual({ key: "agentBranch_lead", data: { agentBranches: ["lead"] } });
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
        expect(reads.at(-1)).toEqual({ key: "agentTasks_reader", data: { agentTasks: ["reader"] } });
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
