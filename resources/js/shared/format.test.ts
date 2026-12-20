import { expect, it } from "vitest";
import { clockTime, dateTime, duration } from "./format";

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

it("writes a time of day in the reader's language", () => {
    const at = "2026-11-03T15:19:00+00:00";
    const options: Intl.DateTimeFormatOptions = { hour: "2-digit", minute: "2-digit" };

    expect(clockTime(at, "en-US")).toBe(new Date(at).toLocaleTimeString("en-US", options));
    expect(clockTime(at, "nl-NL")).toBe(new Date(at).toLocaleTimeString("nl-NL", options));
    expect(clockTime(at, "en-US")).toMatch(/PM|AM/);
    expect(clockTime(at, "nl-NL")).not.toMatch(/PM|AM/);
});
