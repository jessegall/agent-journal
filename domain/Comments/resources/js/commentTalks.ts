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

/** The talks by where they belong: on words in the order of the text, on words that are gone, and on the whole. */
export function talksByPlace(talks: CommentTalk[], placedKeys: readonly string[]) {
    return {
        onWords: placedKeys.flatMap((key) => talks.filter((talk) => talk.key === key)),
        onGoneWords: talks.filter((talk) => talk.start.quote !== null && !placedKeys.includes(talk.key)),
        onWhole: talks.filter((talk) => talk.start.quote === null),
    };
}
