import type { ReadingChapterData, ReadingContentsData, ReadingLinkData } from "@/generated/types/core";

/** A link of a reading page to the address, without anything beside its words. */
export function readingLink(label: string, href: string): ReadingLinkData {
    return { label, href, icon: null, note: null, mark: null };
}

/** A chapter that folds its pages open. */
export function readingChapter(label: string, pages: ReadingLinkData[]): ReadingChapterData {
    return { label, pages, href: null, count: null, isOpen: false, mark: null };
}

/** The contents of the chapters. */
export function readingContents(...chapters: ReadingChapterData[]): ReadingContentsData {
    return { chapters, sections: [], overview: null, chaptersLabel: null, hasNames: false };
}
