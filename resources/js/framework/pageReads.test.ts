// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, test } from "vitest";
import { createApp, h, nextTick, type App } from "vue";
import { createInertiaApp, http, router, usePage } from "@inertiajs/vue3";
import { HttpCancelledError, type HttpRequestConfig, type HttpResponse } from "@inertiajs/core";
import { CAUSE_HEADER, ownVisitOptions, reloadAutomatically, visitAutomatically } from "@shared/automaticRequests";
import { ChildPageMiddleware } from "./childPage";
import { PageReadsMiddleware } from "./pageReads";
import { useRouterMiddleware } from "./routerMiddleware";

/**
 * These run on Inertia's own router, with a server that answers when the test lets it.
 */

type Json = Record<string, unknown>;

interface Asked {
    method: string;
    path: string;
    only: string;
    cause: string | undefined;
    isCancelled: boolean;
    answer: (page: Json) => Promise<void>;
    fail: () => Promise<void>;
}

const LIVE = { listeners: [{ channel: "shelves", events: ["ShelfEvent"] }] };

let asked: Asked[] = [];
let stale: string[] = [];
let app: App | undefined;
let unwrap = (): void => undefined;

beforeEach(async () => {
    asked = [];
    stale = [];
    document.body.innerHTML = '<div id="app"></div>';
    window.history.replaceState({}, "", "/shelves/1");

    const pageReads = new PageReadsMiddleware(() => stale.splice(0));

    unwrap = useRouterMiddleware([
        new ChildPageMiddleware(
            () => true,
            () => pageReads.takeUnread(),
        ),
        pageReads,
    ]);

    http.setClient({ request: holdRequest });

    await createInertiaApp({
        page: shelf() as never,
        defaults: { visitOptions: ownVisitOptions },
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
        const url = new URL(config.url, window.location.origin);
        const headers = config.headers as Record<string, string>;

        const request: Asked = {
            method: String(config.method).toLowerCase(),
            path: url.pathname + url.search,
            only: headers["X-Inertia-Partial-Data"] ?? "",
            cause: headers[CAUSE_HEADER],
            isCancelled: false,
            answer: async (page) => {
                resolve({ status: 200, data: JSON.stringify(page), headers: { "x-inertia": "true" } });
                await settle();
            },
            fail: async () => {
                reject(new HttpCancelledError("Cancelled", config.url));
                await settle();
            },
        };

        config.signal?.addEventListener("abort", () => {
            request.isCancelled = true;
            reject(new HttpCancelledError("Cancelled", config.url));
        });

        asked.push(request);
    });
}

async function settle(): Promise<void> {
    for (let turn = 0; turn < 12; turn++) {
        await nextTick();
        await new Promise((resolve) => setTimeout(resolve, 0));
    }
}

function shelf(props: Json = {}): Json {
    return {
        component: "shelf/Index",
        url: "/shelves/1",
        version: "1",
        props: { errors: {}, live: "live", books: "books", ...props },
        liveProps: { live: LIVE, books: LIVE },
    };
}

/** The notes of the shelf as what they add to it: the live value stays. */
function notes(): Json {
    return {
        component: "shelf/Index",
        url: "/shelves/1/notes",
        version: "1",
        props: { errors: {}, notes: "notes", childPage: { from: "/shelves/1", kept: ["live"], dropped: ["books"] } },
        liveProps: { notes: LIVE },
    };
}

async function start(send: () => void): Promise<Asked> {
    send();
    await settle();

    return asked.at(-1) as Asked;
}

const openNotes = (): Promise<Asked> => start(() => router.visit("/shelves/1/notes"));

const askedFor = (): string[] => asked.map(({ path, only }) => `${path} ${only}`);

describe("opening another page", () => {
    test("cancels every read of the page left", async () => {
        const live = await start(() => reloadAutomatically({ only: ["live"] }));
        const books = await start(() => router.reload({ only: ["books"] }));
        const opened = await openNotes();

        expect([live.isCancelled, books.isCancelled, opened.isCancelled]).toEqual([true, true, false]);
    });

    test("holds the reads the journal starts by itself until the other page shows", async () => {
        const opened = await openNotes();

        await start(() => reloadAutomatically({ only: ["live"] }));
        expect(asked).toHaveLength(1);

        await opened.answer(notes());
        expect(askedFor().slice(1)).toEqual(["/shelves/1/notes live"]);
    });

    test("reads again on the other page only what it still shows", async () => {
        await start(() => reloadAutomatically({ only: ["live"] }));
        await start(() => router.reload({ only: ["books"] }));
        await (await openNotes()).answer(notes());

        expect(askedFor().slice(3)).toEqual(["/shelves/1/notes live"]);
    });

    test("reads there what a live update made stale just before", async () => {
        stale = ["live"];
        await (await openNotes()).answer(notes());

        expect(askedFor().slice(1)).toEqual(["/shelves/1/notes live"]);
    });

    test("does not stop a clock that waits for its last read to end", async () => {
        const opened = await openNotes();
        const clock = router.poll(1, { only: ["live"] }, { mode: "rest" });

        await settle();
        expect(asked).toHaveLength(1);

        await opened.answer(notes());
        await asked[1].answer(notes());
        await settle();
        clock.stop();

        expect(askedFor().slice(1)).toEqual(["/shelves/1/notes live", "/shelves/1/notes live"]);
    });

    test("says of a read on a clock that no viewer made it, and not of the same read by hand", async () => {
        const clock = router.poll(1, { only: ["books"] }, { mode: "rest" });

        await settle();
        clock.stop();
        await asked[0].answer(shelf());

        router.reload({ only: ["books"] });
        await settle();

        expect(asked.map(({ only, cause }) => [only, cause])).toEqual([
            ["books", "automatic"],
            ["books", undefined],
        ]);
    });

    test("never cancels what is being saved", async () => {
        const saved = await start(() => router.post("/shelves", { name: "New" }, { async: true }));

        await openNotes();

        expect([saved.method, saved.isCancelled]).toEqual(["post", false]);
    });

    test("reads what it cancelled after all when the other page does not come", async () => {
        await start(() => reloadAutomatically({ only: ["live"] }));
        await (await openNotes()).fail();

        expect(usePage().url).toBe("/shelves/1");
        expect(askedFor().slice(2)).toEqual(["/shelves/1 live"]);
    });

    test("lets no page the journal opens by itself take its place", async () => {
        const opened = await openNotes();

        await start(() => visitAutomatically("/shelves/1/loans"));
        await opened.answer(notes());

        expect([opened.isCancelled, asked.length, usePage().url]).toEqual([false, 1, "/shelves/1/notes"]);
    });

    test("goes on while something is saved on the page left", async () => {
        const opened = await openNotes();
        const saved = await start(() => router.post("/shelves/1/books", { title: "New" }));

        await saved.answer(shelf());
        await opened.answer(notes());

        expect([opened.isCancelled, saved.isCancelled, usePage().url]).toEqual([false, false, "/shelves/1/notes"]);
    });

    test("opens a page by itself when the viewer goes nowhere", async () => {
        const opened = await start(() => visitAutomatically("/shelves/1/notes"));

        await opened.answer(notes());

        expect(usePage().url).toBe("/shelves/1/notes");
    });

    test("only the last of two quick clicks goes on", async () => {
        const first = await openNotes();
        const second = await start(() => router.visit("/shelves/1/loans"));

        await start(() => reloadAutomatically({ only: ["live"] }));

        expect([first.isCancelled, second.isCancelled, asked.length]).toEqual([true, false, 2]);
    });
});

describe("a visit that is stopped before it leaves", () => {
    /** As a card does that opens over the page in place of its own. */
    async function openCard(): Promise<void> {
        const stopListening = router.on("before", (event) => {
            if (event.detail.visit.url.pathname === "/shelves/1/card") event.preventDefault();
        });

        router.visit("/shelves/1/card");
        stopListening();
        await settle();
    }

    test("holds back nothing the journal reads by itself", async () => {
        await openCard();
        await start(() => reloadAutomatically({ only: ["live"] }));

        expect(askedFor()).toEqual(["/shelves/1 live"]);
    });

    test("has what it cancelled read again", async () => {
        const live = await start(() => reloadAutomatically({ only: ["live"] }));

        await openCard();

        expect(live.isCancelled).toBe(true);
        expect(askedFor()).toEqual(["/shelves/1 live", "/shelves/1 live"]);
    });

    test("leaves the page alone that is on its way", async () => {
        const opened = await openNotes();

        await openCard();
        await start(() => reloadAutomatically({ only: ["live"] }));
        expect(asked).toHaveLength(1);

        await opened.answer(notes());
        expect(askedFor().slice(1)).toEqual(["/shelves/1/notes live"]);
    });
});

describe("saving something on the page shown", () => {
    const save = (): Promise<Asked> => start(() => router.post("/shelves/1/books", { title: "New" }));

    test("reads once more what a live update brought before the answer to the save", async () => {
        const saved = await save();
        const live = await start(() => reloadAutomatically({ only: ["live"] }));

        await live.answer(shelf({ live: "newer" }));
        await saved.answer(shelf({ live: "older" }));

        expect(askedFor().slice(2)).toEqual(["/shelves/1 live"]);
    });

    test("reads nothing more when no live update came in between", async () => {
        await (await save()).answer(shelf());

        expect(asked).toHaveLength(1);
    });
});

describe("the same read", () => {
    test("waits for the one under way when the journal starts it, and then runs once", async () => {
        const read = await start(() => reloadAutomatically({ only: ["live", "books"] }));

        await start(() => reloadAutomatically({ only: ["books", "live"] }));
        await start(() => reloadAutomatically({ only: ["live", "books"] }));
        expect(asked).toHaveLength(1);

        await read.answer(shelf());
        expect(asked).toHaveLength(2);

        await asked[1].answer(shelf());
        expect(asked).toHaveLength(2);
    });

    test("takes the place of the one under way when the user asks for it", async () => {
        const first = await start(() => router.reload({ only: ["books"] }));
        const second = await start(() => router.reload({ only: ["books"] }));

        expect([first.isCancelled, second.isCancelled, asked.length]).toEqual([true, false, 2]);
    });

    test("comes back however fast the user asks again, and never has more than one waiting", async () => {
        for (let click = 0; click < 10; click++) await start(() => router.reload({ only: ["books"] }));

        expect(asked.map(({ isCancelled }) => isCancelled)).toEqual([true, false]);

        await asked[1].answer(shelf({ books: "read" }));
        expect((usePage().props as Json).books).toBe("read");
        expect(asked).toHaveLength(3);

        await asked[2].answer(shelf());
        expect(asked).toHaveLength(3);
    });

    test("ends for whoever asked for it when it waits and another page is opened", async () => {
        let ended = 0;

        await start(() => reloadAutomatically({ only: ["live"] }));
        await start(() => reloadAutomatically({ only: ["live"], onFinish: () => (ended += 1) }));
        expect(ended).toBe(0);

        await openNotes();
        expect(ended).toBe(1);
    });

    test("is another one with another search", async () => {
        const first = await start(() => router.reload({ only: ["books"], data: { find: "a" } }));
        const second = await start(() => router.reload({ only: ["books"], data: { find: "b" } }));

        expect([first.isCancelled, second.isCancelled]).toEqual([false, false]);
    });
});
