import { describe, expect, it } from "vitest";
import { chartIn } from "@components/reading/chartText";
import { topOf } from "@shared/chartScale";
import { shownNumber } from "./chartLooks";
import { isTorn, plotsOf } from "./chartPlots";

const UPDATES = `lines apart: Records read are back up in 46
Update | Queries | Records read | Models loaded
37 | 136232 | 663332 | 244224
38 | 144002 | 692300 | 261398
39 | 144843 | 688558 | 263499
40 | 142855 | 628113 | 259564
41 | 142743 | 631970 | 262234
43 | 141136 | 607743 | 257786
44 | 139766 | 610824 | 249942
45 | 141514 | 616495 | 255470
46 | 143258 | 690056 | 265265`;

const plotsFor = (text: string) => plotsOf(chartIn(text).chart!);

describe("the plots of the updates", () => {
    it("gives each measure its own lines, away from zero", () => {
        const plots = plotsFor(UPDATES);

        expect(plots.map((plot) => plot.scale.lines)).toEqual([
            [130000, 140000, 150000],
            [600000, 650000, 700000],
            [240000, 260000],
        ]);
        expect(plots.every((plot) => isTorn(plot.scale))).toBe(true);
    });

    it("draws one percent as high in each plot", () => {
        const heights = plotsFor(UPDATES).map(({ scale }) => {
            const middle = (scale.lowest + scale.highest) / 2;

            return topOf(middle, scale) - topOf(middle * 1.01, scale);
        });

        expect(heights[0]).toBeCloseTo(heights[1], 3);
        expect(heights[1]).toBeCloseTo(heights[2], 3);
    });
});

describe("where a scale begins", () => {
    it.each([
        ["lines", "10 | 40", false],
        ["lines", "30 | 40", true],
        ["columns", "30 | 40", false],
    ])("tears the foot of %s of %s: %s", (type, numbers, isAway) => {
        const [first, second] = numbers.split(" | ");
        const [plot] = plotsFor(`${type}: T\nA | B\n1 | ${first}\n2 | ${second}`);

        expect(isTorn(plot.scale)).toBe(isAway);
    });
});

it.each([
    ["136232", "136,232"],
    ["1,204", "1,204"],
    ["840 ms", "840 ms"],
    ["12345.6789%", "12,345.6789%"],
    ["-", "–"],
])("shows %s as %s", (written, shown) => {
    const cell = chartIn(`lines: T\nA | B | C\n1 | ${written} | -\n2 | - | 0`).chart!.places[0].cells[0];

    expect(shownNumber(cell)).toBe(shown);
});
