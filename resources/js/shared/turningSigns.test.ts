import { expect, it } from "vitest";
import { withMarkedTurns } from "./turningSigns";

it("marks each sign that turns the direction, and leaves letters read from the right alone", () => {
    expect(withMarkedTurns("photo\u202egnp.exe")).toBe("photo\u2022gnp.exe");
    expect(withMarkedTurns("\u2067a\u2069\u061c")).toBe("\u2022a\u2022\u2022");
    expect(withMarkedTurns("\u05e9\u05dc\u05d5\u05dd.md")).toBe("\u05e9\u05dc\u05d5\u05dd.md");
});
