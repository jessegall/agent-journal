import { expect, it } from "vitest";
import { dateTime, duration } from "./format";

it("writes a moment in the viewer's own zone", () => {
    const at = "2026-11-03T12:19:00+00:00";

    expect(dateTime(at)).toBe(new Date(at).toLocaleString(undefined, { dateStyle: "medium", timeStyle: "short" }));
});

it("writes how long something ran in the largest unit that keeps it short", () => {
    expect(duration(850)).toBe("850 ms");
    expect(duration(2100)).toBe("2.1 s");
    expect(duration(185_000)).toBe("3 min 5 s");
});
