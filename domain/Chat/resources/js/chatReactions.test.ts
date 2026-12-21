import { expect, it } from "vitest";
import { pressReaction } from "./chatReactions";

const OTHERS = { reaction: "👍", count: 2, isViewers: false };

it("adds a new reaction and joins one of others", () => {
    expect(pressReaction([], "👍")).toEqual([{ reaction: "👍", count: 1, isViewers: true }]);
    expect(pressReaction([OTHERS], "👍")).toEqual([{ reaction: "👍", count: 3, isViewers: true }]);
});

it("takes back the viewer's own, and leaves none with nobody", () => {
    expect(pressReaction([{ ...OTHERS, isViewers: true }], "👍")).toEqual([{ ...OTHERS, count: 1 }]);
    expect(pressReaction([{ reaction: "❤️", count: 1, isViewers: true }, OTHERS], "❤️")).toEqual([OTHERS]);
    expect(pressReaction([{ reaction: "❤️", count: 1, isViewers: true }], "❤️")).toEqual([]);
});
