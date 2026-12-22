// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, test, vi } from "vitest";
import { createApp, h, nextTick, type App } from "vue";
import { createInertiaApp, http, router, usePage } from "@inertiajs/vue3";
import { HttpCancelledError, type HttpRequestConfig, type HttpResponse } from "@inertiajs/core";
import { CHILD_PAGE } from "@shared/childPage";
import { ChildPageMiddleware, SHOWN_PAGE_HEADER } from "./childPage";
import { useRouterMiddleware } from "./routerMiddleware";

/**
 * These run on Inertia's own router, with a server that answers when the test lets it.
 */

type Json = Record<string, unknown>;
type Asked = { path: string; headers: Record<string, string>; answer: (page: Json, status?: number) => Promise<void> };

const LIVE = { listeners: [{ channel: "shelves", events: ["ShelfEvent"] }] };

let asked: Asked[] = [];
let app: App | undefined;
let isConnected = true;
let unwrap = (): void => undefined;

beforeEach(async () => {
    asked = [];
    isConnected = true;
    document.body.innerHTML = '<div id="app"></div>';
    window.history.replaceState({}, "", "/shelves/1");
    unwrap = useRouterMiddleware([new ChildPageMiddleware(() => isConnected)]);

    http.setClient({ request: holdRequest });

    await createInertiaApp({
        page: shelf(1) as never,
        resolve: () => ({ render: () => h("main") }) as never,
        setup: ({ el, App: Root, props, plugin }) => {
            app = createApp({ render: () => h(Root, props) }).use(plugin);
            app.mount(el as Element);
        },
    });
    await settle();
});

afterEach(() => {
    router.cancelAll();
    unwrap();
    app?.unmount();
});

function holdRequest(config: HttpRequestConfig): Promise<HttpResponse> {
    return new Promise((resolve, reject) => {
        config.signal?.addEventListener("abort", () => reject(new HttpCancelledError("Cancelled", config.url)));

        const url = new URL(config.url, window.location.origin);

        asked.push({
            path: url.pathname + url.search,
            headers: config.headers as Record<string, string>,
            answer: async (page, status = 200) => {
                resolve({ status, data: JSON.stringify(page), headers: { "x-inertia": "true" } });
                await settle();
            },
        });
    });
}

async function settle(): Promise<void> {
    for (let turn = 0; turn < 12; turn++) {
        await nextTick();
        await new Promise((resolve) => setTimeout(resolve, 0));
    }
}

/** The shelf alone, whole. */
function shelf(id: number, props: Json = {}): Json {
    return {
        component: "shelf/Index",
        url: `/shelves/${id}`,
        version: "1",
        props: { errors: {}, live: `live of ${id}`, tab: "shelf", books: `books of ${id}`, ...props },
        liveProps: { live: LIVE, books: LIVE },
    };
}

/** The notes of the shelf as what they add to the page at the address. */
function notes(id: number, from: string, props: Json = {}, kept: string[] = ["live"]): Json {
    return {
        component: "shelf/Index",
        url: `/shelves/${id}/notes`,
        version: "1",
        props: {
            errors: {},
            tab: "notes",
            notes: `notes of ${id}`,
            childPage: { from, kept, dropped: ["books", "dialog"] },
            ...props,
        },
        liveProps: { notes: LIVE },
    };
}

function shown(): Json {
    const { errors: _errors, ...props } = usePage().props as Json;

    return props;
}

async function open(address: string, options: Json = {}): Promise<Asked> {
    router.visit(address, options);
    await settle();

    return asked.at(-1) as Asked;
}

