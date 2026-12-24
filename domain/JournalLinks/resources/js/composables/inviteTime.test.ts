import { describe, expect, it } from "vitest";
import { untilTime } from "./inviteTime";

describe("until when an invite works", () => {
    const now = new Date(2026, 11, 24, 14, 0);

    function at(day: number, hour: number): string {
        return new Date(2026, 11, day, hour, 30).toISOString();
    }

    it("names today and tomorrow, and a later day by its date", () => {
        expect(untilTime(at(24, 17), now)).toMatch(/^Until today /);
        expect(untilTime(at(25, 9), now)).toMatch(/^Until tomorrow /);
        expect(untilTime(at(29, 9), now)).toContain("29");
    });
});
