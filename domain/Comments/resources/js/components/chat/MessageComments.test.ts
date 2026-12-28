// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h, nextTick } from "vue";
import type { MessageCommentsData, PanelCommentData } from "@generated/types/comments";
import { standInForm, type SubmittedForm } from "@shared/testing/inertiaForms";

const submitted: SubmittedForm[] = [];

vi.mock("@inertiajs/vue3", async (importOriginal) => ({
    ...(await importOriginal<typeof import("@inertiajs/vue3")>()),
    useForm: standInForm(submitted),
}));

const { default: MessageComments } = await import("./MessageComments.vue");
const { default: CommentOffer } = await import("./CommentOffer.vue");
const { openedKey } = await import("../../openComment");
const { writtenOnMessage } = await import("../../messageComment");

function comment(key: string, messageId: string): PanelCommentData {
    return {
        key,
        messageId,
        authorName: "Ada",
        time: "2026-12-21T10:00:00Z",
        text: `Text of ${key}`,
        html: `<p>Text of ${key}</p>`,
        quote: "the files",
        quoteBefore: null,
        quoteAfter: null,
        quoteStart: null,
        isResolved: false,
        delivery: null,
        replyHref: `/comments/${key}/replies`,
        resolveHref: `/comments/${key}/resolve`,
        reopenHref: `/comments/${key}/reopen`,
    };
}

const Page = defineComponent({
    props: { comments: { type: Array as () => PanelCommentData[], required: true } },
    setup: (props) => () =>
        ["m1", "m2"].map((id) => {
            const text = `Copy the files of ${id} first.`;
            const extension = {
                title: "Comments",
                comments: { comments: props.comments, sendHref: "/comments" },
            } as unknown as MessageCommentsData;

            return h("article", { id: `message-${id}`, class: "relative" }, [
                h("div", { "data-message-text": "" }, [h("p", text)]),
                h(MessageComments, { extension, message: { id, text } }),
            ]);
        }),
});

function markedIn(messageId: string): (string | null)[] {
    return [...document.querySelectorAll(`#message-${messageId} [data-comment-keys]`)].map((mark) => mark.textContent);
}

async function settle(): Promise<void> {
    for (let turn = 0; turn < 4; turn++) await nextTick();
}

beforeEach(() => {
    submitted.length = 0;
    openedKey.value = null;
    writtenOnMessage.value = null;
});

afterEach(() => document.body.replaceChildren());

describe("the comments on the messages of a chat", () => {
    it("marks the words only in the message the comment is about", async () => {
        const view = mount(Page, { props: { comments: [comment("one", "m2")] }, attachTo: document.body });
        await settle();

        expect(markedIn("m1")).toEqual([]);
        expect(markedIn("m2")).toEqual(["the files"]);

        view.unmount();
    });

    it("starts a comment on the words chosen in a message, and sends it with the message", async () => {
        const view = mount(Page, { props: { comments: [] }, attachTo: document.body });
        const offer = mount(CommentOffer, { props: { message: { id: "m1" } }, attachTo: document.body });
        const words = document.querySelector("#message-m1 p")!.firstChild!;
        const range = document.createRange();

        await settle();
        range.setStart(words, 5);
        range.setEnd(words, 14);
        window.getSelection()?.removeAllRanges();
        window.getSelection()?.addRange(range);

        await offer.get("[data-comment-message]").trigger("click");
        await settle();

        expect(offer.emitted("taken")).toHaveLength(1);
        expect(markedIn("m1")).toEqual(["the files"]);
        expect(markedIn("m2")).toEqual([]);

        await view.get("textarea").setValue("Which files?");
        await view.get("form").trigger("submit");

        expect(submitted[0].url).toBe("/comments");
        expect(submitted[0].data).toMatchObject({ messageId: "m1", text: "Which files?", quote: "the files" });

        offer.unmount();
        view.unmount();
    });

    it("takes the highlight off the words once the comment on them is cancelled", async () => {
        const view = mount(Page, { props: { comments: [] }, attachTo: document.body });

        await settle();
        writtenOnMessage.value = { messageId: "m1", words: { words: "the files", before: "", after: "", start: null } };
        await settle();

        expect(markedIn("m1")).toEqual(["the files"]);

        document.dispatchEvent(new KeyboardEvent("keydown", { key: "Escape", bubbles: true }));
        await settle();

        expect(view.find("textarea").exists()).toBe(false);
        expect(markedIn("m1")).toEqual([]);

        view.unmount();
    });

    it("places the card again once it has grown", async () => {
        let grow = (): void => {};

        vi.stubGlobal(
            "ResizeObserver",
            class {
                constructor(callback: () => void) {
                    grow = callback;
                }

                observe(): void {}

                disconnect(): void {}
            },
        );

        const lines = [new DOMRect(0, 0, 80, 10)] as unknown as DOMRectList;
        const reader = document.body.appendChild(document.createElement("div"));

        reader.dataset.readerScroll = "";
        vi.spyOn(Element.prototype, "getClientRects").mockReturnValue(lines);

        const view = mount(Page, { props: { comments: [] }, attachTo: reader });

        await settle();
        writtenOnMessage.value = { messageId: "m2", words: { words: "the files", before: "", after: "", start: null } };
        await settle();

        const card = view.get<HTMLElement>("[data-comment-card]").element;
        const roomIn = () => document.querySelector<HTMLElement>("#message-m2 [aria-hidden='true']")?.style.height;

        expect(roomIn()).toBe("16px");

        vi.spyOn(card, "offsetHeight", "get").mockReturnValue(140);
        grow();
        await settle();

        expect(roomIn()).toBe("156px");

        view.unmount();
        vi.restoreAllMocks();
        vi.unstubAllGlobals();
    });

    it("offers nothing for words that are being typed", () => {
        const offer = mount(CommentOffer, { props: { message: null } });

        expect(offer.find("button").exists()).toBe(false);
    });
});
