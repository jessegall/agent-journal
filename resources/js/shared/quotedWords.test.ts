import { describe, expect, it } from "vitest";
import { findQuote, PlainText, quoteBetween, type QuotedWords } from "./quotedWords";

const TEXT = "Copy the files first. Then copy the files again. At last copy the files home.";

function quoted(changes: Partial<QuotedWords> = {}): QuotedWords {
    return { words: "the files", before: "", after: "", start: null, ...changes };
}

describe("PlainText", () => {
    it("reads any white space and the end of a block as one space, with the place of each letter", () => {
        const plain = new PlainText<number>();

        plain.add(" One\n  two", (offset) => offset);
        plain.endBlock();
        plain.add("three", (offset) => 100 + offset);

        expect(plain.text).toBe("One two three");
        expect(plain.places).toHaveLength(plain.text.length);
        expect(plain.places[0]).toBe(1);
        expect(plain.places.at(-1)).toBe(104);
    });
});

describe("quoteBetween", () => {
    it("keeps the words without the spaces at their ends, and what stands around them", () => {
        const quote = quoteBetween(TEXT, 4, 19);

        expect(quote).toEqual({
            words: "the files firs",
            before: "Copy ",
            after: "t. Then copy the files again. At",
            start: 5,
        });
    });

    it("gives nothing when only spaces are chosen", () => {
        expect(quoteBetween(TEXT, 4, 5)).toBeNull();
    });
});

describe("findQuote", () => {
    it("takes the place whose surroundings agree with what was kept", () => {
        const start = TEXT.indexOf("the files again");
        const place = findQuote(TEXT, quoted({ before: "Then copy", after: "again. At last" }));

        expect(place).toEqual({ start, end: start + "the files".length });
    });

    it("finds the same words after the text before them changed", () => {
        const start = TEXT.indexOf("the files home");
        const kept = quoteBetween(TEXT, start, start + 9);
        const changed = `A new line about the files. ${TEXT}`;

        expect(kept && findQuote(changed, kept)?.start).toBe(changed.indexOf("the files home"));
    });

    it("takes the place nearest to where the words stood when their surroundings agree as much", () => {
        expect(findQuote("one two one two one", quoted({ words: "two", start: 11 }))?.start).toBe(12);
    });

    it("takes the first place for a quote nothing else is known of", () => {
        expect(findQuote(TEXT, quoted())?.start).toBe(5);
    });

    it("finds nothing once the words are gone", () => {
        expect(findQuote(TEXT, quoted({ words: "the photos" }))).toBeNull();
    });
});
