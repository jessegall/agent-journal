// @vitest-environment happy-dom
import { beforeEach, describe, expect, it } from "vitest";
import { CHILD_PAGE_PROPERTIES, childPageVisit } from "./childPageVisits";

/**
 * childPageVisit as Inertia's visitOptions default calls it: the address already normalized to a string and a method
 * pair's method moved into the options.
 */
describe("childPageVisit", () => {
    beforeEach(() => {
        window.history.replaceState({}, "", "/agents/7/sessions");
    });

    it("sends a read of another address partial with the placeholder naming the address shown, beside the props it names", () => {
        const placeholder = `${CHILD_PAGE_PROPERTIES}:/agents/7/sessions`;

        expect(childPageVisit("/agents/7/subagents", { preserveScroll: true })).toEqual({
            preserveScroll: true,
            only: [placeholder],
        });
        expect(childPageVisit(`${window.location.origin}/agents/8`, { method: "get" })).toEqual({
            method: "get",
            only: [placeholder],
        });
        expect(childPageVisit("/agents/7/activity", { only: ["toolCall"] }).only).toEqual(["toolCall", placeholder]);
    });

    it("keeps the prefetch flag of a prefetched sibling read", () => {
        const visit = childPageVisit("/agents/7/subagents", { prefetch: true, async: true });

        expect(visit.prefetch).toBe(true);
        expect(visit.only).toEqual([`${CHILD_PAGE_PROPERTIES}:/agents/7/sessions`]);
    });

    it("leaves a reload of the address shown, a write, a visit leaving props out and another site as they were", () => {
        const visits = [
            childPageVisit("/agents/7/sessions", { only: ["sessionItems"] }),
            childPageVisit("/agents/7/stop", { method: "post" }),
            childPageVisit("/agents/7/subagents", { except: ["layout"] }),
            childPageVisit("https://example.com/agents/7", {}),
        ];

        expect(visits).toEqual([{ only: ["sessionItems"] }, { method: "post" }, { except: ["layout"] }, {}]);
    });
});
