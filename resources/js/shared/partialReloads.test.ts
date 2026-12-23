// @vitest-environment happy-dom
import { afterEach, beforeEach, expect, it } from "vitest";
import { createApp, h, nextTick, type App } from "vue";
import { createInertiaApp, http, router, usePage, usePoll } from "@inertiajs/vue3";
import { readPropsAt, reloadProps } from "@shared/partialReloads";

/**
 * These run on Inertia's own router, with a server that answers each read without an error.
 */

const POLL_MS = 20;

let app: App | undefined;
let reads = 0;

beforeEach(async () => {
    reads = 0;
    document.body.innerHTML = '<div id="app"></div>';
    window.history.replaceState({}, "", "/shelves");

    http.setClient({
        request: () => {
            reads++;

            return Promise.resolve({ status: 200, data: JSON.stringify(shelf({})), headers: { "x-inertia": "true" } });
        },
    });

    await createInertiaApp({
        page: shelf({ name: "Give it a name." }) as never,
        resolve: () => ({ render: () => h("main") }) as never,
        setup: ({ el, App: Root, props, plugin }) => {
            app = createApp({ render: () => h(Root, props) }).use(plugin);
            app.mount(el as Element);
        },
    });
    await nextTick();
});

afterEach(() => {
    router.cancelAll();
    app?.unmount();
});

function shelf(errors: Record<string, string>): Record<string, unknown> {
    return { component: "shelf/Index", url: "/shelves", version: "1", props: { errors, books: reads } };
}

async function expectKeptError(): Promise<void> {
    await expect.poll(() => usePage().props.books).toBeGreaterThan(0);

    expect(usePage().props.errors).toEqual({ name: "Give it a name." });
}

it("keeps the error of a form while a poll reads the page again", async () => {
    const poll = createApp({
        setup: () => {
            usePoll(POLL_MS, { only: ["books"] });

            return () => null;
        },
    });

    poll.mount(document.createElement("div"));
    await expectKeptError();
    poll.unmount();
});

it("keeps the error of a form when some props are read again", async () => {
    reloadProps({ only: ["books"] });

    await expectKeptError();
});

it("keeps the error of a form when a list is filtered", async () => {
    readPropsAt("/shelves", { filter: "open" }, { only: ["books"] });

    await expectKeptError();
});
