// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { ChatEntryData, SubagentStateData } from "@generated/types/chat";

vi.mock("@inertiajs/vue3", () => ({ Link: { props: ["href"], template: '<a :href="href"><slot /></a>' } }));

const { default: SubagentBoxes } = await import("./SubagentBoxes.vue");

const author = (name: string) => ({ name, initials: name[0], mark: null });

function entryOf(id: string, type: string, agentId = "wren", isBySubagent = false): ChatEntryData {
    return {
        id,
        type: "subagent-message",
        author: author(isBySubagent ? agentId : "Juniper"),
        text: `Words of ${id}`,
        html: `<p>Words of ${id}</p>`,
        textBlocks: [],
        at: "2026-12-21T03:41:00Z",
        href: `/chats/a/subagents/${agentId}`,
        subagentMessage: {
            agentId,
            name: agentId,
            parent: author("Juniper"),
            badge: { label: "Local", hint: "On your computer" },
            type,
            isBySubagent,
            title: `Work of ${agentId}`,
        },
    } as unknown as ChatEntryData;
}

function stateOf(agentId: string, status: string, label: string): SubagentStateData {
    return { agentId, status, label, title: `Work of ${agentId}`, workingSince: null } as SubagentStateData;
}

const states = [stateOf("wren", "running", "Working"), stateOf("finch", "finished", "Done")];

function boxesOf(entries: ChatEntryData[], ...newest: string[]) {
    return mount(SubagentBoxes, { props: { entries, states, newestIds: new Set(newest) } });
}

describe("SubagentBoxes", () => {
    it("shows a job with its title, where the subagent runs and how it is doing, and opens the subagent", () => {
        const boxes = boxesOf([entryOf("1", "job")], "1");

        expect(boxes.get("h4").text()).toBe("Work of wren");
        expect(boxes.get("[data-item-badge]").text()).toBe("Local");
        expect(boxes.get("[data-subagent-state]").attributes("data-status")).toBe("running");
        expect(boxes.get("[data-subagent-open]").attributes("href")).toBe("/chats/a/subagents/wren");
    });

    it("says only at the newest box of a subagent how it is doing", () => {
        const boxes = boxesOf([entryOf("1", "job")], "2");

        expect(boxes.get("[data-subagent-state]").attributes("data-status")).toBe("read");
    });

    it("shows the newest of several messages, with the ones before it behind a press", async () => {
        const entries = [entryOf("1", "message"), entryOf("2", "message", "wren", true), entryOf("3", "message")];
        const boxes = boxesOf(entries, "3");

        expect(boxes.findAll("[data-subagent-box]")).toHaveLength(1);
        expect(boxes.get("[data-subagent-text]").text()).toBe("Words of 3");
        expect(boxes.text()).not.toContain("Words of 1");

        await boxes.get("[data-subagent-before]").trigger("click");

        expect(boxes.findAll("li").map((line) => line.text())).toEqual([
            expect.stringContaining("Words of 1"),
            expect.stringContaining("Words of 2"),
        ]);
    });

    it("puts several jobs in one box with a line and a state each", () => {
        const boxes = boxesOf([entryOf("1", "job"), entryOf("2", "job", "finch")], "1", "2");
        const rows = boxes.findAll("[data-subagent-row]");

        expect(boxes.findAll("[data-subagent-list]")).toHaveLength(1);
        expect(rows.map((row) => row.attributes("href"))).toEqual([
            "/chats/a/subagents/wren",
            "/chats/a/subagents/finch",
        ]);
        expect(rows.map((row) => row.get("[data-subagent-state]").attributes("data-status"))).toEqual([
            "running",
            "finished",
        ]);
    });

    it("gives each report a box, and one list from four on", () => {
        const reports = ["1", "2", "3", "4"].map((id) => entryOf(id, "report", "wren", true));

        expect(boxesOf(reports.slice(1)).findAll("[data-subagent-box]")).toHaveLength(3);
        expect(boxesOf(reports).findAll("[data-subagent-row]")).toHaveLength(4);
    });

    it("shows an end without a report in one quiet line", () => {
        const boxes = boxesOf([entryOf("1", "end", "wren", true)], "1");

        expect(boxes.get("[data-subagent-end]").text()).toBe("Words of 1");
        expect(boxes.find("[data-subagent-state]").exists()).toBe(false);
    });

    it("leaves the title out of a subagent that is named after its work", () => {
        const job = entryOf("1", "job");
        const named = { ...job, subagentMessage: { ...job.subagentMessage!, title: job.subagentMessage!.name } };

        expect(boxesOf([named], "1").find("h4").exists()).toBe(false);
    });
});
