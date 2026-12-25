/** Words of a text, with what stands around them to tell them from the same words elsewhere in it. */
export type QuotedWords = {
    words: string;
    before: string;
    after: string;
    start: number | null;
};

/** Where words stand in a plain text: from the start up to the end, which is just past them. */
export type WordsPlace = { start: number; end: number };

/** The most characters of a text that are quoted. */
const QUOTE_LIMIT = 1000;

/** How many characters are kept of what stands before and after the words. */
const AROUND_LENGTH = 32;

/** The text on one line: every run of white space is one space. */
function onOneLine(text: string): string {
    return text.replace(/\s+/g, " ").trim();
}

/**
 * A text on one line, made of pieces that each know their place, such as the letters of a page: every run of white space
 * is one space, and so is the end of a block.
 */
export class PlainText<TPlace> {
    text = "";

    readonly places: TPlace[] = [];

    /** The places of the white space since the last letter; a space goes into the text once a letter follows it. */
    private waitingSpaces: TPlace[] = [];

    private isBlockEnded = false;

    /** Adds the letters of a piece, each with its place. */
    add(piece: string, placeAt: (offset: number) => TPlace): void {
        for (let offset = 0; offset < piece.length; offset++) {
            if (/\s/.test(piece[offset])) this.waitingSpaces.push(placeAt(offset));
            else this.addLetter(piece[offset], placeAt(offset));
        }
    }

    /** Ends a block, so its last word and the first of the next are two. */
    endBlock(): void {
        this.isBlockEnded = true;
    }

    private addLetter(letter: string, place: TPlace): void {
        if (this.text !== "" && (this.isBlockEnded || this.waitingSpaces.length > 0)) {
            this.text += " ";
            this.places.push(this.waitingSpaces.at(0) ?? place);
        }

        this.waitingSpaces = [];
        this.isBlockEnded = false;
        this.text += letter;
        this.places.push(place);
    }
}

/** The words of a plain text between two places, without white space at their ends; none when nothing else stands there. */
export function quoteBetween(text: string, from: number, to: number): QuotedWords | null {
    const chosen = text.slice(from, to);
    const words = chosen.trim().slice(0, QUOTE_LIMIT).trimEnd();

    if (words === "") return null;

    const start = from + chosen.indexOf(words);
    const end = start + words.length;

    return {
        words,
        before: text.slice(Math.max(0, start - AROUND_LENGTH), start),
        after: text.slice(end, end + AROUND_LENGTH),
        start,
    };
}

/**
 * Where the quoted words stand in a plain text now. When they stand there more than once it is the place whose
 * surroundings agree most with what was kept, and of two that agree as much the one nearest to where they stood. None
 * when they are gone.
 */
export function findQuote(text: string, quoted: QuotedWords): WordsPlace | null {
    const words = onOneLine(quoted.words);
    const starts = startsOf(text, words);

    if (starts.length === 0) return null;

    const agreements = starts.map((start) => agreementAt(text, start, start + words.length, quoted));
    const best = Math.max(...agreements);
    const candidates = starts.filter((_, index) => agreements[index] === best);
    const start = nearestTo(quoted.start ?? 0, candidates);

    return { start, end: start + words.length };
}

function startsOf(text: string, words: string): number[] {
    const starts: number[] = [];

    if (words === "") return starts;

    let start = text.indexOf(words);

    while (start !== -1) {
        starts.push(start);
        start = text.indexOf(words, start + 1);
    }

    return starts;
}

/** How many characters before and after the place are as they were around the quoted words. */
function agreementAt(text: string, start: number, end: number, quoted: QuotedWords): number {
    // What is stored has lost the white space at its ends, so neither side counts it.
    const before = [...text.slice(Math.max(0, start - AROUND_LENGTH), start).trimEnd()].reverse();
    const after = [...text.slice(end, end + AROUND_LENGTH).trimStart()];

    return (
        sharedStart(before, [...quoted.before.trimEnd()].reverse()) + sharedStart(after, [...quoted.after.trimStart()])
    );
}

function sharedStart(one: string[], other: string[]): number {
    const difference = one.findIndex((letter, index) => letter !== other[index]);

    return difference === -1 ? one.length : difference;
}

function nearestTo(place: number, starts: number[]): number {
    return starts.reduce((nearest, start) => (Math.abs(start - place) < Math.abs(nearest - place) ? start : nearest));
}

/** The key of the words the address names, such as those of a comment with `#words-01J…`; none without one. */
export function addressedWordsKey(): string | null {
    return /^#words-(\w+)$/.exec(window.location.hash)?.[1] ?? null;
}
