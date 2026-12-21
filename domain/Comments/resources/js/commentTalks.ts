import type { PanelCommentData } from "@generated/types/comments";

/** A comment with its answers, the oldest first. */
export type CommentTalk = { key: string; start: PanelCommentData; answers: PanelCommentData[] };

/** The comments by the talk they belong to: each that can be answered starts one, and its answers follow it. */
export function talksOf(comments: PanelCommentData[]): CommentTalk[] {
    const talks: CommentTalk[] = [];

    for (const comment of comments) {
        if (comment.replyHref !== null) talks.push({ key: comment.key, start: comment, answers: [] });
        else talks.at(-1)?.answers.push(comment);
    }

    return talks;
}