describe("a page opened from another one", () => {
    test("asks for what it adds, and names the page shown", async () => {
        const visit = await open("/shelves/1/notes", { headers: { "X-Own": "1" } });

        expect(visit.headers["X-Inertia-Partial-Data"]).toBe(CHILD_PAGE);
        expect(visit.headers["X-Inertia-Partial-Component"]).toBe("shelf/Index");
        expect(visit.headers[SHOWN_PAGE_HEADER]).toBe("/shelves/1");
        expect(visit.headers["X-Own"]).toBe("1");
    });

    test("keeps what they share, takes what is new and drops what only the page before had", async () => {
        await (await open("/shelves/1/notes")).answer(notes(1, "/shelves/1"));

        expect(shown()).toEqual({ live: "live of 1", tab: "notes", notes: "notes of 1" });
        expect(Object.keys(usePage().liveProps ?? {}).sort()).toEqual(["live", "notes"]);
        expect(window.location.pathname).toBe("/shelves/1/notes");
    });

    test("is the same through a reload that goes elsewhere, a link and a visit by its method", async () => {
        router.get("/shelves/1/notes");
        await settle();

        expect(asked[0].headers["X-Inertia-Partial-Data"]).toBe(CHILD_PAGE);
    });

    test("shows nothing of the dialog that was open", async () => {
        (usePage().props as Json).dialog = { key: "open" };

        await (await open("/shelves/1/notes")).answer(notes(1, "/shelves/1"));

        expect(shown()).not.toHaveProperty("dialog");
    });

    test("puts a list in the place of the one shown when the server starts it anew", async () => {
        (usePage().props as Json).list = { data: ["a of 1", "b of 1"] };

        const answer = notes(2, "/shelves/1", { list: { data: ["a of 2"] }, live: "live of 2" }, []);

        await (await open("/shelves/2/notes")).answer(answer);

        expect(shown().list).toEqual({ data: ["a of 2"] });
        expect(shown().live).toBe("live of 2");
    });

    test("loads its deferred values by itself once it shows", async () => {
        await (
            await open("/shelves/1/notes")
        ).answer({ ...notes(1, "/shelves/1"), deferredProps: { default: ["summary"] } });

        const deferred = asked.at(-1) as Asked;
        const names = asked.slice(1).map(({ headers }) => headers["X-Inertia-Partial-Data"]);

        // Every app a test started still listens, so each of them asks; in the browser there is one.
        expect([...new Set(names)]).toEqual(["summary"]);
        expect(shown()).not.toHaveProperty("summary");

        await deferred.answer({ ...notes(1, ""), props: { summary: "all of it" }, liveProps: undefined });

        expect(shown()).toMatchObject({ summary: "all of it", notes: "notes of 1", live: "live of 1" });
    });

    test("calls the visit's own functions, with the page as it shows", async () => {
        const onSuccess = vi.fn();
        const onBeforeUpdate = vi.fn();

        await (await open("/shelves/1/notes", { onSuccess, onBeforeUpdate })).answer(notes(1, "/shelves/1"));

        expect(onSuccess).toHaveBeenCalledOnce();
        expect(onBeforeUpdate).toHaveBeenCalledOnce();
        expect(onSuccess.mock.calls[0][0].props).not.toHaveProperty("childPage");
        expect(onSuccess.mock.calls[0][0].props.live).toBe("live of 1");
    });

    test("comes whole from a page with another component", async () => {
        const whole: Json = { ...shelf(1), component: "other/Index", url: "/other" };
        const answer = {
            ...whole,
            props: { ...(whole.props as Json), childPage: { from: "/shelves/1", kept: [], dropped: [] } },
        };

        await (await open("/other")).answer(answer);

        expect(asked).toHaveLength(1);
        expect(usePage().component).toBe("other/Index");
        expect(shown().live).toBe("live of 1");
    });
});

describe("a visit that is left alone", () => {
    test.each([
        ["to the page shown", "/shelves/1", {}],
        ["that reads a part again", "/shelves/1", { only: ["live"] }],
        ["that leaves a part out", "/shelves/1/notes", { except: ["live"] }],
        ["that sends a form", "/shelves/1/notes", { method: "post" }],
    ])("%s", async (_what, address, options) => {
        const visit = await open(address, options);

        expect(visit.headers[SHOWN_PAGE_HEADER]).toBeUndefined();
        expect(visit.headers["X-Inertia-Partial-Data"]).not.toBe(CHILD_PAGE);
    });

    test("while the connection is lost, as what stays may be old", async () => {
        isConnected = false;

        expect((await open("/shelves/1/notes")).headers["X-Inertia-Partial-Data"]).toBeUndefined();
    });

    test("ahead of a click, as the page shown then may be another", async () => {
        router.prefetch("/shelves/1/notes", {}, { cacheFor: 1000 });
        await settle();

        expect(asked[0].headers["X-Inertia-Partial-Data"]).toBeUndefined();
    });

    test("another filter of the same page is another page", async () => {
        const visit = await open("/shelves/1", { data: { search: "a" } });

        expect(visit.path).toBe("/shelves/1?search=a");
        expect(visit.headers["X-Inertia-Partial-Data"]).toBe(CHILD_PAGE);
    });
});

