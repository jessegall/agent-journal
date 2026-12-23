import { expect, it } from "vitest";
import { writtenBlocksOf } from "./writtenBlocks";

it("takes quoted lines apart from the writer's own, without their marks and the blank lines between", () => {
    expect(writtenBlocksOf("> How it works:\n>\n> exit 0      all good\n\nYes and no.\n  Like this.")).toEqual([
        { text: "How it works:\n\nexit 0      all good", isQuote: true },
        { text: "Yes and no.\n  Like this.", isQuote: false },
    ]);
});

it("leaves a text without a quote as it was typed", () => {
    expect(writtenBlocksOf("\n5 > 3\n\n")).toEqual([{ text: "\n5 > 3\n\n", isQuote: false }]);
});

it("keeps quotes apart that the writer answers one by one", () => {
    expect(writtenBlocksOf("> One\nYes\n> Two\nNo").map(({ isQuote }) => isQuote)).toEqual([true, false, true, false]);
});
