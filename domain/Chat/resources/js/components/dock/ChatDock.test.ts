// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { ChatDockData, DockItemData } from "@generated/types/chat";
import { hosted } from "@shared/testing/pageActionHost";

const visit = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    useProp: () => ({ value: { value: null } }),
    usePage: () => ({ props: {} }),
    router: { visit: (...visited: unknown[]) => visit(...visited), on: () => () => undefined, reload: () => undefined },
}));

const { default: ChatDock } = await import("./ChatDock.vue");

function action(label: string): DockItemData["pin"] {
    return {
        label,
        icon: null,
        href: `/actions/${label}`,
        dialog: null,
        options: [],
        isDrafted: false,
        optionsLabel: null,
        only: [],
        method: "post",
        confirm: null,
        isDownload: false,
        isDangerous: false,
        disabledReason: null,
        key: label.toLowerCase(),
    };
}

function item(key: string, isPinned = false): DockItemData {
    return {
        key,
        isPinned,
        card: {
            label: `Task ${key}`,
            title: "Fix",
            icon: "todos",
            badge: { label: "Open", tone: "busy" },
            status: "open",
            href: `/tasks/${key}`,
            contextMenu: null,
            iconStatus: null,
        },
        pin: action(isPinned ? "Unpin" : "Pin"),
        close: action("Close"),
        fromLabel: "From: Talk",
    };
}

function dock(items: DockItemData[], chatKey = "chat-1"): ChatDockData {
    return {
        items,
        chatKey,
        label: "Dock",
        foldLabel: "Fold the dock",
        unfoldLabel: "Unfold the dock",
        openLabel: "Open",
    };
}

describe("ChatDock", () => {
    beforeEach(() => {
        localStorage.clear();
        visit.mockClear();
    });

    it("shows nothing when nothing is docked", () => {
        const shown = mount(hosted(ChatDock), { props: { dock: dock([]) } });

        expect(shown.find("[data-chat-dock]").exists()).toBe(false);
    });

    it("shows each card with pin, open and close, and pins through the page", async () => {
        const shown = mount(hosted(ChatDock), { props: { dock: dock([item("1"), item("2", true)]) } });

        expect(shown.findAll("[data-docked-card]")).toHaveLength(2);
        expect(shown.findAll("[data-dock-pin]")[1].attributes("aria-pressed")).toBe("true");
        expect(shown.get("[data-dock-open]").attributes("href")).toBe("/tasks/1");

        await shown.get("[data-dock-pin]").trigger("click");
        await flushPromises();

        expect(visit.mock.calls[0][0]).toBe("/actions/Pin");
    });

    it("folds with its cards kept out of reach, and stays folded in this browser", async () => {
        const shown = mount(hosted(ChatDock), { props: { dock: dock([item("1")]) } });

        await shown.get("[data-dock-fold]").trigger("click");

        expect(shown.get("[data-dock-fold]").attributes("aria-expanded")).toBe("false");
        expect(shown.get("[data-fold-region] > div").attributes("inert")).toBeDefined();

        const again = mount(hosted(ChatDock), { props: { dock: dock([item("1")]) } });

        expect(again.get("[data-dock-fold]").attributes("aria-expanded")).toBe("false");
    });

    it("opens again when a card arrives that it was folded without, and that card arrives open", async () => {
        const shown = mount(hosted(ChatDock), { props: { dock: dock([item("5")], "chat-2") } });

        await shown.get("[data-dock-fold]").trigger("click");
        await shown.setProps({ dock: dock([item("5"), item("6")], "chat-2") });

        expect(shown.get("[data-dock-fold]").attributes("aria-expanded")).toBe("true");
        expect(shown.findAll("[data-dock-card-frame]")[1].classes()).toContain("dock-card-arrive");
        expect(shown.findAll("[data-record-card-toggle]")[1].attributes("aria-expanded")).toBe("true");
    });

    it("folds one card alone, and remembers it", async () => {
        const shown = mount(hosted(ChatDock), { props: { dock: dock([item("7"), item("8")], "chat-3") } });

        await shown.findAll("[data-record-card-toggle]")[0].trigger("click");

        const toggles = shown.findAll("[data-record-card-toggle]");

        expect([toggles[0].attributes("aria-expanded"), toggles[1].attributes("aria-expanded")]).toEqual([
            "false",
            "true",
        ]);

        const again = mount(hosted(ChatDock), { props: { dock: dock([item("7"), item("8")], "chat-3") } });

        expect(again.findAll("[data-record-card-toggle]")[0].attributes("aria-expanded")).toBe("false");
    });

    it("puts the cards that are done on one line and keeps the others, pinned ones and failed ones on their own", async () => {
        const done = (key: string, extra: Partial<DockItemData> = {}): DockItemData => ({
            ...item(key),
            card: { ...item(key).card, status: "ended" },
            ...extra,
        });
        const failed = { ...done("failed"), card: { ...done("failed").card, iconStatus: "failed" as const } };
        const view = mount(hosted(ChatDock), {
            props: { dock: dock([done("a"), done("b"), done("pinned", { isPinned: true }), failed, item("running")]) },
        });

        expect(view.get("[data-dock-finished-toggle]").text()).toContain("2");
        expect(view.findAll("[data-dock-card-frame]")).toHaveLength(3);

        await view.get("[data-dock-finished-toggle]").trigger("click");

        expect(view.findAll("[data-dock-card-frame]")).toHaveLength(5);
    });

    it("keeps a single finished card on its own line", () => {
        const done = { ...item("a"), card: { ...item("a").card, status: "ended" as const } };
        const view = mount(hosted(ChatDock), { props: { dock: dock([done, item("b")]) } });

        expect(view.find("[data-dock-finished]").exists()).toBe(false);
        expect(view.findAll("[data-dock-card-frame]")).toHaveLength(2);
    });
});
