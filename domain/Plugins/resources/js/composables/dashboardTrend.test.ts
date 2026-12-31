import { describe, expect, it } from "vitest";
import { axisOf, positionsOf } from "./dashboardTrend";

const at = (day: string, value = 1) => ({ day, value });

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
