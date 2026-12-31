import type { PanelCommentData } from "@generated/types/comments";

/** What a talk at some words needs of each comment in it, which lines of code give as comments do. */
export type ShownComment = Pick<
    PanelCommentData,
    | "key"
    | "authorName"
    | "time"
    | "text"
    | "html"
    | "quote"
    | "quoteBefore"
    | "quoteAfter"
    | "quoteStart"
    | "replyHref"
    | "resolveHref"
    | "reopenHref"
>;

/** A comment with its answers, the oldest first. */
export type CommentTalk<TComment extends ShownComment = PanelCommentData> = {
    key: string;
    start: TComment;
    answers: TComment[];
};

/** The comments by the talk they belong to: each that can be answered starts one, and its answers follow it. */
export function talksOf<TComment extends ShownComment>(comments: TComment[]): CommentTalk<TComment>[] {
    const talks: CommentTalk<TComment>[] = [];

    for (const comment of comments) {
        if (comment.replyHref !== null) talks.push({ key: comment.key, start: comment, answers: [] });
        else talks.at(-1)?.answers.push(comment);
    }

    return talks;
}

/** The talks by where they belong: on words in the order of the text, on words that are gone, and on the whole. */
export function talksByPlace<TComment extends ShownComment>(
    talks: CommentTalk<TComment>[],
    placedKeys: readonly string[],
) {
    return {
        onWords: placedKeys.flatMap((key) => talks.filter((talk) => talk.key === key)),
        onGoneWords: talks.filter((talk) => talk.start.quote !== null && !placedKeys.includes(talk.key)),
        onWhole: talks.filter((talk) => talk.start.quote === null),
    };
}
