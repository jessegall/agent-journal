import { router } from "@inertiajs/vue3";
import type { CommentList, TextCommentView } from "@generated/types/comments";

/**
 * The comments anchored to lines of the revision on screen, from every list the page holds, each comment once by its
 * identity.
 */
export function annotationsOf(revision: string, ...lists: (CommentList | null | undefined)[]): TextCommentView[] {
    const seen = new Set<string>();
    const found: TextCommentView[] = [];

    for (const list of lists) {
        for (const comment of list?.items ?? []) {
            if (comment.type !== "text" || comment.anchor.versionLabel !== revision || seen.has(comment.comment.id)) {
                continue;
            }

            seen.add(comment.comment.id);
            found.push(comment);
        }
    }

    return found;
}

/**
 * Asks the page for the anchored comment of this id on this revision, which the comments page it holds may not reach.
 */
export function readAnchor(anchor: string, revision: number): void {
    router.reload({ only: ["anchoredComments"], data: { anchor, revision }, preserveErrors: true });
}

/**
 * Asks the page for the agents a feedback may go to, when a feedback menu opens.
 */
export function openFeedback(): void {
    router.reload({ only: ["feedbackChoices"], preserveErrors: true });
}
