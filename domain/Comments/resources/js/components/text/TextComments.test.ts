// @vitest-environment happy-dom
import { mount, type VueWrapper } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h, nextTick } from "vue";
import type { PanelCommentData, TextCommentsData } from "@generated/types/comments";
import { standInForm, type SubmittedForm } from "@shared/testing/inertiaForms";

const submitted: SubmittedForm[] = [];

vi.mock("@inertiajs/vue3", async (importOriginal) => ({
    ...(await importOriginal<typeof import("@inertiajs/vue3")>()),
    useForm: standInForm(submitted),
}));

vi.mock("@layouts/pageComponents", () => ({
    pageComponent: () =>
        defineComponent({
            props: { offer: { type: Object, required: true }, words: { type: String, required: true } },
            emits: ["taken"],
            setup:
                (props, { emit }) =>
                () =>
                    h("button", { "data-offered": props.words, onClick: () => emit("taken") }),
        }),
}));

const { default: TextComments } = await import("./TextComments.vue");
const { default: TextCommentList } = await import("./TextCommentList.vue");
const { openedKey } = await import("../../openComment");

const HTML = "<p>Copy the files first.</p><p>Then copy the files again.</p>";
let text: HTMLElement;
let view: VueWrapper;

function comment(key: string, changes: Partial<PanelCommentData> = {}): PanelCommentData {
    return {
        key,
        messageId: null,
        authorName: "Ada",
        time: "2026-12-21T10:00:00Z",
        text: `Text of ${key}`,
        html: `<p>Text of ${key}</p>`,
        quote: null,
        quoteBefore: null,
        quoteAfter: null,
        quoteStart: null,
        isResolved: false,
        delivery: null,
        replyHref: `/comments/${key}/replies`,
        resolveHref: `/comments/${key}/resolve`,
        reopenHref: `/comments/${key}/reopen`,
        ...changes,
    };
}

function partOf(comments: PanelCommentData[]): TextCommentsData {
    const component = { owner: "comments", path: "none" } as unknown as TextCommentsData["textComponent"];

    return {
        title: "Comments",
        count: comments.length,
        textComponent: component,
        listComponent: component,
        actionKey: "comments.comment-form",
        comments: { comments, sendHref: "/comments" },
        offers: [],
    };
}

const SECOND = comment("second", { quote: "copy the files", quoteBefore: "first. Then" });
const FIRST = comment("first", { quote: "the files", quoteBefore: "Copy", quoteAfter: "first." });
const GONE = comment("gone", { quote: "the photos" });
const WHOLE = comment("whole");

function show(comments: PanelCommentData[]): void {
    view = mount(TextComments, { props: { part: partOf(comments), text }, attachTo: document.body });
}

async function choose(start: number, end: number): Promise<void> {
    const words = text.querySelectorAll("p")[1].firstChild!;
    const range = document.createRange();

    range.setStart(words, start);
    range.setEnd(words, end);
    window.getSelection()?.removeAllRanges();
    window.getSelection()?.addRange(range);
    document.dispatchEvent(new Event("selectionchange"));
    vi.runAllTimers();
    await settle();
}

function marks(): HTMLElement[] {
    return [...text.querySelectorAll<HTMLElement>("[data-comment-keys]")];
}

async function settle(): Promise<void> {
    await nextTick();
    await nextTick();
}

async function press(selector: string): Promise<void> {
    await view.get(selector).trigger("click");
    await settle();
}

