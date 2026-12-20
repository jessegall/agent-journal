import type { CompletionContext, CompletionResult } from "@codemirror/autocomplete";
import { HighlightStyle, StreamLanguage, type StringStream } from "@codemirror/language";
import { tags } from "@lezer/highlight";

/** A word a Markdown text may hold between double braces, and what it stands for. */
export type MarkdownPlaceholder = { word: string; description: string };

const PLACEHOLDER_BEFORE_CURSOR = /\{\{\s*([\w.]*)$/;

/** The token of a whole line, read from its start: a heading or the mark of a list; none for any other line. */
function lineStartToken(stream: StringStream): string | null {
    if (!stream.sol()) return null;
    if (stream.match(/^#{1,6}\s.*/)) return "heading";

    return stream.match(/^\s*([-*+]|\d+\.)\s/) ? "list" : null;
}

/** The token of the next piece of a line outside a code block. */
function pieceToken(stream: StringStream): string | null {
    if (stream.match(/^`[^`]*`/)) return "monospace";
    if (stream.match(/^\{\{[^}]*\}\}/)) return "atom";
    if (stream.match(/^\*\*[^*]+\*\*/)) return "strong";
    if (stream.match(/^\*[^*\s][^*]*\*/)) return "emphasis";
    if (stream.match(/^\[[^\]]*\]\([^)]*\)/)) return "link";

    stream.next();

    return null;
}

/** Where the text stands while it is read: inside a code block or outside one. */
class MarkdownState {
    constructor(private isInCodeBlock = false) {}

    copy(): MarkdownState {
        return new MarkdownState(this.isInCodeBlock);
    }

    /** Whether the next piece belongs to a code block, its opening and closing marks included. */
    isCode(stream: StringStream): boolean {
        const isMark = stream.sol() && stream.match(/^\s*```/, false) !== null;
        const isCode = isMark || this.isInCodeBlock;

        this.isInCodeBlock = this.isInCodeBlock !== isMark;

        return isCode;
    }
}

/** Colours the headings, lists, emphasis, links, code and placeholders of a Markdown text. */
export const markdownLanguage = StreamLanguage.define<MarkdownState>({
    startState: () => new MarkdownState(),
    copyState: (state) => state.copy(),
    token(stream, state) {
        if (!state.isCode(stream)) return lineStartToken(stream) ?? pieceToken(stream);

        stream.skipToEnd();

        return "monospace";
    },
});

/** The colours of a Markdown text, in the theme's own tones. */
export const markdownColors = HighlightStyle.define([
    { tag: tags.heading, fontWeight: "600", color: "var(--text)" },
    { tag: tags.list, color: "var(--tone-work)" },
    { tag: tags.strong, fontWeight: "600" },
    { tag: tags.emphasis, fontStyle: "italic" },
    { tag: tags.link, color: "var(--tone-commit)" },
    { tag: tags.monospace, color: "var(--tone-good)", fontFamily: "var(--font-mono)" },
    { tag: tags.atom, color: "var(--tone-warn)" },
]);

/** Offers the placeholders after a typed {{, each with what it stands for; the choice closes the braces. */
export function placeholderCompletion(placeholders: readonly MarkdownPlaceholder[]) {
    return (context: CompletionContext): CompletionResult | null => {
        const line = context.state.doc.lineAt(context.pos);
        const typed = PLACEHOLDER_BEFORE_CURSOR.exec(line.text.slice(0, context.pos - line.from));

        if (typed === null || placeholders.length === 0) return null;

        return {
            from: context.pos - typed[1].length,
            options: placeholders.map(({ word, description }) => ({
                label: word,
                detail: description,
                apply: `${word} }}`,
            })),
        };
    };
}
