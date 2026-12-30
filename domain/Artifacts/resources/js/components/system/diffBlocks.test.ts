import { describe, expect, it } from "vitest";
import { diffBlocks } from "./diffBlocks";

function line(text: string, type = "text", change: string | null = null) {
    return { text, type, change };
}

describe("The changed lines of rules", () => {
    it("counts what stayed and keeps the heading a change stands under", () => {
        const blocks = diffBlocks([
            line("Rules", "heading"),
            line("kept"),
            line("Colour", "heading"),
            line("one"),
            line("two", "text", "added"),
            line("three"),
        ]);

        expect(blocks).toEqual([
            { same: 2 },
            { line: line("Colour", "heading") },
            { same: 1 },
            { line: line("two", "text", "added") },
            { same: 1 },
        ]);
    });

    it("counts everything when nothing changed", () => {
        expect(diffBlocks([line("a"), line("b")])).toEqual([{ same: 2 }]);
    });
});
