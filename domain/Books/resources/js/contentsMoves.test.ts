import { describe, expect, it } from "vitest";
import type { EditedEntryData } from "@generated/types/books";
import { linesOf, placeBeside, placeUnder } from "./contentsMoves";

const part = (id: string, pages: EditedEntryData[] = []) => ({ id, title: id, pages }) as unknown as EditedEntryData;
const CHAPTERS = [part("one", [part("a"), part("b"), part("c")]), part("two"), part("three", [part("d")])];
const lines = linesOf(CHAPTERS);
const line = (id: string) => lines.find((one) => one.part.id === id)!;

describe("placeBeside", () => {
    it("moves a page past the one above or below it", () => {
        expect(placeBeside(CHAPTERS, line("b"), -1)).toEqual({ chapter: "one", previous: null });
        expect(placeBeside(CHAPTERS, line("c"), -1)).toEqual({ chapter: "one", previous: "a" });
        expect(placeBeside(CHAPTERS, line("a"), 1)).toEqual({ chapter: "one", previous: "b" });
    });

    it("takes a page at the edge of its chapter to the chapter beside it", () => {
        expect(placeBeside(CHAPTERS, line("c"), 1)).toEqual({ chapter: "two", previous: null });
        expect(placeBeside(CHAPTERS, line("d"), -1)).toEqual({ chapter: "two", previous: null });
    });

    it("has no place past either end of the book", () => {
        expect(placeBeside(CHAPTERS, line("a"), -1)).toBeNull();
        expect(placeBeside(CHAPTERS, line("d"), 1)).toBeNull();
        expect(placeBeside(CHAPTERS, line("one"), -1)).toBeNull();
    });

    it("moves a chapter among the chapters", () => {
        expect(placeBeside(CHAPTERS, line("three"), -1)).toEqual({ previous: "one" });
        expect(placeBeside(CHAPTERS, line("one"), 1)).toEqual({ previous: "two" });
    });
});

describe("placeUnder", () => {
    it("puts a page first in a chapter it is dropped on, or after the page above it", () => {
        expect(placeUnder(CHAPTERS, line("a"), line("two"))).toEqual({ chapter: "two", previous: null });
        expect(placeUnder(CHAPTERS, line("a"), line("d"))).toEqual({ chapter: "three", previous: "d" });
    });

    it("puts what is dropped above everything first in the book", () => {
        expect(placeUnder(CHAPTERS, line("d"), null)).toEqual({ chapter: "one", previous: null });
        expect(placeUnder(CHAPTERS, line("three"), null)).toEqual({ previous: null });
    });
});
