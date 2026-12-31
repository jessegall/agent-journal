import { describe, expect, it } from "vitest";
import { chartHeadOf, chartIn, chartSourceOf, isChart, type Chart } from "./chartText";

const UPDATES = `lines apart: Records read are back up in 46
Update | Queries | Records read | Models loaded
45 | 141514 | 616495 | 255470
46 | 143258 | 690056 | 265265`;

function valuesOf(text: string): (number | null)[][] | undefined {
    return chartIn(text).chart?.places.map((place) => place.cells.map((cell) => cell.value));
}

function problemOf(text: string) {
    return chartIn(text).problem;
}

describe("chartIn", () => {
    it("reads the numbers of the updates", () => {
        const chart = chartIn(UPDATES).chart as Chart;

        expect(chart).toMatchObject({ type: "lines", isApart: true, title: "Records read are back up in 46" });
        expect(chart.placesName).toBe("Update");
        expect(chart.names).toEqual(["Queries", "Records read", "Models loaded"]);
        expect(chart.places.map((place) => place.name)).toEqual(["45", "46"]);
        expect(valuesOf(UPDATES)).toEqual([
            [141514, 616495, 255470],
            [143258, 690056, 265265],
        ]);
    });

    it.each([
        ["a Markdown table", "bars: T\n| Name | N |\n|:---|---:|\n| a | 1 |\n| b | 2 |"],
        ["commas in place of bars", "bars: T\nName, N\na, 1\nb, 2"],
        ["type and title lines", "title: T\ntype: bars\nName | N\na | 1\nb | 2"],
        ["a kind written as a chart", "Bar chart: T\nName | N\na | 1\nb | 2"],
    ])("draws %s", (_, text) => {
        expect(chartIn(text).chart).toMatchObject({ type: "bars", title: "T", names: ["N"] });
        expect(valuesOf(text)).toEqual([[1], [2]]);
    });

    it("reads a pie as a share", () => {
        expect(chartIn("pie: T\nName | N\na | 1").chart?.type).toBe("share");
    });

    it("keeps a number as it is written beside its value, and a missing one without", () => {
        const chart = chartIn("lines apart: T\nDay | A | B | C\n1 | 1,204 | 840 ms | n/a\n2 | - |  | 41 ms").chart!;

        expect(chart.places[0].cells.map((cell) => cell.written)).toEqual(["1,204", "840 ms", "n/a"]);
        expect(chart.places[0].cells.map((cell) => cell.value)).toEqual([1204, 840, null]);
        expect(problemOf("lines apart: T\nDay | A | B\n1 | 41% | 840 ms")).toBeUndefined();
    });

    it.each([
        ["lines: T\nA | B\n1 | still measuring", { reason: "number", written: "still measuring" }],
        ["donut: T\nA | B\n1 | 2", { reason: "type", written: "donut" }],
        ["bars apart: T\nA | B\n1 | 2", { reason: "type", written: "bars apart" }],
        ["lines: T", { reason: "empty" }],
        ["lines: T\nA | B\n1 | -", { reason: "empty" }],
        ["lines: T\nA | B | C\n1 | 2", { reason: "row", written: "1" }],
        ["lines: T\nA | B\n1 | 900 ms\n2 | 1.2 s", { reason: "units", written: "ms", other: "s" }],
        ["columns: T\nA | B\n1 | -4", { reason: "negative", written: "-4" }],
        [`lines: T\nA | B\n1 | ${"9".repeat(20)}`, { reason: "large", written: "9".repeat(20) }],
        [`lines: T\nA | B\n1 | ${"x".repeat(9000)}`, { reason: "number", written: `${"x".repeat(40)}…` }],
        [`lines: T\nA | B\n${"1 | 2\n".repeat(501)}`, { reason: "numbers" }],
        [`lines: T\nA${" | n".repeat(13)}\n1${" | 1".repeat(13)}`, { reason: "names" }],
        [`share: T\nA | B\n${"a | 1\n".repeat(13)}`, { reason: "names" }],
        ["x".repeat(50_001), { reason: "long" }],
    ])("says why it cannot draw %#", (text, problem) => {
        expect(problemOf(text)).toEqual(problem);
    });

    it("draws 500 numbers", () => {
        expect(valuesOf(`lines: T\nA | B\n${"1 | 2\n".repeat(500)}`)).toHaveLength(500);
    });

    it("takes markup in a name as words", () => {
        const chart = chartIn("bars: <img src=x>\nName | <b>N</b>\n<script> | 1").chart!;

        expect([chart.title, chart.names[0], chart.places[0].name]).toEqual(["<img src=x>", "<b>N</b>", "<script>"]);
    });
});

describe("a chart that is being written", () => {
    it("has its head as soon as the kind stands there", () => {
        expect(chartHeadOf("lines apart: Back up")).toEqual({ type: "lines", isApart: true, title: "Back up" });
        expect(chartHeadOf("lin")).toBeNull();
    });

    it("is named by the language of its code", () => {
        expect(isChart("chart")).toBe(true);
        expect(isChart("charts")).toBe(false);
        expect(isChart(null)).toBe(false);
    });
});

describe("chartSourceOf", () => {
    const LINE = "metric: metric:01mb4000000000000000000001 by update, split variant";

    it("gives the head and the line that names where the numbers stand", () => {
        expect(chartSourceOf(`lines: Queries\n${LINE}`)).toEqual({ headText: "lines: Queries", line: LINE });
    });

    it("gives nothing for a chart with a table of its own", () => {
        expect(chartSourceOf("lines: T\nUpdate | A\n1 | 2")).toBeNull();
        expect(chartSourceOf("lines: T\nmetric: Queries")).toBeNull();
    });
});
