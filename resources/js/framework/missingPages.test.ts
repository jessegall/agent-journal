import { beforeEach, describe, expect, it, vi } from "vitest";
import { noteStaleNames, CAUSE_HEADER } from "@shared/automaticRequests";
import { MissingReloadMiddleware } from "./missingPages";
import { useRouterMiddleware } from "./routerMiddleware";

const { on } = vi.hoisted(() => ({ on: vi.fn() }));
vi.mock("@inertiajs/vue3", () => ({ router: { on }, http: { onRequest: vi.fn() } }));

const reload = { id: "1", method: "get", only: ["pendingAction"], headers: { [CAUSE_HEADER]: "automatic" } };
const userReload = { id: "3", method: "get", only: ["results"], headers: {} };
const visit = { id: "2", method: "get", only: [], headers: {} };
const post = { id: "4", method: "post", only: [], headers: {} };

function raise(event: string, detail: object): unknown {
    const listener = on.mock.calls.find(([name]) => name === event)?.[1];

    return listener({ detail });
}

describe("MissingReloadMiddleware", () => {
    beforeEach(() => {
        on.mockClear();
        useRouterMiddleware([new MissingReloadMiddleware()]);
    });

    it("keeps the page when a background reload of a part of it finds nothing", () => {
        raise("start", { visit: reload });

        expect(raise("httpException", { response: { status: 404 } })).toBe(false);
        expect(raise("httpException", { response: { status: 500 } })).toBe(true);
    });

    it("takes a reload of a live update for a background reload", () => {
        noteStaleNames(["liveRecord"]);
        raise("start", { visit: { id: "5", method: "get", only: ["liveRecord"], headers: {} } });

        expect(raise("httpException", { response: { status: 404 } })).toBe(false);
    });

    it("shows a missing partial reload that a user started", () => {
        raise("start", { visit: userReload });

        expect(raise("httpException", { response: { status: 404 } })).toBe(true);
    });

    it("shows that a visited page is missing, also while a reload runs", () => {
        raise("start", { visit: reload });
        raise("start", { visit });

        expect(raise("httpException", { response: { status: 404 } })).toBe(true);
    });

    it("hides the missing record of a background reload although an unrelated post runs", () => {
        raise("start", { visit: reload });
        raise("start", { visit: post });

        expect(raise("httpException", { response: { status: 404 } })).toBe(false);
    });

    it("shows a missing page after the reload ended", () => {
        raise("start", { visit: reload });
        raise("finish", { visit: reload });

        expect(raise("httpException", { response: { status: 404 } })).toBe(true);
    });
});
