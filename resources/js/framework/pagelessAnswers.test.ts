import { beforeEach, describe, expect, it, vi } from "vitest";
import { CAUSE_HEADER } from "@shared/automaticRequests";
import { shownToasts } from "@shared/toasts";
import { PagelessAnswerMiddleware } from "./pagelessAnswers";
import { useRouterMiddleware } from "./routerMiddleware";

const { on } = vi.hoisted(() => ({ on: vi.fn() }));
vi.mock("@inertiajs/vue3", () => ({ router: { on, visit: vi.fn() }, http: { onRequest: vi.fn() } }));

const press = { id: "1", method: "get", only: [], headers: {} };
const reload = { id: "2", method: "get", only: ["tasks"], headers: { [CAUSE_HEADER]: "automatic" } };
const empty = { status: 404, headers: {}, data: "" };

function raise(event: string, detail: object): unknown {
    const listener = on.mock.calls.find(([name]) => name === event)?.[1];

    return listener({ detail });
}

describe("PagelessAnswerMiddleware", () => {
    beforeEach(() => {
        on.mockClear();
        shownToasts.value = [];
        useRouterMiddleware([new PagelessAnswerMiddleware()]);
    });

    it("keeps the page and says so when a press gets an empty answer", () => {
        raise("start", { visit: press });

        expect(raise("httpException", { response: empty })).toBe(false);
        expect(shownToasts.value).toHaveLength(1);
    });

    it("keeps the page when a proxy answers with a line of text", () => {
        const answer = { status: 502, headers: { "content-type": "text/plain" }, data: "Something went wrong" };

        raise("start", { visit: press });

        expect(raise("httpException", { response: answer })).toBe(false);
        expect(shownToasts.value).toHaveLength(1);
    });

    it("says nothing about a background reload, nor about a request that is sent again", () => {
        raise("start", { visit: reload });
        expect(raise("httpException", { response: empty })).toBe(false);

        raise("start", { visit: press });
        raise("httpException", { response: { status: 503, headers: { "retry-after": "1" }, data: "" } });

        expect(shownToasts.value).toEqual([]);
    });

    it("shows an answer that holds a page", () => {
        const page = { status: 404, headers: { "content-type": "text/html; charset=UTF-8" }, data: "<h1>404</h1>" };
        const inertia = { status: 404, headers: { "x-inertia": "true" }, data: { component: "Missing" } };

        raise("start", { visit: press });

        expect(raise("httpException", { response: page })).toBe(true);
        expect(raise("httpException", { response: inertia })).toBe(true);
        expect(shownToasts.value).toEqual([]);
    });
});
