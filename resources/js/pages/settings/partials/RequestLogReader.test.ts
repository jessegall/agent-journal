// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { RequestLogEntryData, RequestLogListItemData, RequestLogPageData } from "@generated/types/settings";
import RequestLogReader from "./RequestLogReader.vue";

type Reload = {
    only?: string[];
    data?: Record<string, unknown>;
    preserveErrors?: boolean;
    preserveUrl?: boolean;
};

const reloads: Reload[] = [];
const openedUrls: string[] = [];
const fetchOlder = vi.hoisted(() => vi.fn());

vi.mock("@inertiajs/vue3", () => ({
    router: {
        reload: (options: Reload) => reloads.push(options),
        visit: (url: string) => openedUrls.push(url),
        on: () => () => undefined,
        replaceProp: () => undefined,
    },
    InfiniteScroll: {
        template: '<div :data-scroll="data"><slot name="next" :fetch="fetch" :has-more="true" :loading="false" /></div>',
        props: ["data"],
        setup: () => ({ fetch: fetchOlder }),
    },
}));

function request(id: string, path: string): RequestLogListItemData {
    return {
        id, createdAt: "2026-12-05T12:00:00Z", method: "GET", path, routeName: null, status: 200, durationMs: 12,
        actorType: "user", actorId: "1",
    };
}

function logOf(items: RequestLogListItemData[]): RequestLogPageData {
    return { items, total: items.length, matching: items.length, limit: 1000, slowMs: 500, nextBeforeId: null };
}

function pageBefore(items: RequestLogListItemData[], nextBeforeId: string | null): RequestLogPageData {
    return { ...logOf(items), nextBeforeId };
}

function opened(item: RequestLogListItemData): RequestLogEntryData {
    return {
        item, requestHeaders: [], requestBody: null, isRequestBodyCut: false, responseContentType: null,
        responseBody: null, isResponseBodyCut: false, queriesRun: 1, modelsLoaded: 0, maskedMark: "[masked]",
    };
}

describe("the request log", () => {
    beforeEach(() => {
        fetchOlder.mockClear();
        reloads.length = 0;
        openedUrls.length = 0;
    });

    it("shows the log it came with and asks only for the request a row opens", async () => {
        const first = request("01k000000000000000000000b2", "/tasks");
        const view = mount(RequestLogReader, { props: { requestLog: logOf([first]), openedRequest: null } });
        expect(reloads).toEqual([]);

        await view.get("tbody tr").trigger("click");

        expect(openedUrls).toEqual([`/settings/request-log/${first.id}`]);
        view.unmount();
    });

    it("reads the log again for a new filter and keeps the page's form errors", async () => {
        const view = mount(RequestLogReader, { props: { requestLog: logOf([]), openedRequest: null } });

        await view.get("input").setValue("/tasks");
        await flushPromises();

        expect(reloads.at(-1)).toMatchObject({ only: ["requestLog", "olderRequests"], preserveErrors: true });
        view.unmount();
    });

    it("keeps a newer log behind its button while a request is open", async () => {
        const first = request("01k000000000000000000000b2", "/tasks");
        const newer = request("01k000000000000000000000b3", "/plans");
        const view = mount(RequestLogReader, { props: { requestLog: logOf([first]), openedRequest: opened(first) } });

        await view.setProps({ requestLog: logOf([newer, first]) });
        await flushPromises();

        expect(view.get("[data-new-requests]").text()).toContain("1 new request");
        expect(view.findAll("tbody tr").map((row) => row.text())).not.toContainEqual(expect.stringContaining("/plans"));
        view.unmount();
    });

    it("reads older requests as their own prop under the address it shows, and adds them below", async () => {
        const newest = request("01k000000000000000000000b3", "/plans");
        const earlier = request("01k000000000000000000000b1", "/tasks");
        const view = mount(RequestLogReader, {
            props: { requestLog: pageBefore([newest], newest.id), olderRequests: pageBefore([], newest.id), openedRequest: null },
        });

        const olderButton = view.findAll("button").find((button) => button.text() === "Older requests");
        await olderButton?.trigger("click");
        expect(reloads).toEqual([
            { only: ["olderRequests"], data: expect.objectContaining({ beforeId: newest.id }), preserveUrl: true, preserveErrors: true },
        ]);
        expect(fetchOlder).not.toHaveBeenCalled();

        await view.setProps({ olderRequests: pageBefore([earlier], "01k000000000000000000000a1") });
        expect(view.get("[data-scroll]").attributes("data-scroll")).toBe("olderRequests");
        await view.get("[data-scroll] button").trigger("click");
        expect(fetchOlder).toHaveBeenCalledOnce();
        expect(view.findAll("tbody tr").map((row) => row.text())).toEqual([
            expect.stringContaining("/plans"),
            expect.stringContaining("/tasks"),
        ]);
        view.unmount();
    });

    it("disables the older requests button when the newest page has no older cursor", () => {
        const only = request("01k000000000000000000000b3", "/plans");
        const view = mount(RequestLogReader, {
            props: { requestLog: logOf([only]), olderRequests: pageBefore([], null), openedRequest: null },
        });

        const olderButton = view.findAll("button").find((button) => button.text() === "Older requests");

        expect(olderButton?.attributes("disabled")).toBeDefined();
        view.unmount();
    });
});
