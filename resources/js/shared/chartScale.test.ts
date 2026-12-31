import { describe, expect, it } from "vitest";
import { barWidth, linePath, scaleOf, topOf, zeroScaleOf } from "./chartScale";

describe("a scale that fits its numbers", () => {
    it("draws lines at round values around the numbers", () => {
        expect(scaleOf([1725, 1730, 1511]).lines).toEqual([1500, 1600, 1700]);
        expect(scaleOf([1080, 1208]).lines).toEqual([1100, 1150, 1200]);
        expect(scaleOf([0.1, 0.4]).lines).toEqual([0.2, 0.4]);
    });

    it("gives whole numbers no lines between them", () => {
        expect(scaleOf([2, 3]).lines).toEqual([2, 3]);
    });

    it("puts a number that never changed in the middle", () => {
        const scale = scaleOf([7, 7]);

        expect(scale.lines).toEqual([7]);
        expect(topOf(7, scale)).toBe(50);
    });
});

describe("a scale from zero", () => {
    it.each([
        [
            [0, 657, 578],
            [0, 200, 400, 600, 800],
        ],
        [
            [233, 866],
            [0, 250, 500, 750, 1000],
        ],
        [
            [1, 3],
            [0, 1, 2, 3],
        ],
        [
            [0, 0],
            [0, 1],
        ],
        [[0.2], [0, 0.05, 0.1, 0.15, 0.2]],
    ])("draws lines for %j up to a round one", (values, lines) => {
        expect(zeroScaleOf(values).lines).toEqual(lines);
    });
});

describe("a line", () => {
    it("breaks where a number is missing", () => {
        const places = [
            { x: 0, y: 1 },
            { x: 10, y: 2 },
            { x: 20, y: null },
            { x: 30, y: 4 },
        ];

        expect(linePath(places)).toBe("M0.00 1.00L10.00 2.00M30.00 4.00");
    });
});

it("draws a bar beside the longest one", () => {
    expect(barWidth(5, 20)).toBe("25%");
    expect(barWidth(0, 0)).toBe("0%");
});
