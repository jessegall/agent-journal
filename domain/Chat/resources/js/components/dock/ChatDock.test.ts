// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import type { ChatDockData, DockItemData } from "@generated/types/chat";
import { hosted } from "@shared/testing/pageActionHost";

const visit = vi.fn();
const reload = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    useProp: () => ({ value: { value: null } }),
    usePage: () => ({ props: { shell } }),
    router: {
        visit: (href: string, options: { onFinish?: () => void }) => {
            visit(href, options);
            options.onFinish?.();
        },
        on: () => () => undefined,
        reload: (...args: Parameters<typeof reload>) => reload(...args),
    },
}));

vi.mock("@layouts/pageComponents", () => ({ pageComponent: () => "div" }));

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

const WAITS = {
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

function dock(items: DockItemData[], chatKey = "chat-1"): ChatDockData {
    return {
        items,
        chatKey,
        label: "Dock",
        overflowCount: 0,
        overflowLabel: "",
        closeFinished: action("Close all"),
    };
}

describe("ChatDock", () => {
    beforeEach(() => {
        localStorage.clear();
        visit.mockClear();
        reload.mockClear();
    });

    it("opens a collapsed dock when the same card is brought to the front", async () => {
        const old = item("older");
        const other = item("other");
        const shown = mount(hosted(ChatDock), { props: { dock: dock([old, other], "redocked-chat") } });

        await shown.get("[data-dock-fold]").trigger("click");
        expect(shown.get("[data-dock-fold]").attributes("aria-expanded")).toBe("false");

        const moved = { ...old, shownAt: "2026-12-29T00:00:01.000000Z" };
        await shown.setProps({ dock: dock([other, moved], "redocked-chat") });
        await flushPromises();

        expect(shown.get("[data-dock-fold]").attributes("aria-expanded")).toBe("true");
        expect(shown.findAll("[data-dock-key]").at(-1)?.attributes("data-dock-key")).toBe("older");
    });

    it("loads the counted older cards only when opened and keeps them in the dock", async () => {
        const withOlderCards = { ...dock([item("latest")]), overflowCount: 2, overflowLabel: "2 more" };
        const shown = mount(hosted(ChatDock), { props: { dock: withOlderCards } });
        const toggle = shown.get("[data-dock-overflow]");

        expect(toggle.text()).toBe("2 more");
        expect(reload).not.toHaveBeenCalled();

        await toggle.trigger("click");

        expect(reload).toHaveBeenCalledWith({ only: ["dockOverflow"], preserveErrors: true });

        await shown.setProps({ overflow: [item("first"), item("second")] });

        expect(shown.findAll("[data-dock-key]").map((card) => card.attributes("data-dock-key"))).toEqual([
            "first", "second", "latest",
        ]);

        await toggle.trigger("click");

        expect(shown.findAll("[data-dock-key]").map((card) => card.attributes("data-dock-key"))).toEqual(["latest"]);
    });

    it("counts no card that only looks as one that waits", () => {
        const value = { ...WAITS, tone: "waiting" as const, isWaitingForViewer: false };
        const looksWaiting = { ...item("2"), card: { ...item("2").card, value } };
        const shown = mount(hosted(ChatDock), { props: { dock: dock([item("1"), looksWaiting]) } });

        expect(shown.find("[data-dock-waiting]").exists()).toBe(false);
    });

    it("keeps the line under the top line as a border in both states, so opening the dock moves nothing", async () => {
        const shown = mount(hosted(ChatDock), { props: { dock: dock([item("1"), item("2")], "chat-5") } });
        const topLine = () => shown.get("[data-dock-fold]").classes();

        expect(topLine()).toEqual(expect.arrayContaining(["border-b", "border-line"]));

        await shown.get("[data-dock-fold]").trigger("click");

        expect(topLine()).toEqual(expect.arrayContaining(["border-b", "border-transparent"]));
    });

    it("shows nothing when nothing is docked", () => {
        const shown = mount(hosted(ChatDock), { props: { dock: dock([]) } });

        expect(shown.find("[data-chat-dock]").exists()).toBe(false);
    });

    it("shows each card with its dots and a cross, a pin only on one that is kept, and lets go through the page", async () => {
        const shown = mount(hosted(ChatDock), { props: { dock: dock([item("1"), item("2", true)]) } });

        expect(shown.findAll("[data-docked-card]")).toHaveLength(2);
        expect(shown.findAll("[data-dock-card-menu]")).toHaveLength(2);
        expect(shown.findAll("[data-dock-close]")).toHaveLength(2);
        expect(shown.findAll("[data-dock-pin]")).toHaveLength(1);

        await shown.get("[data-dock-pin]").trigger("click");
        await flushPromises();

        expect(visit.mock.calls[0][0]).toBe("/actions/Unpin");
    });

    it("has a line on top of several cards that counts them and those that wait, and none on one card", () => {
        const waiting = {
            ...item("2"),
            card: {
                ...item("2").card,
                value: WAITS,
            },
        };
        const several = mount(hosted(ChatDock), { props: { dock: dock([item("1"), waiting]) } });

        expect(several.get("[data-dock-fold]").text()).toContain("2");
        expect(several.get("[data-dock-waiting]").text()).toContain("1");

        const one = mount(hosted(ChatDock), { props: { dock: dock([item("1")]) } });

        expect(one.find("[data-dock-fold]").exists()).toBe(false);
    });

    it("folds with its cards kept out of reach, and stays folded in this browser", async () => {
        const shown = mount(hosted(ChatDock), { props: { dock: dock([item("1"), item("2")]) } });

        await shown.get("[data-dock-fold]").trigger("click");

        expect(shown.get("[data-dock-fold]").attributes("aria-expanded")).toBe("false");
        expect(shown.get("[data-fold-region] > div").attributes("inert")).toBeDefined();

        const again = mount(hosted(ChatDock), { props: { dock: dock([item("1"), item("2")]) } });

        expect(again.get("[data-dock-fold]").attributes("aria-expanded")).toBe("false");
    });

    it("hands the focus on to the card that takes the place of a closed one, and says so when there is none", async () => {
        const shown = mount(hosted(ChatDock), {
            props: { dock: dock([item("1"), item("2"), item("3")], "chat-9") },
            attachTo: document.body,
            global: { stubs: { transition: false, "transition-group": false } },
        });
        const focusOn = (key: string): void =>
            (shown.get(`[data-dock-key="${key}"] [data-dock-close]`).element as HTMLElement).focus();
        const focusedKey = (): string | undefined =>
            document.activeElement?.closest<HTMLElement>("[data-dock-key]")?.dataset.dockKey;

        focusOn("2");
        await shown.setProps({ dock: dock([item("1"), item("3")], "chat-9") });
        await flushPromises();

        expect(focusedKey()).toBe("3");

        focusOn("3");
        await shown.setProps({ dock: dock([item("1")], "chat-9") });
        await flushPromises();

        expect(focusedKey()).toBe("1");

        focusOn("1");
        await shown.setProps({ dock: dock([], "chat-9") });
        await flushPromises();

        expect(shown.findComponent(ChatDock).emitted("emptied")).toHaveLength(1);
        shown.unmount();
    });

    it("opens again when a card arrives that it was folded without, and that card arrives collapsed", async () => {
        const shown = mount(hosted(ChatDock), { props: { dock: dock([item("4"), item("5")], "chat-2") } });

        await shown.get("[data-dock-fold]").trigger("click");
        await shown.setProps({ dock: dock([item("4"), item("5"), item("6")], "chat-2") });

        expect(shown.get("[data-dock-fold]").attributes("aria-expanded")).toBe("true");
        expect(shown.findAll("[data-record-card-toggle]")[2].attributes("aria-expanded")).toBe("false");
    });

    it("starts with every card collapsed, opens one alone, and remembers it", async () => {
        const shown = mount(hosted(ChatDock), { props: { dock: dock([item("7"), item("8")], "chat-3") } });

        await shown.findAll("[data-record-card-toggle]")[0].trigger("click");

        const toggles = shown.findAll("[data-record-card-toggle]");

        expect([toggles[0].attributes("aria-expanded"), toggles[1].attributes("aria-expanded")]).toEqual([
            "true",
            "false",
        ]);

        const again = mount(hosted(ChatDock), { props: { dock: dock([item("7"), item("8")], "chat-3") } });

        expect(again.findAll("[data-record-card-toggle]")[0].attributes("aria-expanded")).toBe("true");
    });

    it("puts the cards that are done on one line, folded, with a way to close them all", async () => {
        const done = (key: string): DockItemData => ({ ...item(key), isFinished: true });
        const view = mount(hosted(ChatDock), {
            props: { dock: dock([done("a"), done("b"), item("running")]) },
        });

        expect(view.get("[data-done-cards-toggle]").text()).toContain("2");
        expect(view.findAll("[data-dock-card-frame]")).toHaveLength(1);
        expect(view.find("[data-dock-close-finished]").exists()).toBe(false);

        await view.get("[data-done-cards-toggle]").trigger("click");

        expect(view.findAll("[data-dock-card-frame]")).toHaveLength(3);
        expect(view.get("[data-dock-finished] [data-record-card-toggle]").attributes("aria-expanded")).toBe("false");

        await view.get("[data-dock-close-finished]").trigger("click");
        await flushPromises();

        expect(visit.mock.calls[0][0]).toBe("/actions/Close all");
    });

    it("folds a card that has a place in the chat, and keeps it apart from those that are done", () => {
        const placed = (key: string): DockItemData => ({
            ...item(key),
            isFinished: true,
            place: { entryId: `entry-${key}`, position: key },
        });
        const view = mount(hosted(ChatDock), { props: { dock: dock([placed("x"), placed("y")], "chat-4") } });

        expect(view.find("[data-dock-finished]").exists()).toBe(false);
        expect(view.findAll("[data-record-card-toggle]").map((line) => line.attributes("aria-expanded"))).toEqual([
            "false",
            "false",
        ]);
    });

    it("keeps a single finished card on its own line", () => {
        const done = { ...item("a"), isFinished: true };
        const view = mount(hosted(ChatDock), { props: { dock: dock([done, item("b")]) } });

        expect(view.find("[data-dock-finished]").exists()).toBe(false);
        expect(view.findAll("[data-dock-card-frame]")).toHaveLength(2);
    });
});
