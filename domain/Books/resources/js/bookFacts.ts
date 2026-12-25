import { translate } from "@shared/translate";
import type { BookFactsData } from "@generated/types/books";

/** How far a book is in words, such as 11 of 17 pages, or 24 pages once each is written. */
export function pagesInWords({ pageCount, writtenCount }: BookFactsData): string {
    if (writtenCount === pageCount) return translate("books.frontend.cover.all_pages", { count: pageCount });

    return translate("books.frontend.cover.pages", { count: pageCount, written: writtenCount });
}

/** How far a book is in numbers, such as 11 of 17, or 24 once each page is written. */
export function pagesInNumbers({ pageCount, writtenCount }: BookFactsData): string {
    if (writtenCount === pageCount) return String(pageCount);

    return translate("books.frontend.index.written", { written: writtenCount, count: pageCount });
}
