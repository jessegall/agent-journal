import { expect, it } from "vitest";
import { isLongAgo, resetWords, spanWords } from "./usageTime";

const NOW = new Date("2026-12-20T10:00:00");

it("says when a limit starts again in the largest unit that is still exact enough", () => {
    expect(resetWords("2026-12-20T10:40:00", NOW)).toBe("resets in 40 min");
    expect(resetWords("2026-12-20T12:05:00", NOW)).toBe("resets in 2 h");
    expect(resetWords("2026-12-23T10:00:00", NOW)).toContain("Wednesday");
    expect(resetWords("2027-01-02T10:00:00", NOW)).toContain("January");
});

it("says a span of under a minute as one minute", () => {
    expect(spanWords(5000)).toBe("1 min");
});

it("calls a report old once it is over an hour ago", () => {
    expect(isLongAgo(new Date("2026-12-20T09:30:00"), NOW)).toBe(false);
    expect(isLongAgo(new Date("2026-12-20T08:30:00"), NOW)).toBe(true);
});
