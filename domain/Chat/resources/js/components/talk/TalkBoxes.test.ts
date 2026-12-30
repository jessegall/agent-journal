// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { TalkEntryData, StartedAgentStateData } from "@generated/types/chat";

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: {} }),
    Link: { props: ["href"], template: '<a :href="href"><slot /></a>' },
}));

const { default: TalkBoxes } = await import("./TalkBoxes.vue");

const author = (name: string) => ({ name, initials: name[0], mark: null });

function entryOf(id: string, type: string, agentId = "wren", isByAssignee = false): TalkEntryData {
    return {
        id,
        type: "talk",
        actorId: isByAssignee ? agentId : "juniper",
        author: author(isByAssignee ? agentId : "Juniper"),
        text: `Words of ${id}`,
        html: `<p>Words of ${id}</p>`,
        textBlocks: [],
        at: "2026-12-21T03:41:00Z",
        href: `/chats/a/subagents/${agentId}`,
        message: {
            agentId,
            name: agentId,
            agent: author("Juniper"),
            readers: [author(isByAssignee ? "Juniper" : agentId)],
            between: `juniper ${agentId}`,
            badge: { label: "Local", hint: "On your machine" },
            type,
            isByAssignee,
            title: `Work of ${agentId}`,
            mark: null,
            changes: null,
            state: null,
        },
    } as unknown as TalkEntryData;
}

function stateOf(agentId: string, status: string, label: string): StartedAgentStateData {
    return {
        agentId,
        status,
        label,
        facts: "Claude Code · Opus 5 · High",
        title: null,
        workingSince: null,
        menu: { mark: `agents.started_agent/${agentId}` },
        isDismissed: false,
    } as StartedAgentStateData;
}

const states = [stateOf("wren", "running", "Reads the texts"), stateOf("finch", "finished", "Finished after 5 min")];

function boxesOf(
    entries: TalkEntryData[],
    given: { newest?: string; arrived?: string[]; states?: StartedAgentStateData[] } = {},
) {
    return mount(TalkBoxes, {
        props: {
            entries,
            states: given.states ?? states,
            newestIds: new Set([given.newest ?? ""]),
            arrivedIds: new Set(given.arrived),
        },
    });
}

