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
