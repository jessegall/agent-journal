import { expect, it } from "vitest";
import {
    clockTime,
    dateRange,
    dateTime,
    dayTime,
    duration,
    fullDayTime,
    runTime,
    shortMoment,
    span,
    timeAgo,
} from "./format";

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

it("writes every time on a clock of 24 hours and the day first, whatever the browser prefers", () => {
    const evening = new Date(2026, 10, 3, 15, 5, 7).toISOString();
    const nextYear = new Date(2027, 1, 1);

    expect(clockTime(evening)).toBe("15:05");
    expect(dateTime(evening)).toBe("3 Nov 2026, 15:05");
    expect(dateTime(evening, true)).toBe("3 Nov 2026, 15:05:07");
    expect(dayTime(evening, nextYear)).toBe("3 Nov 2026 15:05");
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

it("writes a day of the week only within six days before or after now, and else the date", () => {
    const now = new Date(2026, 11, 31, 14, 0);
    const at = (year: number, month: number, day: number) => new Date(year, month, day, 9, 0).toISOString();

    expect(dayTime(at(2027, 0, 6), now)).toBe("Wed 09:00");
    expect(dayTime(at(2027, 0, 7), now)).toBe("7 Jan 2027 09:00");
    expect(dayTime(at(2027, 2, 1), now)).toBe("1 Mar 2027 09:00");
    expect(dayTime(at(2027, 2, 1), new Date(2027, 0, 5))).toBe("1 Mar 09:00");
    expect(dayTime(at(2026, 11, 25), now)).toBe("Fri 09:00");
    expect(dayTime(at(2026, 11, 24), now)).toBe("24 Dec 09:00");
});

it("writes a moment before or after now in full", () => {
    const now = new Date(2026, 11, 24, 12, 0);
    const morning = new Date(2026, 11, 24, 8, 45).toISOString();
    const yesterday = new Date(2026, 11, 23, 8, 45).toISOString();
    const tomorrow = new Date(2026, 11, 25, 8, 45);

    expect(fullDayTime(morning, now)).toBe(`Today ${clockTime(morning)}`);
    expect(fullDayTime(yesterday, now)).toBe(`Yesterday ${clockTime(yesterday)}`);
    expect(fullDayTime(tomorrow.toISOString(), now)).toBe("Fri 25 Dec 08:45");
});

it("writes a moment before or after now as short as it can be", () => {
    const now = new Date(2026, 11, 24, 12, 0);
    const today = new Date(2026, 11, 24, 13, 50);
    const friday = new Date(2026, 11, 25, 8, 45);
    const nextYear = new Date(2027, 2, 1, 9, 0);

    expect(shortMoment(today.toISOString(), now)).toBe(clockTime(today.toISOString()));
    expect(shortMoment(friday.toISOString(), now)).toBe("Fri 08:45");
    expect(shortMoment(nextYear.toISOString(), now)).toBe("1 Mar 09:00");
});

it("writes a range of days with its month once, and a range of one day as that day", () => {
    const now = new Date(2026, 11, 31);
    const day = new Date(2026, 11, 31);

    expect(dateRange(new Date(2026, 11, 1), day, now)).toBe("1 – 31 Dec");
    expect(dateRange(day, day, now)).toBe("31 Dec");
    expect(dateRange(new Date(2026, 10, 3), day, now)).toBe("3 Nov – 31 Dec");
});
