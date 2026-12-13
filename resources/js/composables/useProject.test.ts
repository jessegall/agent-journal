// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";

type Handler = (event: { detail: Record<string, any> }) => void;

const handlers: Record<string, Handler> = {};
const reload = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: {} }),
    router: {
        on: (name: string, handler: Handler) => {
            handlers[name] = handler;
        },
        reload: () => reload(),
        cancelAll: () => undefined,
        visit: () => undefined,
    },
}));

const { PROJECT_HEADER, currentProjectHeaders, followProjectChoice, useProject } = await import("./useProject");

function visitHeaders(headers: Record<string, string>): Record<string, string> {
    handlers.before({ detail: { visit: { headers } } });

    return headers;
}

beforeEach(() => {
    window.sessionStorage.clear();
    reload.mockClear();
    vi.spyOn(console, "warn").mockImplementation(() => undefined);
    followProjectChoice();
});

afterEach(() => {
    useProject().choose(null);
    vi.restoreAllMocks();
});

describe("the project this tab chose", () => {
    it("is named in the header of every visit", () => {
        useProject().choose("p1");

        expect(visitHeaders({})[PROJECT_HEADER]).toBe("p1");
    });

    it("still works in memory when the browser refuses storage", () => {
        vi.spyOn(Storage.prototype, "setItem").mockImplementation(() => {
            throw new Error("denied");
        });
        vi.spyOn(Storage.prototype, "getItem").mockImplementation(() => {
            throw new Error("denied");
        });

        useProject().choose("p2");

        expect(currentProjectHeaders()).toEqual({ [PROJECT_HEADER]: "p2" });
        expect(visitHeaders({})[PROJECT_HEADER]).toBe("p2");
    });

    it("is dropped when the project no longer exists", () => {
        useProject().choose("gone");

        handlers.navigate({ detail: { page: { props: { projects: [{ id: "p1" }], selectedProject: null } } } });

        expect(currentProjectHeaders()).toEqual({});
    });
});
