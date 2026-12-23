/** Where words stand, measured from the top left corner of the text they stand in. */
export type WordsBox = { top: number; bottom: number; left: number; right: number };

/** How far from words what belongs to them stands. */
export const WORDS_GAP = 6;

/** The box of the words that cover these places on the screen, as wide as their last line; none for no words. */
export function boxOfWords(rects: DOMRect[], within: DOMRect): WordsBox | null {
    const first = rects.at(0);
    const last = rects.at(-1);

    if (first === undefined || last === undefined) return null;

    const lastLine = rects.filter((rect) => rect.bottom > last.top + last.height / 2);

    return {
        top: first.top - within.top,
        bottom: last.bottom - within.top,
        left: Math.min(...lastLine.map((rect) => rect.left)) - within.left,
        right: last.right - within.left,
    };
}
