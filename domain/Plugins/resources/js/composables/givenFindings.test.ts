import { describe, expect, it } from "vitest";
import { NO_FILTER } from "./findingLinks";
import { givenCount, pickedFindings } from "./givenFindings";

const wide = { value: "wide", label: "Wide", skill: null };

describe("the findings that are given", () => {
    it("names picked files by their path and single findings by their id", () => {
        const given = pickedFindings(NO_FILTER, [
            { path: "a.php", id: null, rules: [{ ...wide, count: 4 }] },
            { path: "b.php", id: "one", rules: [{ ...wide, count: 1 }] },
        ]);

        expect(given).toMatchObject({ paths: ["a.php"], findings: ["one"], files: 2 });
        expect(givenCount(given)).toBe(5);
    });
});
