/** The signs in a text that nobody sees and that turn the direction it reads in, so it says something else than it is. */
export const TURNING_SIGNS = /[\u061c\u200e\u200f\u202a-\u202e\u2066-\u2069]/g;

/** What stands in the place of such a sign. */
const MARK = "\u2022";

/** The text with a mark in the place of each sign that turns its direction. */
export function withMarkedTurns(text: string): string {
    return text.replace(TURNING_SIGNS, MARK);
}
