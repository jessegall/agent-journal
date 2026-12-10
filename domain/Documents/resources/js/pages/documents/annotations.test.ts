import { router } from "@inertiajs/vue3";
import { describe, expect, it, vi } from "vitest";
import type { CommentList, TextCommentView } from "@generated/types/comments";
import { annotationsOf, openFeedback, readAnchor } from "./annotations";

function onLines(id: string, revision: string): TextCommentView {
    return {
        type: "text",
        target: { id: "d", type: "doc", number: "7" } as unknown as TextCommentView["target"],
        comment: { id, authorType: "user", authorId: "u", authorLabel: "U", createdAt: "", body: "b", bodyHtml: "b" },
        anchor: {
            versionId: "v",
            versionLabel: revision,
            type: "lines",
            sectionNumber: null,
            firstLine: 1,
            lastLine: 2,
            quote: null,
            startOffset: null,
            endOffset: null,
        },
    };
}

function listOf(...items: CommentList["items"]): CommentList {
    return { items, after: null, nextAfter: null };
}

describe("the annotations of a document's text", () => {
    it("keeps only the anchored comments of the revision on screen", () => {
        const whole: CommentList["items"][number] = {
            type: "record",
            target: onLines("x", "3").target,
            comment: onLines("w", "3").comment,
        };

        const found = annotationsOf("3", listOf(onLines("a", "3"), onLines("b", "2"), whole));

        expect(found.map((view) => view.comment.id)).toEqual(["a"]);
    });

    it("shows a comment once when the comments page and the anchored lookup both hold it", () => {
        const found = annotationsOf("3", listOf(onLines("a", "3")), listOf(onLines("a", "3"), onLines("c", "3")));

        expect(found.map((view) => view.comment.id)).toEqual(["a", "c"]);
    });

    it("is empty while no list is installed", () => {
        expect(annotationsOf("3", undefined, null)).toEqual([]);
    });
});

describe("the reads a document's text asks for", () => {
    it("reads the anchored comments with the anchor and revision", () => {
        const reload = vi.spyOn(router, "reload").mockImplementation(() => undefined);

        readAnchor("01ANCHOR", 3);

        expect(reload).toHaveBeenCalledWith(
            expect.objectContaining({ only: ["anchoredComments"], data: { anchor: "01ANCHOR", revision: 3 } }),
        );
        reload.mockRestore();
    });

    it("reads the feedback choices alone when the menu opens", () => {
        const reload = vi.spyOn(router, "reload").mockImplementation(() => undefined);

        openFeedback();

        expect(reload).toHaveBeenCalledWith(expect.objectContaining({ only: ["feedbackChoices"] }));
        reload.mockRestore();
    });
});
