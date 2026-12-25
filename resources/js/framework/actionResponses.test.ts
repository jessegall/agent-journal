// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, test, vi } from "vitest";
import { createApp, h, nextTick, type App } from "vue";
import { createInertiaApp, http, router, usePage } from "@inertiajs/vue3";
import { HttpCancelledError, type HttpRequestConfig, type HttpResponse } from "@inertiajs/core";
import { ACTION_HEADER, CHANGES } from "@shared/actionChanges";
import { ActionResponseMiddleware } from "./actionResponses";
import { ChildPageMiddleware, SHOWN_PAGE_HEADER } from "./childPage";
import { useRouterMiddleware } from "./routerMiddleware";

/**
 * These run on Inertia's own router, with a server that answers when the test lets it.
 */

type Json = Record<string, unknown>;
type Asked = { path: string; headers: Record<string, string>; answer: (page: Json) => Promise<void> };

const LIVE = { listeners: [{ channel: "shelves", events: ["ShelfEvent"] }] };

const follower = { begin: vi.fn(), end: vi.fn() };
const pages = new ChildPageMiddleware(() => true);

let asked: Asked[] = [];
let app: App | undefined;
let isConnected = true;
let unwrap = (): void => undefined;

beforeEach(async () => {
    asked = [];
    isConnected = true;
    follower.begin.mockReset();
    follower.end.mockReset();
    document.body.innerHTML = '<div id="app"></div>';
    window.history.replaceState({}, "", "/shelves/1");
    unwrap = useRouterMiddleware([new ActionResponseMiddleware(() => isConnected, follower, pages)]);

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

        asked.push({
            path: new URL(config.url, window.location.origin).pathname,
            headers: config.headers as Record<string, string>,
            answer: async (page) => {
                resolve({ status: 200, data: JSON.stringify(page), headers: { "x-inertia": "true" } });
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

/** The shelf, whole. */
function shelf(id: number): Json {
    return {
        component: "shelf/Index",
        url: `/shelves/${id}`,
        version: "1",
        props: { errors: {}, live: `live of ${id}`, books: `books of ${id}` },
        liveProps: { live: LIVE, books: LIVE },
    };
}

/** What an action changed of the first shelf. */
function changed(props: Json, url = "/shelves/1"): Json {
    return { component: "shelf/Index", url, version: "1", props: { errors: {}, ...props }, liveProps: { live: LIVE } };
}

async function press(options: Json = {}, address = "/shelves/1/books"): Promise<Asked> {
    router.visit(address, { method: "post", ...options });
    await settle();

    return asked.at(-1) as Asked;
}

function shown(): Json {
    const { errors: _errors, ...props } = usePage().props as Json;

    return props;
}

describe("an action that names no props", () => {
    test("asks for what it changes, and names itself and the page shown", async () => {
        const action = await press({ headers: { "X-Own": "1" } });

        expect(action.headers["X-Inertia-Partial-Data"]).toBe(CHANGES);
        expect(action.headers["X-Inertia-Partial-Component"]).toBe("shelf/Index");
        expect(action.headers[SHOWN_PAGE_HEADER]).toBe("/shelves/1");
        expect(action.headers[ACTION_HEADER]).toMatch(/^[a-z0-9-]{1,40}$/);
        expect(action.headers["X-Own"]).toBe("1");
        expect(follower.begin).toHaveBeenCalledExactlyOnceWith(action.headers[ACTION_HEADER]);
    });

    test("puts what it changed in the page, and leaves the rest as it is", async () => {
        const action = await press();

        await action.answer(changed({ live: "new" }));

        expect(shown()).toEqual({ live: "new", books: "books of 1" });
        expect(Object.keys(usePage().liveProps ?? {}).sort()).toEqual(["books", "live"]);
        expect(follower.end).toHaveBeenCalledExactlyOnceWith(action.headers[ACTION_HEADER], ["live"]);
    });

    test("gives its errors to who sent it", async () => {
        const onError = vi.fn();
        const onSuccess = vi.fn();

        await (await press({ onError, onSuccess })).answer(changed({ errors: { name: "Too long." } }));

        expect(onError).toHaveBeenCalledExactlyOnceWith({ name: "Too long." });
        expect(onSuccess).not.toHaveBeenCalled();
        expect(shown()).toEqual({ live: "live of 1", books: "books of 1" });
    });

    test("has an open dialog read itself again", async () => {
        (usePage().props as Json).dialog = { key: "open" };

        await (await press()).answer(changed({ live: "new" }));

        expect(shown()).not.toHaveProperty("dialog");
    });

    test("shows the page it goes to, without what only the page before had", async () => {
        const childPage = { from: "/shelves/1", kept: [], dropped: ["books"] };

        await (await press()).answer(changed({ live: "live of 2", childPage }, "/shelves/2"));

        expect(shown()).toEqual({ live: "live of 2" });
        expect(window.location.pathname).toBe("/shelves/2");
        expect(follower.end).toHaveBeenCalledExactlyOnceWith(expect.any(String), ["live"]);
    });

    test("leaves a page of another component it goes to live, also after the next action", async () => {
        const childPage = { from: "/shelves/1", kept: [], dropped: ["books"] };
        const room = {
            component: "room/Index",
            url: "/rooms/1",
            version: "1",
            props: { errors: {}, live: "live of the room", books: "books of the room", childPage },
            liveProps: { live: LIVE, books: LIVE },
        };

        await (await press()).answer(room);
        await (await press()).answer({ ...room, props: { errors: {} }, liveProps: {} });

        expect(shown()).toEqual({ live: "live of the room", books: "books of the room" });
        expect(Object.keys(usePage().liveProps ?? {}).sort()).toEqual(["books", "live"]);
    });

    test("keeps what the page it goes to left out, as it did not change", async () => {
        const childPage = { from: "/shelves/1", kept: ["books"], dropped: [] };

        await (await press()).answer(changed({ live: "live of 2", childPage }, "/shelves/2"));

        expect(shown()).toEqual({ live: "live of 2", books: "books of 1" });
        expect(Object.keys(usePage().liveProps ?? {}).sort()).toEqual(["books", "live"]);
        expect(asked).toHaveLength(1);
    });

    test("reads what it keeps again when nothing keeps that right", async () => {
        const childPage = { from: "/shelves/1", kept: ["count"], dropped: [] };

        (usePage().props as Json).count = 1;

        await (await press()).answer(changed({ live: "live of 2", childPage }, "/shelves/2"));

        expect(asked.at(-1)?.headers["X-Inertia-Partial-Data"]).toBe("count");
    });

    test("leaves the page the viewer went to meanwhile as it is", async () => {
        const action = await press({ async: true });

        await (await press({ method: "get" }, "/shelves/2")).answer(shelf(2));
        await action.answer(changed({ live: "new" }));

        expect(shown()).toEqual({ live: "live of 2", books: "books of 2" });
        expect(window.location.pathname).toBe("/shelves/2");
        expect(follower.end).toHaveBeenCalledExactlyOnceWith(expect.any(String), []);
    });

    test("ends for the follower when it is cancelled", async () => {
        await press();

        router.cancelAll();
        await settle();

        expect(follower.end).toHaveBeenCalledExactlyOnceWith(expect.any(String), []);
    });
});

describe("an action that names its own props", () => {
    test.each([
        ["those it wants", { only: ["live"] }, "live"],
        ["those it leaves out", { except: ["live"] }, undefined],
    ])("asks for them as before, by %s, and is followed", async (_what, options, asked) => {
        const action = await press(options);

        expect(action.headers["X-Inertia-Partial-Data"]).toBe(asked);
        expect(follower.begin).toHaveBeenCalledExactlyOnceWith(action.headers[ACTION_HEADER]);
    });

    test("says which live props it brought, and leaves the dialog it asked for", async () => {
        const action = await press({ only: ["live", "dialog"] });

        await action.answer(changed({ live: "new", dialog: { key: "open" } }));

        expect(shown()).toEqual({ live: "new", books: "books of 1", dialog: { key: "open" } });
        expect(follower.end).toHaveBeenCalledExactlyOnceWith(action.headers[ACTION_HEADER], ["live"]);
    });
});

describe("a visit that is left alone", () => {
    test.each([
        ["that reads", { method: "get" }],
        ["that reads some props", { method: "get", only: ["live"] }],
    ])("%s", async (_what, options) => {
        const visit = await press(options);

        expect(visit.headers[ACTION_HEADER]).toBeUndefined();
        expect(visit.headers["X-Inertia-Partial-Data"]).not.toBe(CHANGES);
        expect(follower.begin).not.toHaveBeenCalled();
    });

    test("while the connection is lost, as the rest of the page may be old", async () => {
        isConnected = false;

        expect((await press()).headers["X-Inertia-Partial-Data"]).toBeUndefined();
    });
});
