/** How one line of code is drawn: its tint, a dot in front of it, the sign of a changed line and a count at its end. */
export type LineLook = {
    tone?: "open" | "selected" | "added" | "removed" | "quiet" | "marked";
    dot?: "full" | "ring";
    sign?: string;
    /** What stands at the end of the line, such as how many comments start there, and what it says when pressed. */
    count?: { number: number; label: string; line?: number };
};
