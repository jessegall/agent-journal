import { pathOf } from "@shared/pathOf";
import type { ReadingChapterData, ReadingContentsData, ReadingLinkData } from "@/generated/types/core";

/** Whether the address is that of the page at the path, and not of a place on a page, such as one group of a list. */
export function isPageAt(href: string | null, path: string): boolean {
    return href !== null && !href.includes("#") && pathOf(href) === path;
}

/** Whether the page at the path stands in the chapter, or is it. */
export function isInChapter(chapter: ReadingChapterData, path: string): boolean {
    return isPageAt(chapter.href, path) || chapter.pages.some((page) => isPageAt(page.href, path));
}

/** Whether the contents hold a page at the path. */
export function isInContents(contents: ReadingContentsData | null, path: string): boolean {
    if (contents === null) return false;

    return [...contents.chapters, ...overviewOf(contents)].some((chapter) => isInChapter(chapter, path));
}

/** The name of the page at the path, as the contents write it. */
export function labelIn(contents: ReadingContentsData | null, path: string): string | undefined {
    const pages = contents?.chapters.flatMap((chapter) => [...chapter.pages, ...chapterPageOf(chapter)]) ?? [];

    return pages.find((page) => isPageAt(page.href, path))?.label;
}

/** The name of the chapter that holds the page at the path; none for a page of its own. */
export function chapterLabelIn(contents: ReadingContentsData | null, path: string): string | undefined {
    return contents?.chapters.find((chapter) => chapter.pages.some((page) => isPageAt(page.href, path)))?.label;
}

/** The contents with other counts by the address of each chapter: none for a chapter without one, and the total above. */
export function countedAs(contents: ReadingContentsData, counts: Record<string, number>): ReadingContentsData {
    const total = Object.values(counts).reduce((sum, count) => sum + count, 0);

    return {
        ...contents,
        overview: contents.overview && { ...contents.overview, count: total === 0 ? null : total },
        chapters: contents.chapters.map((chapter) => ({ ...chapter, count: counts[chapter.href ?? ""] ?? null })),
    };
}

function overviewOf(contents: ReadingContentsData): ReadingChapterData[] {
    return contents.overview === null ? [] : [contents.overview];
}

function chapterPageOf({ label, href }: ReadingChapterData): Pick<ReadingLinkData, "label" | "href">[] {
    return href === null ? [] : [{ label, href }];
}
