import { describe, expect, it } from "vitest";
import { axisOf, positionsOf, scaleOf, topOf } from "./dashboardTrend";

const at = (day: string, value = 1) => ({ day, value });

describe("the scale of a trend", () => {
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

describe("the days of a trend", () => {
    it("leaves the room of the days without a number", () => {
        expect(positionsOf([at("2026-12-01"), at("2026-12-02"), at("2026-12-05")])).toEqual([0, 25, 100]);
    });

    it("names the first and the last day and whole weeks between them that have room", () => {
        const days = axisOf([at("2026-12-01"), at("2026-12-24")]).map((shown) => shown.day);

        expect(days).toEqual(["2026-12-01", "2026-12-08", "2026-12-15", "2026-12-24"]);
    });

    it("names only the two days of a short one", () => {
        expect(axisOf([at("2026-12-23"), at("2026-12-24")])).toHaveLength(2);
    });
});
