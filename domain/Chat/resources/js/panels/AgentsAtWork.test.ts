// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { SubagentBranchData, SubagentSummaryData } from "@library/CoreTypes";

const reads: { key: string; input: Record<string, unknown> }[] = [];
let children: SubagentSummaryData[] = [];

function child(jobId: string, name: string, status: SubagentSummaryData["status"]): SubagentSummaryData {
    return {
        jobId,
        childId: `${jobId}-child`,
        childName: name,
        status,
        descendantCount: 0,
        workingDescendantCount: 0,
        startedAt: "2026-12-02T14:00:00Z",
    };
}

vi.mock("@library/loaders", () => ({
    load: async (loader: { key: string }, input: Record<string, unknown>) => {
        reads.push({ key: loader.key, input });
        const branch: SubagentBranchData = { parentId: String(input.parentId), children, badge: children[0]?.status ?? null, nextCursor: null };

        if (loader.key === "web.subagent-detail") return { status: "unavailable" };

        return { status: "ok", value: branch };
    },
    LoaderCancelled: class extends Error {},
    webSubagentBranch: { key: "web.subagent-branch", prop: "load_web_subagent_branch" },
    webSubagentDetail: { key: "web.subagent-detail", prop: "load_web_subagent_detail" },
    webSubagentActivity: { key: "web.subagent-activity", prop: "load_web_subagent_activity" },
    webAgentToolCall: { key: "web.agent-tool-call", prop: "load_web_agent_tool_call" },
}));

const { default: AgentsAtWork } = await import("./AgentsAtWork.vue");
const { default: AgentsAtWorkButton } = await import("../components/agentsAtWork/AgentsAtWorkButton.vue");

describe("AgentsAtWork", () => {
    it("lists the agent's children with their standing and opens a job when one is chosen", async () => {
        children = [child("job-1", "Reader", "working"), child("job-2", "Checker", "failed")];
        const panel = mount(AgentsAtWork, { props: { recordKey: "lead" } });
        await flushPromises();

        expect(panel.findAll("[data-agent-row]").map((row) => row.text())).toEqual(["ReaderWorking", "CheckerFailed"]);
        await panel.get('[data-agent-row="job-2"] button').trigger("click");
        await flushPromises();
        expect(panel.get("[data-agent-detail]").attributes("data-agent-detail")).toBe("job-2");
        expect(reads[0]?.input).toEqual({ rootId: "lead", parentId: "lead", cursor: null });
    });

    it("says so when the agent delegated nothing", async () => {
        children = [];
        const panel = mount(AgentsAtWork, { props: { recordKey: "lead" } });
        await flushPromises();

        expect(panel.text()).toContain("No agents at work");
    });
});

describe("AgentsAtWorkButton", () => {
    it("hides while the agent delegated nothing and shows how many children it has otherwise", async () => {
        children = [];
        const hidden = mount(AgentsAtWorkButton, { props: { agentId: "lead" } });
        await flushPromises();
        children = [child("job-1", "Reader", "working")];
        const shown = mount(AgentsAtWorkButton, { props: { agentId: "lead" } });
        await flushPromises();

        expect([hidden.find("[data-agents-at-work-button]").exists(), shown.get("[data-agents-at-work-button]").text()]).toEqual([
            false,
            "Agents at work · 1",
        ]);
    });
});
