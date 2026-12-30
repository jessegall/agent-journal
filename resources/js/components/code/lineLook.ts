/** How one line of code is drawn: its tint, a dot in front of it and the sign of a changed line. */
export type LineLook = {
    tone?: "open" | "selected" | "added" | "removed" | "quiet";
    dot?: "full" | "ring";
    sign?: string;
};
