import { describe, expect, it } from "vitest";
import { heightOf, linePath, pathAbove } from "./valueLine";

describe("the line of a measure", () => {
    it("runs through every value, the highest place at the top", () => {
        expect(linePath([0, 5, 10], 10)).toBe("M0.00 100.00L50.00 50.00L100.00 0.00");
    });

    it("leaves a gap where nothing was measured", () => {
        expect(linePath([0, null, 10, 10], 10)).toBe("M0.00 100.00M66.67 0.00L100.00 0.00");
    });

    it("keeps a value above the top inside the box", () => {
        expect(heightOf(30, 10)).toBe(0);
        expect(linePath([30], 10)).toBe("M0.00 0.00");
    });

    it("draws only what lies above the threshold, from where the line crosses it", () => {
        expect(pathAbove([0, 10, 0], 10, 5)).toBe("M25.00 50.00L50.00 0.00M50.00 0.00L75.00 50.00");
        expect(pathAbove([0, 5, 2], 10, 5)).toBe("");
    });
});