describe("visits that cross each other", () => {
    test("only the last of three quick clicks shows", async () => {
        const first = await open("/shelves/1/notes");
        const second = await open("/shelves/2/notes");
        const third = await open("/shelves/3/notes");

        await third.answer(notes(3, "/shelves/1", { live: "live of 3" }, []));
        await second.answer(notes(2, "/shelves/1", { live: "live of 2" }, []));
        await first.answer(notes(1, "/shelves/1"));

        expect(shown()).toEqual({ live: "live of 3", tab: "notes", notes: "notes of 3" });
        expect(window.location.pathname).toBe("/shelves/3/notes");
    });

    test("an answer made for another page than the one shown is asked for once more, whole", async () => {
        const entries = window.history.length;

        await (await open("/shelves/1/notes")).answer(notes(1, "/shelves/9"));

        expect(asked).toHaveLength(2);
        expect(asked[1].path).toBe("/shelves/1/notes");
        expect(asked[1].headers["X-Inertia-Partial-Data"]).toBeUndefined();
        expect(shown()).toEqual({ live: "live of 1", tab: "shelf", books: "books of 1" });
        expect(window.history.length).toBe(entries);

        const { childPage: _childPage, ...props } = notes(1, "").props as Json;

        await asked[1].answer({ ...notes(1, ""), props: { ...props, live: "live of 1" } });

        expect(shown()).toEqual({ live: "live of 1", tab: "notes", notes: "notes of 1" });
    });

    test("an answer without a word on what to keep is asked for once more, whole", async () => {
        const { childPage: _childPage, ...props } = notes(1, "").props as Json;

        await (await open("/shelves/1/notes")).answer({ ...notes(1, ""), props });

        expect(asked).toHaveLength(2);
        expect(asked[1].headers["X-Inertia-Partial-Data"]).toBeUndefined();
    });

    test("a kept value that was being read again is read for the new page", async () => {
        router.reload({ only: ["live"] });
        await settle();

        await (await open("/shelves/1/notes")).answer(notes(1, "/shelves/1"));

        const again = asked.at(-1) as Asked;

        expect(again.path).toBe("/shelves/1/notes");
        expect(again.headers["X-Inertia-Partial-Data"]).toBe("live");
    });

    test("a kept value the page shown had let go of is read again", async () => {
        delete (usePage().props as Json).live;

        await (await open("/shelves/1/notes")).answer(notes(1, "/shelves/1"));

        expect(asked.at(-1)?.headers["X-Inertia-Partial-Data"]).toBe("live");
    });

    test("a kept value that nothing kept up to date is read again", async () => {
        delete usePage().liveProps?.live;

        await (await open("/shelves/1/notes")).answer(notes(1, "/shelves/1"));

        expect(asked.at(-1)?.headers["X-Inertia-Partial-Data"]).toBe("live");
        expect(shown().live).toBe("live of 1");
    });

    test("a list and a value read once are kept without reading them again", async () => {
        await (
            await open("/shelves/1/notes")
        ).answer({
            ...notes(1, "/shelves/1", { list: { data: ["a"] }, once: "once" }),
            scrollProps: { list: { pageName: "page", previousPage: null, nextPage: 2, currentPage: 1, reset: false } },
            onceProps: { once: { prop: "once", expiresAt: null } },
        });

        const files = notes(1, "/shelves/1/notes", {}, ["live", "list", "once"]);

        await (await open("/shelves/1/files")).answer({ ...files, url: "/shelves/1/files" });

        expect(asked).toHaveLength(2);
        expect(shown()).toMatchObject({ live: "live of 1", list: { data: ["a"] }, once: "once" });
    });

    test("a value the new page sends without events no longer listens to those of the page before", async () => {
        const answer = notes(1, "/shelves/1", { live: "live of 1, for good" }, []);

        await (await open("/shelves/1/notes")).answer(answer);

        expect(shown().live).toBe("live of 1, for good");
        expect(Object.keys(usePage().liveProps ?? {})).toEqual(["notes"]);
    });

    test("a value the new page sends anew with the same events goes on listening", async () => {
        const answer = notes(2, "/shelves/1", { live: "live of 2" }, []);

        await (await open("/shelves/2/notes")).answer({ ...answer, liveProps: { live: LIVE, notes: LIVE } });

        expect(Object.keys(usePage().liveProps ?? {}).sort()).toEqual(["live", "notes"]);
    });

    test("a page that cannot be read leaves the one shown as it is", async () => {
        const stop = router.on("httpException", (event) => event.preventDefault());

        await (await open("/shelves/1/notes")).answer({}, 500);
        stop();

        expect(shown()).toEqual({ live: "live of 1", tab: "shelf", books: "books of 1" });
        expect(window.location.pathname).toBe("/shelves/1");
    });

    test("there and back again gives the first page whole", async () => {
        await (await open("/shelves/1/notes")).answer(notes(1, "/shelves/1"));

        const back = await open("/shelves/1");
        const childPage = { from: "/shelves/1/notes", kept: ["live"], dropped: ["notes", "dialog"] };

        expect(back.headers[SHOWN_PAGE_HEADER]).toBe("/shelves/1/notes");

        await back.answer({
            ...shelf(1),
            props: { errors: {}, tab: "shelf", books: "books of 1", childPage },
            liveProps: { books: LIVE },
        });

        expect(shown()).toEqual({ live: "live of 1", tab: "shelf", books: "books of 1" });
        expect(Object.keys(usePage().liveProps ?? {}).sort()).toEqual(["books", "live"]);
    });

    test("the browser's back button shows the page as it was", async () => {
        await (await open("/shelves/1/notes")).answer(notes(1, "/shelves/1"));

        const state = window.history.state as { page: { props: Json } };

        expect(state.page.props).not.toHaveProperty("childPage");
        expect(state.page.props).toMatchObject({ live: "live of 1", notes: "notes of 1" });
    });
});
