// @vitest-environment happy-dom
import { expect, it } from "vitest";
import { readingChapter, readingContents, readingLink } from "@shared/testing/readingContents";
import type { ReadingContentsData } from "@/generated/types/core";
import { hasOnePage, pagePathOf } from "./contents";

function contentsOf(...hrefs: string[]): ReadingContentsData {
    return readingContents(
        readingChapter(
            "Bookings",
            hrefs.map((href) => readingLink(href, href)),
        ),
    );
}

it("finds the page again at the address of something beside it", () => {
    const contents = contentsOf("/books/1/pages/1", "/books/1/pages/12");

    expect(pagePathOf(contents, "/books/1/pages/12")).toBe("/books/1/pages/12");
    expect(pagePathOf(contents, "/books/1/pages/12/history")).toBe("/books/1/pages/12");
    expect(pagePathOf(contents, "/books/1/pages/3/history")).toBe("/books/1/pages/3/history");
});

it("tells contents of one page from those with something to choose", () => {
    expect(hasOnePage(contentsOf("/books/1/pages/1"))).toBe(true);
    expect(hasOnePage(contentsOf("/books/1/pages/1", "/books/1/pages/2"))).toBe(false);
    expect(hasOnePage(contentsOf())).toBe(false);
});
