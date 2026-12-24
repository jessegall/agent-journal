// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { AgentMessageEntryData } from "@generated/types/chat";

const page = { url: "/chats/a" };

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => page,
    Link: { props: ["href"], template: '<a :href="href"><slot /></a>' },
}));

const { default: AgentMessageBoxes } = await import("./AgentMessageBoxes.vue");

const author = (name: string) => ({ name, initials: name[0], mark: null });

function box(id: string, isLast = true): AgentMessageEntryData {
    return {
        id,
        type: "agent-message",
        author: author("Hermes"),
        text: "All but two.",
        at: "2026-12-21T03:41:00Z",
        href: "/chats/a/agent-messages/b",
        box: {
            inboxId: "b",
            recipients: [author("Atlas")],
            previous: { id: "m1", authorName: "Atlas", text: "Do the tests pass?", isByViewer: false },
            count: 2,
            fileNames: ["a.png", "b.png", "c.png"],
            isLast,
        },
    } as unknown as AgentMessageEntryData;
}

const states = [{ inboxId: "b", isWorking: true, label: "Hermes is working" }];

describe("AgentMessageBoxes", () => {
    it("marks the box whose messages stand beside the chat", () => {
        page.url = "/chats/a/agent-messages/b";
        const open = mount(AgentMessageBoxes, { props: { entries: [box("1")], states } });
        page.url = "/chats/a";
        const closed = mount(AgentMessageBoxes, { props: { entries: [box("1")], states } });

        expect(open.get("[data-agent-message-box]").attributes("aria-current")).toBe("true");
        expect(closed.get("[data-agent-message-box]").attributes("aria-current")).toBeUndefined();
    });

    it("shows who wrote to whom, the message before the newest, the files and what the agent does", () => {
        const boxes = mount(AgentMessageBoxes, { props: { entries: [box("1")], states } });
        const link = boxes.get("[data-agent-message-box]");

        expect(link.attributes("href")).toBe("/chats/a/agent-messages/b");
        expect(link.text()).toMatch(/Hermes.*Atlas.*Do the tests pass\?.*All but two\..*a\.png.*Hermes is working/s);
        expect(boxes.get("[data-agent-message-before]").text()).toContain("Do the tests pass?");
    });

    it("says only at the newest box of the same agents what they do", () => {
        const boxes = mount(AgentMessageBoxes, { props: { entries: [box("1", false), box("2")], states } });
        const working = boxes.findAll("[data-agent-message-box]").map((one) => one.text().includes("is working"));

        expect(working).toEqual([false, true]);
    });

    it("keeps each box to one line from four on", () => {
        const boxes = mount(AgentMessageBoxes, {
            props: { entries: ["1", "2", "3", "4"].map((id) => box(id)), states: [] },
        });

        expect(boxes.findAll("[data-agent-message-before]")).toHaveLength(0);
        expect(boxes.get("[data-agent-message-text]").classes()).toContain("line-clamp-1");
    });
});
