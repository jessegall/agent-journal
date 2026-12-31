import { describe, expect, it } from "vitest";
import { linesOfQuote, plainOfFile, quoteOfLines } from "./codeMarks";

const FILE = [
    "export function refund(order) {",
    "    const total = order.total;",
    "",
    "    return total * 1.21;",
    "}",
].join("\n");

const quoted = quoteOfLines(plainOfFile(FILE), { firstLine: 2, lastLine: 4 })!;

describe("the lines of a comment in a changed file", () => {
    it("finds them where they stood", () => {
        expect(linesOfQuote(plainOfFile(FILE), quoted)).toEqual({ firstLine: 2, lastLine: 4 });
    });

    it("moves with the text when lines come in above it", () => {
        const changed = `import tax from "tax";\n\n${FILE}`;

        expect(linesOfQuote(plainOfFile(changed), quoted)).toEqual({ firstLine: 4, lastLine: 6 });
    });

    it("takes the copy whose surroundings agree when the lines stand there twice", () => {
        const changed = `${FILE.replace("refund", "credit")}\n${FILE}`;

        expect(linesOfQuote(plainOfFile(changed), quoted)).toEqual({ firstLine: 7, lastLine: 9 });
    });

    it("finds them when only the indenting changed", () => {
        const changed = FILE.replace(/ {4}/g, "\t");

        expect(linesOfQuote(plainOfFile(changed), quoted)).toEqual({ firstLine: 2, lastLine: 4 });
    });

    it("says nothing once the words are gone, and keeps no quote of blank lines", () => {
        expect(linesOfQuote(plainOfFile(FILE.replace("1.21", "1.09")), quoted)).toBeNull();
        expect(quoteOfLines(plainOfFile(FILE), { firstLine: 3, lastLine: 3 })).toBeNull();
    });
});
