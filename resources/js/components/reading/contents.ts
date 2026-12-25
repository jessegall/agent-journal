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

/** Whether the contents hold only one page, so there is nothing to choose in them. */
export function hasOnePage({ chapters }: ReadingContentsData): boolean {
    return chapters.length === 1 && chapters[0].pages.length === (chapters[0].href === null ? 1 : 0);
}

/** The address in the contents of the page at the path, also when the path is that of something beside the page. */
export function pagePathOf(contents: ReadingContentsData | null, path: string): string {
    if (isInContents(contents, path)) return path;

    const pages = contents?.chapters.flatMap((chapter) => [...chapter.pages, ...chapterPageOf(chapter)]) ?? [];
    const page = pages.map(({ href }) => pathOf(href ?? "")).find((address) => path.startsWith(`${address}/`));

    return page ?? path;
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
