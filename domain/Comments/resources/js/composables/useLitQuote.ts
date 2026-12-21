import { onBeforeUnmount } from "vue";
import { findQuote } from "@shared/quotedWords";
import { prefersReducedMotion } from "@shared/reducedMotion";
import type { PanelCommentData } from "@generated/types/comments";
import { quotedWordsOf } from "../commentQuotes";
import { clearMarks, drawMarks, marksOf, readText, showOpened } from "../textMarks";

/** How long the words stay lit, in milliseconds. */
const LIT_MILLISECONDS = 2000;

/** Lights the words a comment is about up in the text for a moment, and scrolls to them. */
export function useLitQuote(text: () => HTMLElement | null): (comment: PanelCommentData) => void {
    let waiting: number | undefined;

    function putOut(): void {
        const element = text();

        window.clearTimeout(waiting);

        if (element !== null) clearMarks(element);
    }

    onBeforeUnmount(putOut);

    return (comment) => {
        const element = text();
        const quoted = quotedWordsOf(comment);

        if (element === null || quoted === null) return;

        putOut();

        const plain = readText(element);
        const words = findQuote(plain.text, quoted);

        if (words === null) return;

        drawMarks(plain, [{ key: comment.key, ...words }]);
        showOpened(element, comment.key);
        marksOf(element, comment.key)
            .at(0)
            ?.scrollIntoView({ block: "center", behavior: prefersReducedMotion() ? "instant" : "smooth" });
        waiting = window.setTimeout(putOut, LIT_MILLISECONDS);
    };
}
