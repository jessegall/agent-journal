// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import type { DockItemData } from "@generated/types/chat";
import { hosted } from "@shared/testing/pageActionHost";

const visit = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    useProp: () => ({ value: { value: null } }),
    usePage: () => ({ props: { shell } }),
    router: { visit: (...visited: unknown[]) => visit(...visited), on: () => () => undefined, reload: () => undefined },
}));

vi.mock("@layouts/pageComponents", () => ({ pageComponent: () => "div" }));

const { default: DockedCard } = await import("./DockedCard.vue");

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
        adds: null,
        key: label.toLowerCase(),
    };
}

function item(key: string, isPinned = false): DockItemData {
    return {
        key,
        isPinned,
        isFinished: false,
        card: {
            label: `Task ${key}`,
            title: "Fix",
            icon: "todos",
            badge: { label: "Open", tone: "busy" },
            status: "open",
            href: `/tasks/${key}`,
            body: { owner: null, path: "exports/TaskCardBody" },
            contextMenu: null,
            iconStatus: null,
            action: null,
            isActionForWriters: false,
        },
        pin: action(isPinned ? "Unpin" : "Pin"),
        close: action("Close"),
        fromLabel: "From: Talk",
        shownAt: "2026-12-29T00:00:00.000000Z",
    };
}

describe("DockedCard", () => {
    it("closes through the page", async () => {
        const shown = mount(hosted(DockedCard), { props: { item: item("1") } });

        await shown.get("[data-dock-close]").trigger("click");
        await flushPromises();

        expect(visit.mock.calls[0][0]).toBe("/actions/Close");
    });

    it("never says the lane or the memory of a process, nor its number or agent", () => {
        const docked = item("1");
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
        const shown = mount(hosted(DockedCard), { props: { item: { ...docked, card: { ...docked.card, value } } } });

        expect(shown.get("[data-record-card-value]").text()).toBe("Passed · 8 s");
        expect(shown.find("[data-card-facts]").exists()).toBe(false);
        expect(shown.find("[data-process-memory]").exists()).toBe(false);
    });

    it("closes with its cross too when the card has a place in the chat", () => {
        const place = { entryId: "01JCCCCCCCCCCCCCCCCCCCCCCC" } as DockItemData["place"];
        const shown = mount(hosted(DockedCard), { props: { item: { ...item("1"), place } } });

        expect(shown.find("[data-dock-close]").exists()).toBe(true);
    });

    it("links to the author while the question is folded", () => {
        const docked = item("1");
        const author = { label: "Otis Teller", href: "/agents/otis", isCurrent: false };
        const card = { ...docked.card, label: "Question 1", icon: "speech" as const, author };
        const shown = mount(hosted(DockedCard), { props: { item: { ...docked, card } } });

        expect(shown.get('a[href="/agents/otis"]').text()).toBe("Otis Teller");
        expect(shown.get("[data-record-card-toggle]").attributes("aria-expanded")).toBe("false");
    });

    it("stays collapsed when its record waits for the viewer, and folds once they answered", async () => {
        const waiting = item("2");
        const value = {
            text: "Waits",
            elapsedMs: null,
            runningSince: null,
            phrase: null,
            tone: "quiet" as const,
            progress: null,
            processId: null,
            isWaitingForViewer: true,
            memory: null,
        };
        const shown = mount(hosted(DockedCard), { props: { item: { ...waiting, card: { ...waiting.card, value } } } });
        const isOpen = (): string | undefined => shown.get("[data-record-card-toggle]").attributes("aria-expanded");

        expect(isOpen()).toBe("false");
        expect(shown.text()).toContain("Waits");

        await shown.get("[data-record-card-toggle]").trigger("click");

        expect(isOpen()).toBe("true");

        await shown.setProps({ item: { ...waiting, card: { ...waiting.card, status: "ended" as const } } });

        expect(isOpen()).toBe("false");
    });
});
