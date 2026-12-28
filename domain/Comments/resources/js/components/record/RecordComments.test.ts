// @vitest-environment happy-dom
import { mount, type VueWrapper } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { nextTick } from "vue";
import type { PanelCommentData, RecordCommentsData } from "@generated/types/comments";
import { standInForm, type SubmittedForm } from "@shared/testing/inertiaForms";

const submitted: SubmittedForm[] = [];

vi.mock("@inertiajs/vue3", async (importOriginal) => ({
    ...(await importOriginal<typeof import("@inertiajs/vue3")>()),
    useForm: standInForm(submitted),
}));

const { default: RecordComments } = await import("./RecordComments.vue");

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
        replyHref: `/comments/${key}/replies`,
        resolveHref: `/comments/${key}/resolve`,
        reopenHref: `/comments/${key}/reopen`,
        isResolved: false,
        delivery: null,
        ...changes,
    };
}

function partOf(comments: PanelCommentData[]): RecordCommentsData {
    return {
        component: { owner: "Comments", path: "components/record/RecordComments" },
        link: null,
        actionKey: "comments.comment-form",
        comments: { comments, sendHref: "/comments" },
    };
}

function show(comments: PanelCommentData[], text: HTMLElement | null = null): void {
    view = mount(RecordComments, { props: { part: partOf(comments), text }, attachTo: document.body });
}

function talkKeys(): (string | undefined)[] {
    return view.findAll("[data-talk]").map((talk) => talk.attributes("data-talk"));
}

describe("RecordComments", () => {
    beforeEach(() => {
        submitted.length = 0;
    });

    afterEach(() => view.unmount());

    it("leaves the words and new comments to the record when it stands on a page of its own", async () => {
        const start = comment("one", { quote: "the files", isResolved: true });

        view = mount(RecordComments, {
            props: { part: partOf([start, comment("two", { replyHref: null })]), text: null, isOneTalk: true },
            attachTo: document.body,
        });

        expect(talkKeys()).toEqual(["one"]);
        expect(view.find("textarea").exists()).toBe(false);

        await view.get("[data-comment-words] [role=button]").trigger("click");
        expect(view.emitted("show")).toHaveLength(1);
    });

    it("draws the Markdown of a comment", () => {
        show([comment("one", { text: "**Done:** a list", html: "<p><strong>Done:</strong> a list</p>" })]);

        expect(view.get("[data-comment-words] strong").text()).toBe("Done:");
        expect(view.text()).not.toContain("**");
    });

    it("says who reads a comment, and sends it with the button that comes with the first word", async () => {
        show([]);

        expect(view.find("button[type=submit]").exists()).toBe(false);

        await view.get("textarea").setValue("Leave out the old part.");
        expect(view.find("button[type=submit]").exists()).toBe(true);

        await view.get("form").trigger("submit");
        expect(submitted[0]).toMatchObject({ url: "/comments", data: { text: "Leave out the old part." } });
        expect(view.get("textarea").element.value).toBe("Leave out the old part.");
    });

    it("shows the last talks and leads to the older ones", async () => {
        show(["one", "two", "three", "four", "five"].map((key) => comment(key)));

        expect(talkKeys()).toEqual(["three", "four", "five"]);

        await view.get("[data-older-talks]").trigger("click");
        expect(talkKeys()).toEqual(["one", "two", "three", "four", "five"]);
    });

    it("shows the last of many answers until you ask for the others", async () => {
        const answers = ["a", "b", "c", "d"].map((key) => comment(key, { replyHref: null }));

        show([comment("start"), ...answers]);
        expect(view.findAll("[data-comment-words]")).toHaveLength(3);

        await view.get("[data-more-answers]").trigger("click");
        expect(view.findAll("[data-comment-words]")).toHaveLength(5);
    });

    it("answers a talk below it", async () => {
        show([comment("start")]);
        await view.get("[data-talk-answer]").trigger("click");
        await nextTick();

        const field = view.get("[data-talk] textarea");

        expect(document.activeElement).toBe(field.element);
        await field.setValue("Done.");
        await view.get("[data-talk] form").trigger("submit");

        // On its own, or the next press cuts it off on a slow connection.
        expect(submitted[0]).toMatchObject({
            url: "/comments/start/replies",
            data: { text: "Done." },
            options: { async: true },
        });
    });

    it("leaves a line with Undo where a talk was resolved", async () => {
        show([comment("start")]);
        await view.get("[data-talk-resolve]").trigger("click");

        expect(submitted[0].url).toBe("/comments/start/resolve");
        expect(talkKeys()).toEqual([]);

        await view.get("[data-comment-undo]").trigger("click");
        submitted[1].options.onSuccess?.({ flash: {} });
        await nextTick();

        expect(submitted[1].url).toBe("/comments/start/reopen");
        expect(submitted.map((sent) => sent.options.async)).toEqual([true, true]);
        expect(talkKeys()).toEqual(["start"]);
    });

    it("keeps talks that were dealt with behind a line, from where they open again", async () => {
        show([comment("old", { isResolved: true }), comment("new")]);
        expect(talkKeys()).toEqual(["new"]);

        await view.get("[data-settled-talks]").trigger("click");
        expect(talkKeys()).toEqual(["new", "old"]);

        await view.get("[data-talk-reopen]").trigger("click");
        expect(submitted[0].url).toBe("/comments/old/reopen");
    });

    it("shows how far your newest comment came at the agent", () => {
        show([
            comment("start"),
            comment("mine", {
                replyHref: null,
                delivery: { state: "read", agentName: "Juniper", readAt: "2026-12-21T10:20:00Z" },
            }),
        ]);

        expect(view.get("[data-comment-delivery=read]").text()).toContain("Juniper");
    });

    it("lights the quoted words up in the text", async () => {
        const text = document.createElement("div");

        text.innerHTML = "<p>Copy the files first.</p>";
        show([comment("start", { quote: "the files" })], text);
        await view.get("[data-comment-words] [role=button]").trigger("click");

        expect(text.querySelector(".opened-words")?.textContent).toBe("the files");
    });
});
