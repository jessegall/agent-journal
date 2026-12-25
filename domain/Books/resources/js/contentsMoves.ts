import type { EditedEntryData } from "@generated/types/books";

/** Where a page or a chapter goes: in which chapter, and after which other one; none to stand first. */
export type ContentsPlace = { chapter?: string; previous: string | null };

/** One line of the contents as it is drawn: a chapter, or a page of one. */
export type ContentsLine = { part: EditedEntryData; chapter: EditedEntryData; isChapter: boolean };

/** Every line of the contents from top to bottom. */
export function linesOf(chapters: readonly EditedEntryData[]): ContentsLine[] {
    return chapters.flatMap((chapter) => [
        { part: chapter, chapter, isChapter: true },
        ...chapter.pages.map((part) => ({ part, chapter, isChapter: false })),
    ]);
}

/** The place one step up or down; none where the line stands at that end of the book already. */
export function placeBeside(
    chapters: readonly EditedEntryData[],
    { part, chapter, isChapter }: ContentsLine,
    step: -1 | 1,
): ContentsPlace | null {
    const at = chapters.indexOf(chapter);

    if (isChapter) return placeAmong(chapters, at, step);

    const within = placeAmong(chapter.pages, chapter.pages.indexOf(part), step);

    if (within !== null) return { ...within, chapter: chapter.id };

    const next = chapters[at + step];

    if (next === undefined) return null;

    return { chapter: next.id, previous: step === -1 ? (next.pages.at(-1)?.id ?? null) : null };
}

function placeAmong(parts: readonly EditedEntryData[], at: number, step: -1 | 1): ContentsPlace | null {
    if (parts[at + step] === undefined) return null;

    return { previous: parts[step === -1 ? at - 2 : at + 1]?.id ?? null };
}

/** The place right under a line, for one that is dropped there; the top of the book when there is no line above. */
export function placeUnder(
    chapters: readonly EditedEntryData[],
    moved: ContentsLine,
    above: ContentsLine | null,
): ContentsPlace | null {
    if (moved.isChapter) return { previous: above?.chapter.id ?? null };
    if (above === null) return chapters[0] ? { chapter: chapters[0].id, previous: null } : null;

    return { chapter: above.chapter.id, previous: above.isChapter ? null : above.part.id };
}
