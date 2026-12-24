import { describe, expect, it } from "vitest";
import { findingsHref, isNarrowed, NO_FILTER, overviewHref } from "./findingLinks";

const run = { pluginId: "plugin", runId: "run" };

describe("the addresses of the findings", () => {
    it("names only what narrows them", () => {
        expect(overviewHref(run, NO_FILTER)).toBe("/plugins/plugin/checks/run");
        expect(isNarrowed(NO_FILTER)).toBe(false);
    });

    it("carries the whole filter and the open finding along", () => {
        const filter = { rules: ["wide", "deep"], folder: "src/A", name: "Order", isNew: true };
        const query = new URL(findingsHref(run, filter, { at: "one" }), "http://journal").searchParams;

        expect(query.getAll("rule[]")).toEqual(["wide", "deep"]);
        expect(query.get("folder")).toBe("src/A");
        expect(query.get("name")).toBe("Order");
        expect(query.get("new")).toBe("1");
        expect(query.get("at")).toBe("one");
    });
});
