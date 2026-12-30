// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { BulkMessageEntryData, BulkReceiverData } from "@generated/types/chat";

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: {} }),
    Link: { props: ["href"], template: '<a :href="href"><slot /></a>' },
}));

const { default: BulkMessageCard } = await import("./BulkMessageCard.vue");

const LABELS = { waiting: "Waiting for the agent", delivered: "Delivered", read: "Read", replied: "Replied" };

const author = (name: string) => ({ name, initials: name[0], mark: null, isPerson: false, journalName: null });

function receiverOf(name: string, state: keyof typeof LABELS): BulkReceiverData {
    return {
        messageId: name,
        author: author(name),
        delivery: { state, label: LABELS[state], isRead: state === "read" || state === "replied" },
        href: `/chats/a/agent-messages/${name}`,
    };
}

function entryOf(receivers: BulkReceiverData[], given: Partial<BulkMessageEntryData> = {}): BulkMessageEntryData {
    return {
        id: "e1",
        type: "bulk-message",
        author: author("Juniper"),
        text: "Merge the main branch.",
        html: "<p>Merge the main branch.</p>",
        textBlocks: [],
        at: "2026-12-21T03:41:00Z",
        bulkId: "b1",
        requestsAnswer: false,
        receivers,
        quote: "Juniper wrote",
        ...given,
    } as BulkMessageEntryData;
}

const four = [
    receiverOf("Wren", "waiting"),
    receiverOf("Finch", "delivered"),
    receiverOf("Robin", "read"),
    receiverOf("Lark", "replied"),
];

function cardOf(entry: BulkMessageEntryData) {
    return mount(BulkMessageCard, { props: { entry } });
}

describe("BulkMessageCard", () => {
    it("shows the text once, how many agents it went to with the marks of the first, and how many have it", () => {
        const card = cardOf(entryOf(four));

        expect(card.get("header").text()).toMatch(/Juniper.*4 agents/s);
        expect(card.get("[data-talk-marks]").element.children).toHaveLength(3);
        expect(card.findAll("[data-talk-text]")).toHaveLength(1);
        expect(card.get("[data-bulk-delivered]").text()).toBe("Delivered to 3 of 4");
        expect(card.find("[data-bulk-receivers]").exists()).toBe(false);
    });

    it("opens the agents under each other, each with its own state and the way to its talk", async () => {
        const card = cardOf(entryOf(four));

        await card.get("[data-bulk-delivered]").trigger("click");

        const lines = card.findAll("[data-bulk-receiver]");

        expect(card.get("[data-bulk-delivered]").attributes("aria-expanded")).toBe("true");
        expect(lines.map((line) => line.get("[data-bulk-receiver-state]").text())).toEqual(Object.values(LABELS));
        expect(lines.map((line) => line.get("a").attributes("href"))).toEqual(four.map(({ href }) => href));

        await card.get("[data-bulk-delivered]").trigger("click");

        expect(card.find("[data-bulk-receivers]").exists()).toBe(false);
    });

    it("stays open while a state changes and an agent is added", async () => {
        const card = cardOf(entryOf(four));

        await card.get("[data-bulk-delivered]").trigger("click");
        const changed = [receiverOf("Wren", "read"), ...four.slice(1), receiverOf("Kite", "read")];

        await card.setProps({ entry: entryOf(changed) });

        expect(card.get("[data-bulk-delivered]").text()).toBe("Delivered to 5 of 5");
        expect(card.findAll("[data-bulk-receiver]")).toHaveLength(5);
        expect(card.get("[data-bulk-receiver-state]").text()).toBe("Read");
    });

    it("names the one agent that got it, and says when an answer is requested", () => {
        const card = cardOf(entryOf([four[1]], { requestsAnswer: true }));

        expect(card.get("header").text()).toContain("Finch");
        expect(card.find("[data-answer-requested]").exists()).toBe(true);
    });
});
