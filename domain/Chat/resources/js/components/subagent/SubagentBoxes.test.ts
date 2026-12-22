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
            mark: null,
            changes: null,
            state: null,
        },
    } as unknown as ChatEntryData;
}

function stateOf(agentId: string, status: string, label: string): SubagentStateData {
    return {
        agentId,
        status,
        label,
        facts: "Claude Code · Opus 5 · High",
        title: null,
        workingSince: null,
        menu: { mark: `agents.subagent/${agentId}` },
        isDismissed: false,
    } as SubagentStateData;
}

const states = [stateOf("wren", "running", "Reads the texts"), stateOf("finch", "finished", "Finished after 5 min")];

function boxesOf(
    entries: ChatEntryData[],
    given: { newest?: string; arrived?: string[]; states?: SubagentStateData[] } = {},
) {
    return mount(SubagentBoxes, {
        props: {
            entries,
            states: given.states ?? states,
            newestIds: new Set([given.newest ?? ""]),
            arrivedIds: new Set(given.arrived),
        },
    });
}

describe("SubagentBoxes", () => {
    it("shows one start as a badge with its job, where and on what it runs and what it does, that opens it", () => {
        const start = boxesOf([entryOf("1", "job")]).get("[data-subagent-start]");

        expect(start.attributes("href")).toBe("/chats/a/subagents/wren");
        expect(start.attributes("data-status")).toBe("running");
        expect(start.get("[data-item-badge]").text()).toBe("Local");
        expect(start.get("[data-subagent-facts]").text()).toBe("Claude Code · Opus 5 · High");
        expect(start.get("[data-subagent-job]").text()).toBe("Work of wren");
        expect(start.get("[data-subagent-state]").text()).toBe("Reads the texts");
    });

    it("shows how a subagent was doing when the chat was read when nothing newer is known", () => {
        const entry = entryOf("1", "job");
        const kept = {
            ...entry,
            subagentMessage: { ...entry.subagentMessage!, state: stateOf("wren", "finished", "Done") },
        };

        expect(boxesOf([kept], { states: [] }).get("[data-subagent-state]").text()).toBe("Done");
    });

    it("hides dismissed starts from a team and still shows their reports", () => {
        const given = { states: [{ ...states[0], isDismissed: true }, states[1]] };
        const starts = boxesOf([entryOf("1", "job"), entryOf("2", "job", "finch")], given);

        expect(starts.findAll("[data-subagent-start]")).toHaveLength(1);
        expect(starts.get("[data-subagent-start]").attributes("href")).toBe("/chats/a/subagents/finch");
        expect(
            boxesOf([entryOf("3", "report")], given)
                .find("[data-subagent-box]")
                .exists(),
        ).toBe(true);
    });

    it("puts several starts in one frame, with a cube and a line each, and no cubes from seven on", () => {
        const two = boxesOf([entryOf("1", "job"), entryOf("2", "job", "finch")]);

        expect(two.findAll("[data-subagent-cube]")).toHaveLength(2);
        expect(two.findAll("[data-subagent-start]").map((line) => line.attributes("data-status"))).toEqual([
            "running",
            "finished",
        ]);

        const seven = boxesOf([1, 2, 3, 4, 5, 6, 7].map((id) => entryOf(`${id}`, "job")));

        expect(seven.findAll("[data-subagent-cube]")).toHaveLength(0);
        expect(seven.findAll("[data-subagent-start]")).toHaveLength(7);
    });

    it("lets only a start that came in while the chat was open land", async () => {
        expect(
            boxesOf([entryOf("1", "job")])
                .find("[data-new]")
                .exists(),
        ).toBe(false);

        const boxes = boxesOf([entryOf("1", "job")], { arrived: ["2"] });

        await boxes.setProps({ entries: [entryOf("1", "job"), entryOf("2", "job", "finch")] });

        const cubes = boxes.findAll("[data-subagent-cube]").map((cube) => cube.attributes("data-new"));

        expect(cubes).toEqual([undefined, "true"]);
        expect(boxes.get("[data-subagent-team]").attributes("data-new")).toBeUndefined();
    });

    it("says at a message only that it was read or still waits for the subagent", () => {
        const waiting = [stateOf("wren", "starting", "Starting")];
        const footer = (given: object) =>
            boxesOf([entryOf("1", "message")], given)
                .get("[data-subagent-footer] svg")
                .html();

        expect(footer({ newest: "1", states: waiting })).not.toBe(footer({ newest: "2", states: waiting }));
    });

    it("hangs every message on the thread by a branch that runs on, and every report by one that leads back", () => {
        const shapes = (entries: ChatEntryData[]) =>
            boxesOf(entries)
                .findAll("[data-subagent-box]")
                .map((box) => box.classes().filter((name) => name.startsWith("subagent-box-")));
        const reports = [entryOf("3", "report", "wren", true), entryOf("4", "report", "finch", true)];

        expect(shapes([entryOf("1", "message")])).toEqual([["subagent-box-message"]]);
        expect(shapes([entryOf("1", "message"), entryOf("2", "message", "wren", true)])).toEqual([
            ["subagent-box-message"],
        ]);
        expect(shapes(reports)).toEqual([["subagent-box-report"], ["subagent-box-report"]]);
    });

    it("says at a question of a subagent that it waits for an answer, in place of whether it was read", () => {
        const entry = { ...entryOf("1", "message", "wren", true), requestsAnswer: true };
        const box = boxesOf([entry]).get("[data-subagent-box]");

        expect(box.classes()).toContain("subagent-box-question");
        expect(box.get("[data-subagent-footer]").text()).toBe("Answer requested");
        expect(box.find("[data-subagent-footer] svg").exists()).toBe(false);
    });

    it("does not show the location badge on messages or reports", () => {
        const messages = [entryOf("1", "message"), entryOf("2", "message", "wren", true)];
        const report = entryOf("3", "report", "wren", true);

        expect(boxesOf(messages).find("[data-item-badge]").exists()).toBe(false);
        expect(boxesOf([report]).find("[data-item-badge]").exists()).toBe(false);
    });

    it("shows the newest of several messages, with the ones before it behind a press", async () => {
        const entries = [entryOf("1", "message"), entryOf("2", "message", "wren", true), entryOf("3", "message")];
        const boxes = boxesOf(entries, { newest: "3" });

        expect(boxes.findAll("[data-subagent-box]")).toHaveLength(1);
        expect(boxes.get("[data-subagent-text]").text()).toBe("Words of 3");
        expect(boxes.text()).not.toContain("Words of 1");

        await boxes.get("[data-subagent-before]").trigger("click");

        expect(boxes.findAll("li").map((line) => line.text())).toEqual([
            expect.stringContaining("Words of 1"),
            expect.stringContaining("Words of 2"),
        ]);
    });

    it("gives each report a box, and one list from four on", () => {
        const reports = ["1", "2", "3", "4"].map((id) => entryOf(id, "report", "wren", true));

        expect(boxesOf(reports.slice(1)).findAll("[data-subagent-box]")).toHaveLength(3);
        expect(boxesOf(reports).findAll("[data-subagent-row]")).toHaveLength(4);
    });

    it("says at a report how many files the work changed", () => {
        const entry = entryOf("1", "report", "wren", true);
        const report = { ...entry, subagentMessage: { ...entry.subagentMessage!, changes: "5 files changed" } };

        expect(boxesOf([report]).get("[data-subagent-footer]").text()).toBe("5 files changed");
    });

    it("shows the first line of the work of a subagent that is named after its title", () => {
        const job = entryOf("1", "job");
        const named = { ...job, subagentMessage: { ...job.subagentMessage!, title: job.subagentMessage!.name } };

        expect(boxesOf([named]).get("[data-subagent-job]").text()).toBe("Words of 1");
    });
});
