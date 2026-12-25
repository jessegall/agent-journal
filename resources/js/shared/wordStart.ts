/** How many characters of a text show before the first word that is found. */
const EXCERPT_BEFORE = 40;

/** What finds each of the words where a word of a text starts with it, whatever its capitals; none without a word. */
export function wordStartPattern(words: string): RegExp | null {
    const typed = typedWords(words);

    return typed.length === 0 ? null : new RegExp(`(?<![\\p{L}\\p{N}])(${typed.map(escapedPattern).join("|")})`, "giu");
}

/** Whether every one of the words is the start of a word in the text; true without a word. */
export function holdsWordStarts(text: string, words: string): boolean {
    return typedWords(words).every((word) => wordStartPattern(word)?.test(text));
}

/** The text from a little before the first of the words that is found. */
export function excerptAround(text: string, words: string): string {
    const found = text.search(wordStartPattern(words) ?? /^/);
    const from = Math.max(0, found - EXCERPT_BEFORE);

    return from === 0 ? text : `… ${text.slice(text.indexOf(" ", from) + 1)}`;
}

/** The text up to the end of its first sentence. */
export function firstSentenceOf(text: string): string {
    return text.split(/(?<=[.!?])\s/)[0];
}

/** The words as a pattern that finds just them. */
export function escapedPattern(words: string): string {
    return words.replace(/[\\^$.*+?()[\]{}|/]/g, "\\$&");
}

function typedWords(words: string): string[] {
    return words.split(/\s+/).filter((word) => word !== "");
}
