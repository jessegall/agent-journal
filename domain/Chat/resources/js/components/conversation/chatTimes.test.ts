import { describe, expect, it } from "vitest";
import { clockTime } from "@shared/format";
import { translate } from "@shared/translate";
import { dayTime, messageTime } from "@shared/format";
import { timeLineOf } from "./chatTimes";

const NOW = new Date(2026, 11, 17, 15, 0);

/** The moment on the day and at the hour and minute given, in the viewer's zone, as the server sends it. */
function at(day: number, hour: number, minute: number, year = 2026): string {
    return new Date(year, 11, day, hour, minute).toISOString();
}

describe("chatTimes", () => {
    it("writes a moment today, yesterday, within the week and earlier with its day", () => {
        const today = at(17, 9, 12);
        const yesterday = at(16, 17, 48);
        const monday = at(14, 22, 31);
        const lastYear = at(1, 8, 0, 2025);

        expect(dayTime(today, NOW)).toBe(translate("core.frontend.shared.format.today", { time: clockTime(today) }));
        expect(dayTime(yesterday, NOW)).toBe(
            translate("core.frontend.shared.format.yesterday", { time: clockTime(yesterday) }),
        );
        expect(dayTime(monday, NOW)).toContain(new Date(monday).toLocaleDateString(undefined, { weekday: "short" }));
        expect(dayTime(lastYear, NOW)).toContain("2025");
    });

    it("gives a message of today its time of day alone, and an older one its day", () => {
        const today = at(17, 9, 12);
        const older = at(16, 17, 48);

        expect(messageTime(today, NOW)).toBe(clockTime(today));
        expect(messageTime(older, NOW)).toBe(dayTime(older, NOW));
    });

    it("puts a line of time before the first entry, after an hour's pause and on another day, and none otherwise", () => {
        expect(timeLineOf(at(17, 9, 12), undefined, NOW)).toBe(dayTime(at(17, 9, 12), NOW));
        expect(timeLineOf(at(17, 9, 40), at(17, 9, 12), NOW)).toBeNull();
        expect(timeLineOf(at(17, 13, 5), at(17, 9, 40), NOW)).toBe(clockTime(at(17, 13, 5)));
        expect(timeLineOf(at(17, 0, 10), at(16, 23, 50), NOW)).toBe(dayTime(at(17, 0, 10), NOW));
    });
});
