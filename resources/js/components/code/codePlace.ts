/** Where the cursor stands in a file, both counted from 1. */
export type CodePlace = { line: number; column: number };

/** The code someone chose in a file: its lines and text, and where it stands on the screen for a bar beside it. */
export type ChosenCode = {
    range: Range;
    frame: HTMLElement;
    firstLine: number;
    lastLine: number;
    text: string;
    letGo: () => void;
};
