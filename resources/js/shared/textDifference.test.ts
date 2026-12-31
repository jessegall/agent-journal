import { expect, it } from "vitest";
import { differenceOf } from "./textDifference";

it("finds the smallest part that differs between two texts", () => {
    expect(differenceOf("one two three", "one four three")).toEqual({ from: 4, to: 7, insert: "four" });
    expect(differenceOf("aa", "aaa")).toEqual({ from: 2, to: 2, insert: "a" });
    expect(differenceOf("same", "same")).toEqual({ from: 4, to: 4, insert: "" });
});
