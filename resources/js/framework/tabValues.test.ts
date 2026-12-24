// @vitest-environment happy-dom
import { router, usePage } from "@inertiajs/vue3";
import { afterEach, beforeEach, expect, it } from "vitest";
import { reloadAutomatically } from "@shared/automaticRequests";
import { dropFromTab, keepWithTab } from "@shared/tabProps";
import { holdServer, settle, type HeldRequest, type HeldServer } from "@shared/testing/heldServer";
import { PageReadsMiddleware } from "./pageReads";
import { TabValuesMiddleware } from "./tabValues";

type Json = Record<string, unknown>;

const LIVE = { listeners: [{ channel: "chats", events: ["ChatEvent"] }] };

let server: HeldServer;

keepWithTab("talks");

beforeEach(async () => {
    window.history.replaceState({}, "", "/tasks");
    server = await holdServer(page("/tasks"), [new TabValuesMiddleware(), new PageReadsMiddleware(() => [])]);
});

afterEach(() => server.stop());

function page(url: string, props: Json = {}): Json {
    return { component: `page${url}`, url, version: "1", props: { errors: {}, title: url, ...props }, liveProps: {} };
}

/** The answer of the address of the tab, as it names the talks. */
function tab(talks: Json, liveProps: Json = {}): Json {
    return { component: "tab", url: "/tab", version: "1", props: { errors: {}, talks }, liveProps };
}

async function start(send: () => void): Promise<HeldRequest> {
    send();
    await settle();

    return server.requests.at(-1)!;
}

function shown(): Json {
    const { component, props, url, liveProps } = usePage();

    return { component, url, title: props.title, talks: props.talks, live: Object.keys(liveProps ?? {}) };
}

it("reads what belongs to the tab at its own address and leaves the page as it is", async () => {
    const read = await start(() => reloadAutomatically({ only: ["talks.a"] }));

    expect(read).toMatchObject({ path: "/tab", only: "talks.a" });

    await read.answer(tab({ a: { label: "Garden" } }, { "talks.a": LIVE }));

    expect(shown()).toEqual({
        component: "page/tasks",
        url: "/tasks",
        title: "/tasks",
        talks: { a: { label: "Garden" } },
        live: ["talks.a"],
    });
});

it("goes on with a read while the viewer opens another page, and keeps the values there", async () => {
    const read = await start(() => reloadAutomatically({ only: ["talks.a"] }));
    const opened = await start(() => router.visit("/plans"));

    expect(read.isCancelled).toBe(false);

    await opened.answer(page("/plans"));
    await read.answer(tab({ a: { label: "Garden" } }, { "talks.a": LIVE }));
    expect(shown()).toMatchObject({ component: "page/plans", talks: { a: { label: "Garden" } }, live: ["talks.a"] });

    await (await start(() => router.visit("/documents"))).answer(page("/documents"));
    expect(shown()).toMatchObject({ url: "/documents", talks: { a: { label: "Garden" } }, live: ["talks.a"] });
    expect(server.requests).toHaveLength(3);
});

it("lets a page that was on its way keep what the server sends only once", async () => {
    const once = { onceProps: { shell: { prop: "shell", expiresAt: null } } };

    await (await start(() => router.visit("/plans"))).answer({ ...page("/plans", { shell: "Sidebar" }), ...once });

    const read = await start(() => reloadAutomatically({ only: ["talks.a"] }));
    const opened = await start(() => router.visit("/documents"));

    await read.answer(tab({ a: { label: "Garden" } }));
    await opened.answer({ ...page("/documents"), ...once });

    expect(usePage().props).toMatchObject({ title: "/documents", shell: "Sidebar", talks: { a: { label: "Garden" } } });
});

it("joins one value of one record with the rest of it, and leaves the other records", async () => {
    const both = await start(() => reloadAutomatically({ only: ["talks.a", "talks.b"] }));

    await both.answer(tab({ a: { label: "Garden", dock: 1 }, b: { label: "Stock" } }));

    const one = await start(() => reloadAutomatically({ only: ["talks.a.dock"] }));

    await one.answer(tab({ a: { dock: 2 } }));

    expect(shown().talks).toEqual({ a: { label: "Garden", dock: 2 }, b: { label: "Stock" } });
});

it("forgets a dropped record with its live updates", async () => {
    const read = await start(() => reloadAutomatically({ only: ["talks.a", "talks.b"] }));

    await read.answer(tab({ a: { label: "Garden" }, b: { label: "Stock" } }, { "talks.a": LIVE, "talks.b": LIVE }));
    dropFromTab(["talks.a"]);
    await settle();

    expect(shown()).toMatchObject({ url: "/tasks", talks: { b: { label: "Stock" } }, live: ["talks.b"] });
});

it("reads a value of the page together with one of the tab at the page", async () => {
    const read = await start(() => reloadAutomatically({ only: ["title", "talks.a"] }));

    expect(read.path).toBe("/tasks");
});
