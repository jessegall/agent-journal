import { expect, it } from "vitest";
import { clockTime, dateTime, dayTime, duration, fullDayTime, runTime, shortMoment, span, timeAgo } from "./format";

it("writes a moment in the viewer's own zone", () => {
    const at = "2026-11-03T12:19:00+00:00";

    expect(dateTime(at)).toBe(new Date(at).toLocaleString(undefined, { dateStyle: "medium", timeStyle: "short" }));
});

it("writes a moment with its seconds when asked", () => {
    const at = "2026-11-03T12:19:07+00:00";

    expect(dateTime(at, true)).toBe(
        new Date(at).toLocaleString(undefined, { dateStyle: "medium", timeStyle: "medium" }),
    );
});

it("writes how long something ran in the largest unit that keeps it short", () => {
    expect(duration(850)).toBe("850 ms");
    expect(duration(2100)).toBe("2.1 s");
    expect(duration(185_000)).toBe("3 min 5 s");
});

it("writes how long something lasts in minutes and hours, at least a minute", () => {
    const since = "2026-12-24T01:00:00Z";

    expect(span(since, "2026-12-24T01:00:20Z")).toBe("1 min");
    expect(span(since, new Date("2026-12-24T01:42:00Z"))).toBe("42 min");
    expect(span(since, "2026-12-24T03:00:00Z")).toBe("2 h");
    expect(span(since, "2026-12-24T02:30:00Z")).toBe("1 h 30 min");
});

it("writes a time of day in the reader's language", () => {
    const at = "2026-11-03T15:19:00+00:00";
    const options: Intl.DateTimeFormatOptions = { hour: "2-digit", minute: "2-digit" };

    expect(clockTime(at, "en-US")).toBe(new Date(at).toLocaleTimeString("en-US", options));
    expect(clockTime(at, "nl-NL")).toBe(new Date(at).toLocaleTimeString("nl-NL", options));
    expect(clockTime(at, "en-US")).toMatch(/PM|AM/);
    expect(clockTime(at, "nl-NL")).not.toMatch(/PM|AM/);
});

it("writes how long ago something was, and its day once that is over a day ago", () => {
    const now = new Date("2026-11-03T12:00:00+00:00");

    expect(timeAgo("2026-11-03T11:59:30+00:00", now)).toBe("Just now");
    expect(timeAgo("2026-11-03T12:00:05+00:00", now)).toBe("Just now");
    expect(timeAgo("2026-11-03T11:58:00+00:00", now)).toBe("2 min ago");
    expect(timeAgo("2026-11-03T10:40:00+00:00", now)).toBe("1 hour ago");
    expect(timeAgo("2026-11-03T07:00:00+00:00", now)).toBe("5 hours ago");
    expect(timeAgo("2026-11-02T07:00:00+00:00", now)).toBe(dayTime("2026-11-02T07:00:00+00:00", now));
});

it("counts from 0 s when the start lies ahead of the viewer's clock", () => {
    expect(runTime(-900)).toBe("0 s");
    expect(runTime(41_900)).toBe("41 s");
});

it("writes a moment before or after now in full", () => {
    const now = new Date(2026, 11, 24, 12, 0);
    const morning = new Date(2026, 11, 24, 8, 45).toISOString();
    const yesterday = new Date(2026, 11, 23, 8, 45).toISOString();
    const tomorrow = new Date(2026, 11, 25, 8, 45);
    const words = (options: Intl.DateTimeFormatOptions) => tomorrow.toLocaleDateString(undefined, options);

    expect(fullDayTime(morning, now)).toBe(`Today ${clockTime(morning)}`);
    expect(fullDayTime(yesterday, now)).toBe(`Yesterday ${clockTime(yesterday)}`);
    expect(fullDayTime(tomorrow.toISOString(), now)).toBe(
        [
            words({ weekday: "short" }),
            words({ day: "numeric", month: "short" }),
            clockTime(tomorrow.toISOString()),
        ].join(" "),
    );
});

it("writes a moment before or after now as short as it can be", () => {
    const now = new Date(2026, 11, 24, 12, 0);
    const today = new Date(2026, 11, 24, 13, 50);
    const friday = new Date(2026, 11, 25, 8, 45);
    const nextYear = new Date(2027, 2, 1, 9, 0);

    expect(shortMoment(today.toISOString(), now)).toBe(clockTime(today.toISOString()));
    expect(shortMoment(friday.toISOString(), now)).toBe(
        `${friday.toLocaleDateString(undefined, { weekday: "short" })} ${clockTime(friday.toISOString())}`,
    );
    expect(shortMoment(nextYear.toISOString(), now)).toBe(
        `${nextYear.toLocaleDateString(undefined, { day: "numeric", month: "short" })} ${clockTime(nextYear.toISOString())}`,
    );
});
