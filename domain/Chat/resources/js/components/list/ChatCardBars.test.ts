// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { ChatCardEntryData, RecordCardData } from "@generated/types/chat";
import { menuHosted } from "@shared/testing/pageActionHost";
import { shell } from "@shared/testing/shellTesting";
import type { CardPlaces } from "../../cardPlaces";

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    usePage: () => ({ props: { shell } }),
    router: { on: () => () => undefined, reload: () => undefined },
}));

vi.mock("@layouts/pageComponents", () => ({ pageComponent: () => "div" }));

const { default: ChatCardBars } = await import("./ChatCardBars.vue");

function entryOf(id: string, status: RecordCardData["status"] = "open"): ChatCardEntryData {
    const card: RecordCardData = {
        label: "Command",
        title: `Process ${id}`,
        icon: "command",
        badge: { label: "Running", tone: "busy", href: null },
        status,
        href: "/chats/1/terminal",
        contextMenu: null,
        iconStatus: status === "ended" ? "done" : "working",
        action: null,
        isActionForWriters: false,
        standsInChat: true,
        body: { owner: null, path: "exports/CommandCardBody" },
    };

    return { id, type: "card", card } as ChatCardEntryData;
}

function places(given: Partial<CardPlaces> = {}): CardPlaces {
    return { emptyIds: new Set(), joinedIds: new Set(), openIds: new Set(), cards: new Map(), ...given };
}

describe("ChatCardBars", () => {
    it("keeps the place of a card that shows elsewhere as an empty frame", () => {
        const shown = mount(menuHosted(ChatCardBars), {
            props: { entries: [entryOf("a"), entryOf("b")], places: places({ emptyIds: new Set(["a"]) }) },
        });
        const [away, here] = shown.findAll("[data-card-place]");

        expect([away.text(), here.get("[data-record-card-line-title]").text()]).toEqual(["", "Process b"]);
    });

    it("never says the lane or the memory of a process on its card in a message", () => {
        const entry = entryOf("a");
        const value = {
            text: null,
            elapsedMs: 8000,
            runningSince: null,
            phrase: "Passed · :time",
            tone: "quiet" as const,
            progress: null,
            processId: null,
            isWaitingForViewer: false,
            memory: { words: "332 MB", source: "Measured" },
        };
        const shown = mount(menuHosted(ChatCardBars), {
            props: { entries: [{ ...entry, card: { ...entry.card, value } }], places: places() },
        });

        expect(shown.get("[data-record-card-value]").text()).toBe("Passed · 8 s");
        expect(shown.find("[data-card-facts]").exists()).toBe(false);
        expect(shown.find("[data-process-memory]").exists()).toBe(false);
    });

    it("folds the cards that are done into one line, which opens to show them where they stand", async () => {
        const shown = mount(menuHosted(ChatCardBars), {
            props: {
                entries: [entryOf("a", "ended"), entryOf("b"), entryOf("c", "ended")],
                places: places({ joinedIds: new Set(["a", "c"]) }),
            },
        });

        expect(shown.findAll("[data-record-card-line-title]").map((name) => name.text())).toEqual(["Process b"]);

        await shown.get("[data-done-cards-toggle]").trigger("click");

        expect(shown.findAll("[data-card-place]")).toHaveLength(3);
    });

    it("keeps the same border on a card in every state, transparent once it is done and closed", () => {
        const shown = mount(menuHosted(ChatCardBars), {
            props: {
                entries: [entryOf("a"), entryOf("b", "ended"), entryOf("c", "ended")],
                places: places({ openIds: new Set(["c"]) }),
            },
        });
        const [running, done, opened] = shown.findAll("[data-card-place]").map((place) => place.classes());

        expect(running).toEqual(expect.arrayContaining(["border", "border-border-2"]));
        expect(done).toEqual(expect.arrayContaining(["border", "border-transparent"]));
        expect(opened).toEqual(expect.arrayContaining(["border", "border-border-2"]));
    });

    it("says which card is opened by its line", async () => {
        const shown = mount(menuHosted(ChatCardBars), { props: { entries: [entryOf("a")], places: places() } });

        await shown.get("[data-record-card-toggle]").trigger("click");

        expect(shown.findComponent(ChatCardBars).emitted("toggle")).toEqual([["a"]]);
    });
});
