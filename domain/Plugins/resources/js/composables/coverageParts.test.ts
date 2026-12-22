import { describe, expect, it } from "vitest";
import { PARTS_LIMIT, coverageParts } from "./coverageParts";

describe("the parts of a coverage bar", () => {
    it("gives one part to each rule while there are few", () => {
        expect(coverageParts(2, 1)).toEqual([true, true, false]);
    });

    it("is empty when no rule counted", () => {
        expect(coverageParts(0, 0)).toEqual([]);
    });

    it("stays within its limit and still shows one missed rule of many", () => {
        const parts = coverageParts(119, 1);

        expect(parts).toHaveLength(PARTS_LIMIT);
        expect(parts.filter((isChecked) => !isChecked)).toHaveLength(1);
    });

    it("still shows one checked rule of many", () => {
        expect(coverageParts(1, 119).filter(Boolean)).toHaveLength(1);
    });

    it("has only missed parts when nothing was checked", () => {
        expect(coverageParts(0, 3)).toEqual([false, false, false]);
    });
});
