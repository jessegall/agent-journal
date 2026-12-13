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
        },
        pin: action(isPinned ? "Unpin" : "Pin"),
        close: action("Close"),
        fromLabel: "From: Talk",
    };
}

function dock(items: DockItemData[]): ChatDockData {
    return {
        items,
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

    it("folds and remembers it in this browser", async () => {
        const shown = mount(hosted(ChatDock), { props: { dock: dock([item("1")]) } });

        await shown.get("[data-dock-fold]").trigger("click");

        expect(shown.find("[data-docked-card]").exists()).toBe(false);
        expect(shown.get("[data-dock-fold]").attributes("aria-expanded")).toBe("false");

        const again = mount(hosted(ChatDock), { props: { dock: dock([item("1")]) } });

        await flushPromises();

        expect(again.find("[data-docked-card]").exists()).toBe(false);
    });
});
