import { describe, expect, it } from "vitest";
import { CAUSE_HEADER, markedIfLive, noteStaleNames } from "@shared/automaticRequests";

function reloadOf(props: string): Parameters<typeof markedIfLive>[0] {
    return { method: "get", url: "/records/1", headers: { "X-Inertia-Partial-Data": props } };
}

describe("automatic requests", () => {
    it("marks the reload of a live update as automatic, once", () => {
        noteStaleNames(["entries"]);

        expect(markedIfLive(reloadOf("entries")).headers?.[CAUSE_HEADER]).toBe("automatic");
        expect(markedIfLive(reloadOf("entries")).headers?.[CAUSE_HEADER]).toBeUndefined();
    });

    it("leaves a reload a user asked for unmarked", () => {
        noteStaleNames(["entries"]);

        expect(markedIfLive(reloadOf("entries,dock")).headers?.[CAUSE_HEADER]).toBeUndefined();
        expect(markedIfLive({ method: "post", url: "/records/1/comments" }).headers?.[CAUSE_HEADER]).toBeUndefined();
    });
});

describe("reloadAutomatically", () => {
    it("keeps the page's errors unless the caller says otherwise", async () => {
        const { vi } = await import("vitest");
        const reload = vi.fn();
        vi.resetModules();
        vi.doMock("@inertiajs/vue3", () => ({ http: {}, router: { reload, on: () => undefined } }));
        const { reloadAutomatically } = await import("@shared/automaticRequests");

        reloadAutomatically({ only: ["entries"] });

        expect(reload.mock.calls[0][0]).toMatchObject({ preserveErrors: true, only: ["entries"] });
    });
});
