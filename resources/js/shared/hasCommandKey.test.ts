// @vitest-environment happy-dom
import { expect, it } from "vitest";
import { hasCommandKey } from "@shared/hasCommandKey";

it("holds for Control and for Command, and for no other key", () => {
    expect(hasCommandKey(new KeyboardEvent("keydown", { key: "k", ctrlKey: true }))).toBe(true);
    expect(hasCommandKey(new KeyboardEvent("keydown", { key: "k", metaKey: true }))).toBe(true);
    expect(hasCommandKey(new KeyboardEvent("keydown", { key: "k", altKey: true }))).toBe(false);
});
