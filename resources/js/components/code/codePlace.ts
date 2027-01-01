/** Where the cursor stands in a file, both counted from 1. */
export type CodePlace = { line: number; column: number };

/** A name someone asked about in a file: where it stands, both counted from 1, and the point on the screen. */
export type CodeLookup = { line: number; column: number; x: number; y: number };

/** The code someone chose in a file: its lines and text, and where it stands on the screen for a bar beside it. */
export type ChosenCode = {
    range: Range;
    frame: HTMLElement;
    firstLine: number;
    lastLine: number;
    text: string;
    letGo: () => void;
};
