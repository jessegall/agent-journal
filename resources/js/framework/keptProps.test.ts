// @vitest-environment happy-dom
import { beforeEach, describe, expect, test, vi } from "vitest";
import type { ActiveVisit, Page, PendingVisit } from "@inertiajs/core";
import { KeptPropsMiddleware, SHOWN_PAGE_HEADER } from "./keptProps";

const browser = vi.hoisted(() => ({
    page: {} as Record<string, unknown>,
    reload: vi.fn(),
    visit: vi.fn(),
}));

vi.mock("@inertiajs/vue3", () => ({ usePage: () => browser.page, router: { visit: browser.visit } }));
vi.mock("@shared/automaticRequests", () => ({ reloadAutomatically: browser.reload }));

let isLive = true;
let middleware: KeptPropsMiddleware;

beforeEach(() => {
    isLive = true;
    browser.reload.mockReset();
    browser.visit.mockReset();
    vi.restoreAllMocks();
    browser.page = {
        component: "record/Record",
        url: "/records/1",
        props: { entries: ["hello"], dock: { cards: [] }, agentMenu: null, layout: { openPanel: null } },
        liveProps: { dock: { listeners: [{ channel: "a", events: ["DockItemEvent"] }] } },
        scrollProps: { entries: { pageName: "before" } },
    };
    middleware = new KeptPropsMiddleware(() => isLive);
});

function visitTo(address: string, options: Partial<PendingVisit> = {}): PendingVisit {
    return {
        id: "visit",
        method: "get",
        url: new URL(address, window.location.origin),
        only: [],
        except: [],
        reset: [],
        headers: { "X-Own": "1" },
        ...options,
    } as PendingVisit;
}

function shownHeaderOf(visit: PendingVisit): string | undefined {
    middleware.handlers().before?.({ visit });

    return visit.headers[SHOWN_PAGE_HEADER];
}

function answer(names: string[], overrides: Record<string, unknown> = {}): Page {
    return {
        component: "record/Record",
        url: "/records/1/activity",
        props: { layout: { openPanel: "activity" }, keptProps: { from: "/records/1", names } },
        ...overrides,
    } as unknown as Page;
}

function show(page: Page): Page {
    middleware.handlers().beforeUpdate?.({ page } as never);
    middleware.handlers().success?.({ page } as never);

    return page;
}

describe("a visit", () => {
    test("names the address shown, with its query, beside the headers it has", () => {
        browser.page.url = "/lists?filter=open#third";
        const visit = visitTo("/lists/1?filter=open");

        expect(shownHeaderOf(visit)).toBe("/lists?filter=open");
        expect(visit.headers["X-Own"]).toBe("1");
    });

    test("that prefetches names it too, so the prefetched page is used only from the page it was read for", () => {
        expect(shownHeaderOf(visitTo("/records/1/activity", { prefetch: true } as never))).toBe("/records/1");
    });

    test.each([
        ["a write", visitTo("/records/1/messages", { method: "post" })],
        ["a reload of some props", visitTo("/records/1/activity", { only: ["dock"] })],
        ["a reload without some props", visitTo("/records/1/activity", { except: ["dock"] })],
        ["a reload that resets a list", visitTo("/records/1/activity", { reset: ["entries"] })],
        ["the page shown, opened again", visitTo("/records/1")],
        ["the page shown, at another place of it", visitTo("/records/1#message-3")],
    ])("does not name it for %s", (_, visit) => {
        expect(shownHeaderOf(visit)).toBeUndefined();
    });

    test("does not name it while the live connection is lost, as the values shown may be old", () => {
        isLive = false;

        expect(shownHeaderOf(visitTo("/records/1/activity"))).toBeUndefined();
    });
});

describe("the page that comes back", () => {
    test("gets the values left out, also one that is null, and keeps its own", () => {
        const page = show(answer(["entries", "dock", "agentMenu"]));

        expect(page.props).toEqual({
            entries: ["hello"],
            dock: { cards: [] },
            agentMenu: null,
            layout: { openPanel: "activity" },
        });
    });

    test("gets the values as they are when it shows, not as they were when it was asked for", () => {
        const page = answer(["entries"]);
        browser.page.props = { entries: ["hello", "and again"] };

        expect(show(page).props.entries).toEqual(["hello", "and again"]);
    });

    test("goes on listening for the values it kept, beside its own", () => {
        const own = { listeners: [{ channel: "a", events: ["ToolEvent"] }] };
        const page = show(answer(["entries", "dock"], { liveProps: { layout: own } }));

        expect(Object.keys(page.liveProps ?? {}).sort()).toEqual(["dock", "layout"]);
        expect(page.liveProps?.layout).toEqual(own);
    });

    test("goes on from the page of entries it had read", () => {
        expect(show(answer(["entries"])).scrollProps).toEqual({ entries: { pageName: "before" } });
    });

    test("without anything left out is left alone", () => {
        const page = { component: "list/Show", url: "/lists/1", props: { title: "List" } } as unknown as Page;

        expect(show(page)).toEqual({ component: "list/Show", url: "/lists/1", props: { title: "List" } });
    });

    test.each([
        ["another page is shown by now", () => (browser.page.url = "/lists")],
        ["a value is not there", () => (browser.page.props = { entries: undefined })],
    ])("is loaded whole when %s, and the page shown stays until then", (_, change) => {
        change();

        const page = show(answer(["entries"]));

        middleware.handlers().finish?.({ visit: visitTo("/records/1/activity") as ActiveVisit });

        expect(browser.visit).toHaveBeenCalledExactlyOnceWith("/records/1/activity");
        expect(page.props).toEqual(browser.page.props);
        expect(page.url).toBe(browser.page.url);
        expect(page.scrollProps).toEqual(browser.page.scrollProps);

        const visit = visitTo("/records/1/activity");

        middleware.handlers().before?.({ visit } as never);

        expect(visit.headers[SHOWN_PAGE_HEADER]).toBeUndefined();
    });
});

describe("a kept value whose reload was under way", () => {
    function startReload(only: string[], id = "reload"): void {
        middleware.handlers().start?.({ visit: visitTo("/records/1", { id, only } as never) as ActiveVisit });
    }

    function finishReload(id = "reload"): void {
        middleware.handlers().finish?.({ visit: visitTo("/records/1", { id } as never) as ActiveVisit });
    }

    test("is read again once the new page shows, and only that one", () => {
        startReload(["dock", "layout"]);
        show(answer(["entries", "dock"]));

        expect(browser.reload).toHaveBeenCalledExactlyOnceWith({ only: ["dock"] });
    });

    test("is read again only once", () => {
        startReload(["dock"]);
        show(answer(["dock"]));
        finishReload();
        middleware.handlers().success?.({} as never);

        expect(browser.reload).toHaveBeenCalledOnce();
    });

    test("is not read again when the reload was done before", () => {
        startReload(["dock"]);
        finishReload();
        show(answer(["dock"]));

        expect(browser.reload).not.toHaveBeenCalled();
    });
});
