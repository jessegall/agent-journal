import type { SpotlightItemData } from "@/generated/types/core";

/** A piece of a name, and whether the typed words found it. */
export type NamePart = { text: string; isFound: boolean };

/** The most lines of one type at first, so the actions still show below many settings. */
export const MOST_PER_TYPE = 4;

/** The rank of a line found only by its other words, such as the description of a setting. */
const OTHER_WORDS = 2;

const WORD = /[\p{L}\p{N}]+/gu;

/**
 * The lines the typed words find: first those found by their name, then those found only by their other words. Both go
 * type by type in the order given, with the names that begin with the words in front.
 */
export function spotlightMatches(lines: SpotlightItemData[], typed: string): SpotlightItemData[] {
    const wanted = wordsOf(typed);

    if (wanted.length === 0) return [];

    const found = [...new Set(lines.map((line) => line.type))].flatMap((type) =>
        lines
            .filter((line) => line.type === type)
            .map((line) => ({ line, rank: rankOf(line, wanted, typed) }))
            .filter((match) => match.rank !== null)
            .sort((first, second) => (first.rank ?? 0) - (second.rank ?? 0)),
    );

    const byName = found.filter(({ rank }) => rank !== OTHER_WORDS);
    const byOtherWords = found.filter(({ rank }) => rank === OTHER_WORDS);

    return [...byName, ...byOtherWords].map(({ line }) => line);
}

/** The first few of each type, in the order given. */
export function firstOfEachType<Entry>(entries: Entry[], typeOf: (entry: Entry) => string): Entry[] {
    const seen = new Map<string, number>();

    return entries.filter((entry) => {
        const type = typeOf(entry);
        const count = (seen.get(type) ?? 0) + 1;

        seen.set(type, count);

        return count <= MOST_PER_TYPE;
    });
}

/** The name in pieces, with the letters that begin a word as they were typed apart. */
export function namePartsOf(name: string, typed: string): NamePart[] {
    const wanted = wordsOf(typed);
    const parts: NamePart[] = [];
    let from = 0;

    for (const { 0: word, index } of name.matchAll(WORD)) {
        const found = wanted.filter((start) => word.toLowerCase().startsWith(start));

        if (found.length === 0) continue;

        const length = Math.max(...found.map((start) => start.length));

        parts.push({ text: name.slice(from, index), isFound: false });
        parts.push({ text: name.slice(index, index + length), isFound: true });
        from = index + length;
    }

    return [...parts, { text: name.slice(from), isFound: false }].filter(({ text }) => text !== "");
}

/** How well the words find the line: 0 at the start of its name, 1 in its name, OTHER_WORDS when only those hold them; null when not. */
function rankOf(line: SpotlightItemData, wanted: string[], typed: string): number | null {
    const name = line.item.label.toLowerCase();

    if (name.startsWith(typed.trim().toLowerCase())) return 0;
    if (beginsWordsOf(name, wanted)) return 1;

    return beginsWordsOf([name, ...line.words].join(" "), wanted) ? OTHER_WORDS : null;
}

/** Whether each of the starts begins a word of the text. */
function beginsWordsOf(text: string, starts: string[]): boolean {
    const words = wordsOf(text);

    return starts.every((start) => words.some((word) => word.startsWith(start)));
}

function wordsOf(text: string): string[] {
    return text.toLowerCase().match(WORD) ?? [];
}
