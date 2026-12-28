// @vitest-environment happy-dom
import { effectScope } from "vue";
import { expect, it, vi } from "vitest";
import type { HttpRequestConfig } from "@inertiajs/core";
import type { PanelItemData } from "@/generated/types/core";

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

const { PAGE_COUNTS_HEADER } = await import("./useListPages");
const { HELD_VERSIONS_HEADER, SHOWN_COUNTS_HEADER, shownItemsOf, usePanelListPages } = await import(
    "./usePanelListPages"
);

function itemOf(key: string, version: string | null = null): PanelItemData {
    return { key, version } as PanelItemData;
}

function pageCountsOfRead(only: string): unknown {
    return headersOfRead(only)?.[PAGE_COUNTS_HEADER];
}

function headersOfRead(only: string): HttpRequestConfig["headers"] {
    const read = { url: "/list", method: "get", headers: { "X-Inertia-Partial-Data": only } } as HttpRequestConfig;

    return requestHandlers.reduce((config, handler) => handler(config), read).headers;
}

it("names the pages shown of each group in every read of the list, until the panel closes", () => {
    const scope = effectScope();
    const { showOlder } = scope.run(() => usePanelListPages(() => []))!;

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
    const { showOlder } = scope.run(() => usePanelListPages(() => [], "cardContents.guests.items"))!;

    showOlder("open");

    expect(reload.mock.lastCall?.[0].only).toEqual(["cardContents.guests.items"]);
    expect(pageCountsOfRead("cardContents.guests")).toBe('{"open":2}');
    expect(pageCountsOfRead("items,cardContents.guest")).toBeUndefined();

    scope.stop();
});

it("names the version of each item the panel holds in every read of the list, and of no more than a header takes", () => {
    let held: PanelItemData[] = [];
    const scope = effectScope();

    scope.run(() => usePanelListPages(() => held));

    expect(headersOfRead("items")?.[HELD_VERSIONS_HEADER]).toBeUndefined();

    held = [itemOf("one", "a.5"), itemOf("two")];

    expect(headersOfRead("items")?.[HELD_VERSIONS_HEADER]).toBe('{"one":"a.5"}');
    expect(headersOfRead("dock")?.[HELD_VERSIONS_HEADER]).toBeUndefined();

    held = Array.from({ length: 150 }, (_, index) => itemOf(`item-${index}`, "a."));

    expect(Object.keys(JSON.parse(String(headersOfRead("items")?.[HELD_VERSIONS_HEADER])))).toHaveLength(100);

    scope.stop();
});

it("shows the items in the order of the list, without one the list no longer names", () => {
    const list = { items: [itemOf("gone"), itemOf("one"), itemOf("two")], keys: ["two", "one"], olderCounts: {} };

    expect(shownItemsOf(list).map(({ key }) => key)).toEqual(["two", "one"]);
});

it("names how many items it shows of each group, so a read never brings fewer", () => {
    const scope = effectScope();
    const items = ["ada", "bob", "cid"].map((key) => ({ ...itemOf(key), group: { key: "working" } }) as PanelItemData);

    scope.run(() => usePanelListPages(() => [...items, itemOf("dee")]));

    expect(headersOfRead("items")?.[SHOWN_COUNTS_HEADER]).toBe('{"working":3}');

    scope.stop();
});
