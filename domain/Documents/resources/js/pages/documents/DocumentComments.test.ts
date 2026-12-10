// @vitest-environment happy-dom
import { router } from "@inertiajs/vue3";
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { TextCommentView } from "@generated/types/comments";
import type { DocumentBodyData, DocumentCommentContextData, DocumentFeedbackSectionData } from "@generated/types/documents";
import DocumentComments from "./DocumentComments.vue";
import { lineDraftId } from "@domain/documents/components/display/lineComments";

type Props = {
    documentText: DocumentBodyData;
    commentContext: DocumentCommentContextData;
    annotations: TextCommentView[];
    feedbackChoices?: DocumentFeedbackSectionData;
};

function part(overrides: Partial<Props> = {}): Props {
    return {
        documentText: {
            revision: "3",
            blocks: [1, 2, 3, 4].map((line) => ({
                type: "paragraph",
                text: `Line ${line}`,
                html: `Line ${line}`,
                firstLine: line,
                lastLine: line,
            })),
        },
        commentContext: { commentAddress: "/comments", comments: { target: "doc 7", version: "3" } },
        annotations: [],
        ...overrides,
    };
}

function annotation(id: string, line: number): TextCommentView {
    return {
        type: "text",
        target: { id: "d", type: "doc", number: "7" } as unknown as TextCommentView["target"],
        comment: { id, authorType: "user", authorId: "1", authorLabel: "U", createdAt: "", body: id, bodyHtml: id },
        anchor: {
            versionId: "v",
            versionLabel: "3",
            type: "lines",
            sectionNumber: null,
            firstLine: line,
            lastLine: line,
            quote: null,
            startOffset: null,
            endOffset: null,
        },
    };
}

function mountPart(props: Props) {
    return mount(DocumentComments, { props, attachTo: document.body });
}

describe("the document comments", () => {
    it("selects blocks by a click, Shift extending, and comments with the bar under the last selected block", async () => {
        const view = mountPart(part());

        await view.get('[data-line="2"]').trigger("click");
        await view.get('[data-line="3"]').trigger("click", { shiftKey: true });
        await view.get('[data-line="3"]').trigger("keydown", { key: "c" });

        const bar = view.get('[role="group"][aria-label="Comment on lines 2–3"]');
        expect(view.get('[data-line="3"]').element.nextElementSibling?.contains(bar.element)).toBe(true);
        view.unmount();
    });

    it("opens the same bar from the keyboard with the Comment key on a block", async () => {
        const view = mountPart(part());

        await view.get('[data-line="1"]').trigger("keydown", { key: "c" });

        expect(view.find('[aria-label="Your comment"]').exists()).toBe(true);
        view.unmount();
    });

    it("names a draft by its revision and range apart from every other", () => {
        expect(lineDraftId("doc 7", "3", 2, 3)).toBe(lineDraftId("doc 7", "3", 2, 3));
        expect(lineDraftId("doc 7", "3", 2, 3)).not.toBe(lineDraftId("doc 7", "4", 2, 3));
        expect(lineDraftId("doc 7", "3", 2, 3)).not.toBe(lineDraftId("doc 7", "3", 2, 4));
    });

    it("keeps the text of a failed send and offers Retry for the same revision and range", async () => {
        const send = vi.spyOn(router, "post").mockImplementation((_url, _data, options) => {
            options?.onNetworkError?.(new Error("offline") as never);
        });
        const view = mountPart(part());

        await view.get('[data-line="2"]').trigger("click");
        await view.get('[data-line="2"]').trigger("keydown", { key: "c" });
        await view.get("textarea").setValue("Why this?");
        const sendButton = view.findAll("button").find((button) => button.text() === "Send");
        await sendButton?.trigger("click");

        expect(view.get("textarea").element.value).toBe("Why this?");
        expect(send.mock.calls[0][2]).toMatchObject({ only: [], preserveState: true });
        const retry = view.findAll("button").find((button) => button.text() === "Retry");
        expect(retry?.exists()).toBe(true);

        await retry?.trigger("click");
        expect(send).toHaveBeenCalledTimes(2);
        expect(send.mock.calls[1][1]).toMatchObject({ version: "3", first_line: 2, last_line: 2, body: "Why this?" });
        expect(send.mock.calls[1][1]).toEqual(send.mock.calls[0][1]);
        send.mockRestore();
        view.unmount();
    });

    it("draws a thread for each annotation under the block its last line is in, with no Reply or chat", () => {
        const view = mountPart(part({ annotations: [annotation("One", 1), annotation("Two", 3)] }));
        const threads = view.findAll('[role="group"]');

        expect(threads).toHaveLength(2);
        expect(threads[0].text()).toContain("One");
        expect(threads[1].text()).toContain("Two");
        expect(view.findAll("button").some((button) => button.text() === "Reply")).toBe(false);
        view.unmount();
    });

    it("asks for the feedback choices when the recipient menu opens, and lists them once they are installed", async () => {
        const reload = vi.spyOn(router, "reload").mockImplementation(() => undefined);
        const view = mountPart(part());
        await view.get('[data-line="1"]').trigger("keydown", { key: "c" });

        await view.get('[aria-haspopup="menu"]').trigger("click");
        expect(reload).toHaveBeenCalledWith(expect.objectContaining({ only: ["feedbackChoices"] }));
        view.unmount();

        const withChoices = mountPart(
            part({ feedbackChoices: { recipients: [{ id: "r", name: "Agent 1" }], address: "/feedback" } }),
        );
        await withChoices.get('[data-line="1"]').trigger("keydown", { key: "c" });
        await withChoices.get('[aria-haspopup="menu"]').trigger("click");
        expect(withChoices.text()).toContain("Agent 1");
        withChoices.unmount();
        reload.mockRestore();
    });
});