describe("TalkBoxes", () => {
    it("shows one start as a badge with its job, where and on what it runs and what it does, that opens it", () => {
        const start = boxesOf([entryOf("1", "job")]).get("[data-started-agent-start]");

        expect(start.attributes("href")).toBe("/chats/a/subagents/wren");
        expect(start.attributes("data-status")).toBe("running");
        expect(start.get("[data-item-badge]").text()).toBe("Local");
        expect(start.get("[data-started-agent-facts]").text()).toBe("Claude Code · Opus 5 · High");
        expect(start.get("[data-started-agent-job]").text()).toBe("Work of wren");
        expect(start.get("[data-started-agent-state]").text()).toBe("Reads the texts");
    });

    it("shows how a child was doing when the chat was read when nothing newer is known", () => {
        const entry = entryOf("1", "job");
        const kept = {
            ...entry,
            message: { ...entry.message, state: stateOf("wren", "finished", "Done") },
        };

        expect(boxesOf([kept], { states: [] }).get("[data-started-agent-state]").text()).toBe("Done");
    });

    it("hides dismissed starts from a team and still shows their reports", () => {
        const given = { states: [{ ...states[0], isDismissed: true }, states[1]] };
        const starts = boxesOf([entryOf("1", "job"), entryOf("2", "job", "finch")], given);

        expect(starts.findAll("[data-started-agent-start]")).toHaveLength(1);
        expect(starts.get("[data-started-agent-start]").attributes("href")).toBe("/chats/a/subagents/finch");
        expect(
            boxesOf([entryOf("3", "report")], given)
                .find("[data-talk-box]")
                .exists(),
        ).toBe(true);
    });

    it("puts several starts in one frame, with a cube and a line each, and no cubes from seven on", () => {
        const two = boxesOf([entryOf("1", "job"), entryOf("2", "job", "finch")]);

        expect(two.findAll("[data-started-agent-cube]")).toHaveLength(2);
        expect(two.findAll("[data-started-agent-start]").map((line) => line.attributes("data-status"))).toEqual([
            "running",
            "finished",
        ]);

        const seven = boxesOf([1, 2, 3, 4, 5, 6, 7].map((id) => entryOf(`${id}`, "job")));

        expect(seven.findAll("[data-started-agent-cube]")).toHaveLength(0);
        expect(seven.findAll("[data-started-agent-start]")).toHaveLength(7);
    });

    it("lets only a start that came in while the chat was open land", async () => {
        expect(
            boxesOf([entryOf("1", "job")])
                .find("[data-new]")
                .exists(),
        ).toBe(false);

        const boxes = boxesOf([entryOf("1", "job")], { arrived: ["2"] });

        await boxes.setProps({ entries: [entryOf("1", "job"), entryOf("2", "job", "finch")] });

        const cubes = boxes.findAll("[data-started-agent-cube]").map((cube) => cube.attributes("data-new"));

        expect(cubes).toEqual([undefined, "true"]);
        expect(boxes.get("[data-started-agent-team]").attributes("data-new")).toBeUndefined();
    });

    it("says at a message only that it waits for a child that starts", () => {
        const waiting = [stateOf("wren", "starting", "Starting")];
        const hasFooter = (given: object) =>
            boxesOf([entryOf("1", "message")], given)
                .find("[data-talk-footer]")
                .exists();

        expect(hasFooter({ newest: "1", states: waiting })).toBe(true);
        expect(hasFooter({ newest: "2", states: waiting })).toBe(false);
    });

    it("puts the messages one wrote in one card, and every report in a card of its own", () => {
        const typesOf = (entries: TalkEntryData[]) =>
            boxesOf(entries)
                .findAll("[data-talk-box]")
                .map((box) => box.attributes("data-type"));
        const reports = [entryOf("3", "report", "wren", true), entryOf("4", "report", "finch", true)];

        expect(typesOf([entryOf("1", "message"), entryOf("2", "message")])).toEqual(["message"]);
        expect(typesOf(reports)).toEqual(["report", "report"]);
    });

    it("says at a question of a child that it waits for an answer", () => {
        const entry = { ...entryOf("1", "message", "wren", true), requestsAnswer: true };
        const box = boxesOf([entry]).get("[data-talk-box]");

        expect(box.get("[data-talk-footer]").text()).toBe("Reply requested");
        expect(box.find("[data-talk-footer] svg").exists()).toBe(false);
    });

    it("does not show the location badge on messages or reports", () => {
        const messages = [entryOf("1", "message"), entryOf("2", "message", "wren", true)];
        const report = entryOf("3", "report", "wren", true);

        expect(boxesOf(messages).find("[data-item-badge]").exists()).toBe(false);
        expect(boxesOf([report]).find("[data-item-badge]").exists()).toBe(false);
    });

    it("shows the newest of several messages, with the ones before it behind a press", async () => {
        const entries = [entryOf("1", "message"), entryOf("2", "message"), entryOf("3", "message")];
        const boxes = boxesOf(entries, { newest: "3" });

        expect(boxes.findAll("[data-talk-box]")).toHaveLength(1);
        expect(boxes.get("[data-talk-text]").text()).toBe("Words of 3");
        expect(boxes.text()).not.toContain("Words of 1");

        await boxes.get("[data-talk-before]").trigger("click");

        expect(boxes.findAll("li").map((line) => line.text())).toEqual([
            expect.stringContaining("Words of 1"),
            expect.stringContaining("Words of 2"),
        ]);
    });

    it("gives each report a box, and one list from four on", () => {
        const reports = ["1", "2", "3", "4"].map((id) => entryOf(id, "report", "wren", true));

        expect(boxesOf(reports.slice(1)).findAll("[data-talk-box]")).toHaveLength(3);
        expect(boxesOf(reports).findAll("[data-started-agent-row]")).toHaveLength(4);
    });

    it("says at a report how many files the work changed", () => {
        const entry = entryOf("1", "report", "wren", true);
        const report = { ...entry, message: { ...entry.message, changes: "5 files changed" } };

        expect(boxesOf([report]).get("[data-talk-footer]").text()).toBe("5 files changed");
    });

    it("shows the first line of the work of a child that is named after its title", () => {
        const job = entryOf("1", "job");
        const named = { ...job, message: { ...job.message, title: job.message.name } };

        expect(boxesOf([named]).get("[data-started-agent-job]").text()).toBe("Words of 1");
    });
});

describe("TalkBoxes between agents that are not each other's child", () => {
    function peerOf(id: string, writer: string, reader: string): TalkEntryData {
        const entry = entryOf(id, "message");

        return {
            ...entry,
            actorId: writer,
            author: author(writer),
            href: `/chats/a/agent-messages/shared?at=${id}`,
            message: { ...entry.message, agentId: null, name: reader, readers: [author(reader)] },
        } as unknown as TalkEntryData;
    }

    it("draws the same card, from the writer to the reader, that opens the talk at the message", () => {
        const box = boxesOf([peerOf("1", "Saar", "Olga")]).get("[data-talk-box]");

        expect(box.get("header").text()).toContain("Saar");
        expect(box.get("header").text()).toContain("Olga");
        expect(box.get("header").text().indexOf("Saar")).toBeLessThan(box.get("header").text().indexOf("Olga"));
        expect(box.get("[data-talk-text]").text()).toBe("Words of 1");
        expect(box.get("[data-talk-open]").attributes("href")).toBe("/chats/a/agent-messages/shared?at=1");
    });

    it("folds several messages of one writer behind the newest", () => {
        const boxes = boxesOf([peerOf("1", "Saar", "Olga"), peerOf("2", "Saar", "Olga")]);

        expect(boxes.findAll("[data-talk-box]")).toHaveLength(1);
        expect(boxes.find("[data-talk-before]").exists()).toBe(true);
        expect(boxes.get("[data-talk-text]").text()).toBe("Words of 2");
    });
});
