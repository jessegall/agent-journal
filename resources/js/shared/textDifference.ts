/** The smallest part that differs between two texts: from where to where in the old one, and what stands there now. */
export type TextDifference = { from: number; to: number; insert: string };

export function differenceOf(before: string, after: string): TextDifference {
    const shortest = Math.min(before.length, after.length);
    let start = 0;
    while (start < shortest && before[start] === after[start]) start++;
    let end = 0;
    while (end < shortest - start && before[before.length - 1 - end] === after[after.length - 1 - end]) end++;

    return { from: start, to: before.length - end, insert: after.slice(start, after.length - end) };
}
