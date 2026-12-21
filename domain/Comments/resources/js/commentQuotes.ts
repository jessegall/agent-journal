import type { QuotedWords } from "@shared/quotedWords";
import type { PanelCommentData } from "@generated/types/comments";

/** The words a comment is about, with what stood around them; none for a comment on the whole. */
export function quotedWordsOf(comment: PanelCommentData): QuotedWords | null {
    if (comment.quote === null) return null;

    return {
        words: comment.quote,
        before: comment.quoteBefore ?? "",
        after: comment.quoteAfter ?? "",
        start: comment.quoteStart,
    };
}

/** The words as a new comment sends them; nothing for a comment on the whole. */
export function quoteValuesOf(quoted: QuotedWords | null): Record<string, string | number | null> {
    if (quoted === null) return {};

    return {
        quote: quoted.words,
        quoteBefore: quoted.before,
        quoteAfter: quoted.after,
        quoteStart: quoted.start,
    };
}
