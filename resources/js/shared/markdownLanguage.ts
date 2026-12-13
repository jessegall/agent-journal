import type { CompletionContext, CompletionResult } from "@codemirror/autocomplete";
import { HighlightStyle, StreamLanguage, type StringStream } from "@codemirror/language";
import { tags } from "@lezer/highlight";

/** A word a Markdown text may hold between double braces, and what it stands for. */
export type MarkdownPlaceholder = { word: string; description: string };

type MarkdownState = { isInCodeBlock: boolean };

const PLACEHOLDER_BEFORE_CURSOR = /\{\{\s*([\w.]*)$/;

/** The token of a line that opens or closes a code block; the state flips. */
function codeBlockToken(stream: StringStream, state: MarkdownState): string {
    stream.skipToEnd();
    state.isInCodeBlock = !state.isInCodeBlock;

    return "monospace";
}

/** The token of the next piece of a line outside a code block. */
function lineToken(stream: StringStream): string | null {
    if (stream.sol() && stream.match(/^#{1,6}\s.*/)) return "heading";
    if (stream.sol() && stream.match(/^\s*([-*+]|\d+\.)\s/)) return "list";
    if (stream.match(/^`[^`]*`/)) return "monospace";
    if (stream.match(/^\{\{[^}]*\}\}/)) return "atom";
    if (stream.match(/^\*\*[^*]+\*\*/)) return "strong";
    if (stream.match(/^\*[^*\s][^*]*\*/)) return "emphasis";
    if (stream.match(/^\[[^\]]*\]\([^)]*\)/)) return "link";

    stream.next();

    return null;
}

/** Colours the headings, lists, emphasis, links, code and placeholders of a Markdown text. */
export const markdownLanguage = StreamLanguage.define<MarkdownState>({
    startState: () => ({ isInCodeBlock: false }),
    token(stream, state) {
        if (stream.sol() && stream.match(/^\s*```/, false)) return codeBlockToken(stream, state);
        if (state.isInCodeBlock) {
            stream.skipToEnd();

            return "monospace";
        }

        return lineToken(stream);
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
