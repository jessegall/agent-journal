// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, expect, it, vi } from "vitest";
import { defineComponent, h } from "vue";
import type { PanelCommentData } from "@generated/types/comments";
import { provideEditorWords } from "@shared/editorWords";
import { standInForm } from "@shared/testing/inertiaForms";

vi.mock("@inertiajs/vue3", async (importOriginal) => ({
    ...(await importOriginal<typeof import("@inertiajs/vue3")>()),
    useForm: standInForm([]),
}));

const { default: CommentList } = await import("./CommentList.vue");

const COMMENT: PanelCommentData = {
    key: "one",
    messageId: null,
    authorName: "Ada",
    time: "2026-12-21T10:00:00Z",
    text: "Which files?",
    html: "<p>Which files?</p>",
    quote: "the files",
    quoteBefore: "Copy",
    quoteAfter: null,
    quoteStart: 5,
    replyHref: "/reply",
    resolveHref: "/resolve",
    reopenHref: null,
    isResolved: false,
    delivery: null,
};

afterEach(() => (window.location.hash = ""));

it("goes to the words the address names once it opens beside the text", () => {
    const show = vi.fn();

    window.location.hash = "#words-one";
    mount(
        defineComponent({
            setup() {
                provideEditorWords(show);

                return () => h(CommentList, { comments: { comments: [COMMENT], sendHref: "/comments" } });
            },
        }),
    );

    expect(show).toHaveBeenCalledExactlyOnceWith({ words: "the files", before: "Copy", after: "", start: 5 });
});
