import { describe, expect, it } from "vitest";
import type { BookFactsData } from "@generated/types/books";
import { pagesInWords } from "./bookFacts";

/** The facts of a book with so many pages, each of them written. */
function writtenPages(count: number): BookFactsData {
    return { pageCount: count, writtenCount: count } as BookFactsData;
}

describe("how far a book is", () => {
    it.each([0, 1, 2])("is the count and one word for %i pages", (count) => {
        expect(pagesInWords(writtenPages(count))).toMatch(new RegExp(`^${count} \\w+$`));
    });
});
