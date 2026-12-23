// @vitest-environment happy-dom
import { effectScope } from "vue";
import { expect, it, vi } from "vitest";
import type { HttpRequestConfig } from "@inertiajs/core";

const reload = vi.fn();
const requestHandlers: ((config: HttpRequestConfig) => HttpRequestConfig)[] = [];

vi.mock("@inertiajs/vue3", () => ({
    router: { reload },
    http: {
        onRequest: (handler: (config: HttpRequestConfig) => HttpRequestConfig) => {
            requestHandlers.push(handler);

            return () => requestHandlers.splice(requestHandlers.indexOf(handler), 1);
        },
    },
}));

const { PAGE_COUNTS_HEADER, usePanelListPages } = await import("./usePanelListPages");

function pageCountsOfRead(only: string): unknown {
    const read = { url: "/list", method: "get", headers: { "X-Inertia-Partial-Data": only } } as HttpRequestConfig;
    const sent = requestHandlers.reduce((config, handler) => handler(config), read);

    return sent.headers?.[PAGE_COUNTS_HEADER];
}

it("names the pages shown of each group in every read of the list, until the panel closes", () => {
    const scope = effectScope();
    const { showOlder } = scope.run(() => usePanelListPages())!;

    expect(pageCountsOfRead("items")).toBeUndefined();

    showOlder("completed");
    showOlder("completed");
    showOlder("open");

    expect(reload).toHaveBeenCalledTimes(3);
    expect(pageCountsOfRead("dock,items")).toBe('{"completed":3,"open":2}');
    expect(pageCountsOfRead("dock")).toBeUndefined();

    scope.stop();

    expect(pageCountsOfRead("items")).toBeUndefined();
});

it("names them for a list inside a card, also when the whole card is read", () => {
    const scope = effectScope();
    const { showOlder } = scope.run(() => usePanelListPages("cardContents.guests.items"))!;

    showOlder("open");

    expect(reload.mock.lastCall?.[0].only).toEqual(["cardContents.guests.items"]);
    expect(pageCountsOfRead("cardContents.guests")).toBe('{"open":2}');
    expect(pageCountsOfRead("items,cardContents.guest")).toBeUndefined();

    scope.stop();
});
