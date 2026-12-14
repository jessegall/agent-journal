import { beforeEach, describe, expect, it, vi } from "vitest";
import { ignoreMissingReloads } from "./missingPages";

const { on } = vi.hoisted(() => ({ on: vi.fn() }));
vi.mock("@inertiajs/vue3", () => ({ router: { on } }));

const reload = { id: "1", method: "get", only: ["pendingAction"] };
const visit = { id: "2", method: "get", only: [] };

function raise(event: string, detail: object): unknown {
    const listener = on.mock.calls.find(([name]) => name === event)?.[1];

    return listener({ detail });
}

describe("ignoreMissingReloads", () => {
    beforeEach(() => {
        on.mockClear();
        ignoreMissingReloads();
    });

    it("keeps the page when a reload of a part of it finds nothing", () => {
        raise("start", { visit: reload });

        expect(raise("httpException", { response: { status: 404 } })).toBe(false);
        expect(raise("httpException", { response: { status: 500 } })).toBe(true);
    });

    it("shows that a visited page is missing, also while a reload runs", () => {
        raise("start", { visit: reload });
        raise("start", { visit });

        expect(raise("httpException", { response: { status: 404 } })).toBe(true);
    });

    it("shows a missing page after the reload ended", () => {
        raise("start", { visit: reload });
        raise("finish", { visit: reload });

        expect(raise("httpException", { response: { status: 404 } })).toBe(true);
    });
});
