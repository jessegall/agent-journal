// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { RequestLogEntryData, RequestLogListItemData, RequestLogPageData } from "@generated/types/settings";
import RequestLogReader from "./RequestLogReader.vue";

const reloads: { only?: string[]; data?: Record<string, unknown> }[] = [];

vi.mock("@inertiajs/vue3", () => ({
    router: { reload: (options: { only?: string[]; data?: Record<string, unknown> }) => reloads.push(options) },
}));
vi.mock("@shared/loaders", () => ({ load: vi.fn(), LoaderCancelled: class extends Error {}, settingsRequestLog: {} }));

function request(id: string, path: string): RequestLogListItemData {
    return {
        id, createdAt: "2026-12-05T12:00:00Z", method: "GET", path, routeName: null, status: 200, durationMs: 12,
        actorType: "user", actorId: "1",
    };
}

function logOf(items: RequestLogListItemData[]): RequestLogPageData {
    return { items, total: items.length, matching: items.length, limit: 1000, slowMs: 500, nextBeforeId: null };
}

function opened(item: RequestLogListItemData): RequestLogEntryData {
    return {
        item, requestHeaders: [], requestBody: null, isRequestBodyCut: false, responseContentType: null,
        responseBody: null, isResponseBodyCut: false, queriesRun: 1, modelsLoaded: 0, maskedMark: "[masked]",
    };
}

describe("the request log", () => {
    beforeEach(() => {
        reloads.length = 0;
    });

    it("shows the log it came with and asks only for the request a row opens", async () => {
        const first = request("01k000000000000000000000b2", "/tasks");
        const view = mount(RequestLogReader, { props: { requestLog: logOf([first]), openedRequest: null } });
        expect(reloads).toEqual([]);

        await view.get("tbody tr").trigger("click");

        expect(reloads).toEqual([{ only: ["openedRequest"], data: { entry: first.id } }]);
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
});
