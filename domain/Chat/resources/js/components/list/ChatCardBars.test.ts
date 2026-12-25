// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { ChatCardEntryData, RecordCardData } from "@generated/types/chat";
import { menuHosted } from "@shared/testing/pageActionHost";
import { shell } from "@shared/testing/shellTesting";
import type { CardPlaces } from "../../composables/useCardPlaces";

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    usePage: () => ({ props: { shell } }),
    router: { on: () => () => undefined, reload: () => undefined },
}));

const { default: ChatCardBars } = await import("./ChatCardBars.vue");

function entryOf(id: string, status: RecordCardData["status"] = "open"): ChatCardEntryData {
    const card: RecordCardData = {
        label: "Command",
        title: `Process ${id}`,
        icon: "command",
        badge: { label: "Running", tone: "busy" },
        status,
        href: "/chats/1/terminal",
        contextMenu: null,
        iconStatus: status === "ended" ? "done" : "working",
        action: null,
        isActionForWriters: false,
        standsInChat: true,
    };

    return { id, type: "card", card } as ChatCardEntryData;
}

function places(given: Partial<CardPlaces> = {}): CardPlaces {
    return { emptyIds: new Set(), joinedIds: new Set(), openIds: new Set(), cards: new Map(), ...given };
}

describe("ChatCardBars", () => {
    it("keeps the place of a card that shows elsewhere as an empty frame of the same height", () => {
        const shown = mount(menuHosted(ChatCardBars), {
            props: { entries: [entryOf("a"), entryOf("b")], places: places({ emptyIds: new Set(["a"]) }) },
        });
        const [away, here] = shown.findAll("[data-card-place]");

        expect([away.text(), here.get("[data-record-card-line-title]").text()]).toEqual(["", "Process b"]);
        expect(away.classes().filter((name) => name.includes("min-h"))).toEqual(
            here.classes().filter((name) => name.includes("min-h")),
        );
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

    it("says which card is opened by its line", async () => {
        const shown = mount(menuHosted(ChatCardBars), { props: { entries: [entryOf("a")], places: places() } });

        await shown.get("[data-record-card-toggle]").trigger("click");

        expect(shown.findComponent(ChatCardBars).emitted("toggle")).toEqual([["a"]]);
    });
});