describe("TextComments", () => {
    beforeEach(() => {
        submitted.length = 0;
        text = document.createElement("div");
        text.innerHTML = HTML;
        document.body.replaceChildren(text);
    });

    afterEach(() => {
        view.unmount();
        vi.useRealTimers();
    });

    it("opens the talk the address asks for, at its words", async () => {
        window.location.hash = "#words-second";
        show([FIRST, SECOND]);
        await settle();
        window.location.hash = "";

        expect(view.get("[data-comment-card]").text()).toContain("Text of second");
    });

    it("marks the words of each comment and opens its talk with a press, and the arrows go on in the text's order", async () => {
        show([WHOLE, GONE, SECOND, FIRST]);

        expect(marks().map((mark) => mark.dataset.commentKeys)).toEqual(["first", "second"]);

        marks()[0].click();
        await settle();

        expect(view.get("[data-comment-position]").text()).toContain("1");
        expect(view.get("[data-comment-talk]").text()).toContain("Text of first");

        await press("[data-comment-next]");
        expect(view.get("[data-comment-talk]").text()).toContain("Text of second");

        await press("[data-comment-next]");
        expect(view.get("[data-comment-gone]").text()).toContain("the photos");

        await press("[data-comment-before]");
        await press("[data-comment-before]");
        expect(openedKey.value).toBe("first");
    });

    it("closes with Escape, which gives the focus back to the words", async () => {
        show([FIRST]);
        marks()[0].click();
        await settle();

        document.dispatchEvent(new KeyboardEvent("keydown", { key: "Escape", bubbles: true }));
        await settle();

        expect(view.find("[data-comment-card]").exists()).toBe(false);
        expect(document.activeElement).toBe(marks()[0]);
    });

    it("stays open for a press outside while something is typed", async () => {
        show([FIRST]);
        marks()[0].click();
        await settle();
        await view.get("textarea").setValue("Not yet");

        document.body.dispatchEvent(new Event("pointerdown", { bubbles: true }));
        await settle();
        expect(view.find("[data-comment-card]").exists()).toBe(true);

        await view.get("textarea").setValue("");
        document.body.dispatchEvent(new Event("pointerdown", { bubbles: true }));
        await settle();
        expect(view.find("[data-comment-card]").exists()).toBe(false);
    });

    it("takes a resolved talk out of the text and puts it back with Undo", async () => {
        show([FIRST]);
        marks()[0].click();
        await settle();
        await press("[data-comment-resolve]");

        expect(submitted[0].url).toBe("/comments/first/resolve");
        expect(marks()).toHaveLength(0);
        expect(view.find("[data-comment-done]").exists()).toBe(true);

        await press("[data-comment-undo]");
        expect(submitted[1].url).toBe("/comments/first/reopen");

        submitted[1].options.onSuccess?.({ flash: {} });
        await settle();

        expect(marks()).toHaveLength(1);
        expect(view.get("[data-comment-talk]").text()).toContain("Text of first");
    });

    it("offers a comment on chosen words and sends them with what stands around them", async () => {
        vi.useFakeTimers();
        show([]);

        await choose(9, 19);

        expect(view.find("[data-offered]").exists()).toBe(false);

        await press("[data-comment-offer]");

        expect(marks().map((mark) => mark.textContent)).toEqual(["the files"]);
        expect(document.activeElement).toBe(view.get("textarea").element);

        await view.get("textarea").setValue("Which files?");
        await view.get("form").trigger("submit");

        expect(submitted[0].url).toBe("/comments");
        expect(submitted[0].options.async).toBe(true);
        expect(submitted[0].data).toEqual({
            text: "Which files?",
            quote: "the files",
            quoteBefore: "Copy the files first. Then copy ",
            quoteAfter: " again.",
            quoteStart: 32,
        });

        await view.setProps({ part: partOf([FIRST, comment("sent", { quote: "the files", quoteStart: 32 })]) });
        submitted[0].options.onSuccess?.({ flash: {} });
        await settle();

        expect(openedKey.value).toBe("sent");
        expect(view.get("[data-comment-talk]").text()).toContain("Text of sent");
    });
});

describe("what other domains make of chosen words", () => {
    it("stands under Comment with the words, and takes the choice away once it is taken", async () => {
        vi.useFakeTimers();
        show([]);

        const component = { owner: "tasks", path: "offer" };
        const offers = [{ component }] as unknown as TextCommentsData["offers"];

        await view.setProps({ part: { ...partOf([]), offers } });
        await choose(9, 19);

        expect(view.get("[data-offered]").attributes("data-offered")).toBe("the files");

        await press("[data-offered]");

        expect(view.find("[data-offered]").exists()).toBe(false);
        expect(view.find("[data-comment-card]").exists()).toBe(false);
    });
});

describe("TextCommentList", () => {
    it("lists the comments by where their words stand and opens the one that is pressed", async () => {
        text = document.createElement("div");
        text.innerHTML = HTML;
        document.body.replaceChildren(text);
        show([WHOLE, GONE, SECOND, FIRST]);

        const list = mount(TextCommentList, { props: { part: partOf([WHOLE, GONE, SECOND, FIRST]) } });
        const listed = list.findAll("[data-listed-comment]");

        expect(listed.map((item) => item.attributes("data-listed-comment"))).toEqual([
            "first",
            "second",
            "gone",
            "whole",
        ]);

        await listed[1].trigger("click");
        await settle();

        expect(view.get("[data-comment-talk]").text()).toContain("Text of second");
        expect(list.emitted("done")).toHaveLength(1);
        view.unmount();
    });

    it("shows the answers below their comment, and of a long talk the last ones until the rest is opened", async () => {
        const answers = ["one", "two", "three", "four"].map((key) => comment(key, { replyHref: null }));
        const list = mount(TextCommentList, { props: { part: partOf([WHOLE, ...answers]) } });
        const listed = list.get('[data-listed-answers="whole"]');

        expect(listed.findAll("[data-comment-words]")).toHaveLength(2);
        expect(listed.text()).toContain("Text of four");
        expect(listed.text()).not.toContain("Text of one");

        await listed.get("[data-more-answers]").trigger("click");

        expect(listed.findAll("[data-comment-words]")).toHaveLength(4);
        expect(listed.text()).toContain("Text of one");
    });
});
