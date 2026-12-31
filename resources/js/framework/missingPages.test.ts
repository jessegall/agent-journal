import { beforeEach, describe, expect, it, vi } from "vitest";
import { noteStaleNames, CAUSE_HEADER } from "@shared/automaticRequests";
import { shownToasts } from "@shared/toasts";
import { MissingReloadMiddleware } from "./missingPages";
import { useRouterMiddleware } from "./routerMiddleware";
import { translate } from "@shared/translate";

const { on, visit: goTo } = vi.hoisted(() => ({ on: vi.fn(), visit: vi.fn() }));
vi.mock("@inertiajs/vue3", () => ({ router: { on, visit: goTo }, http: { onRequest: vi.fn() } }));

const reload = { id: "1", method: "get", only: ["pendingAction"], headers: { [CAUSE_HEADER]: "automatic" } };
const userReload = { id: "3", method: "get", only: ["results"], headers: {} };
const visit = { id: "2", method: "get", only: [], headers: {} };
const post = { id: "4", method: "post", only: [], headers: {} };

const gone = { status: 404, headers: { "journal-page-above": "/chats/1" }, data: "<h1>404</h1>" };

let holdsUnsaved = false;

function raise(event: string, detail: object): unknown {
    const listener = on.mock.calls.find(([name]) => name === event)?.[1];

    return listener({ detail });
}

describe("MissingReloadMiddleware", () => {
    beforeEach(() => {
        on.mockClear();
        goTo.mockClear();
        holdsUnsaved = false;
        shownToasts.value = [];
        useRouterMiddleware([new MissingReloadMiddleware(() => holdsUnsaved)]);
    });

    it("goes to the page above once the open record is gone, in place of the open page", () => {
        raise("start", { visit: reload });

        expect(raise("httpException", { response: gone })).toBe(false);
        expect(goTo).toHaveBeenCalledExactlyOnceWith("/chats/1", expect.objectContaining({ replace: true }));
    });

    it("stays while something typed would be lost, and says that the record is gone", () => {
        holdsUnsaved = true;
        raise("start", { visit: reload });
        raise("httpException", { response: gone });

        expect(goTo).not.toHaveBeenCalled();
        expect(shownToasts.value.map(({ text }) => text)).toEqual([translate("core.frontend.missing_pages.deleted")]);
    });

    it("leaves the way to an action that runs, such as Delete", () => {
        raise("start", { visit: post });
        raise("start", { visit: reload });
        raise("httpException", { response: gone });

        expect(goTo).not.toHaveBeenCalled();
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
