import { expect, it } from "vitest";
import { dateTime } from "./format";

it("writes a moment in the viewer's own zone", () => {
    const at = "2026-11-03T12:19:00+00:00";

    expect(dateTime(at)).toBe(new Date(at).toLocaleString(undefined, { dateStyle: "medium", timeStyle: "short" }));
});
