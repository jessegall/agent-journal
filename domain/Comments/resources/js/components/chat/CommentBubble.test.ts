// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import { nextTick } from "vue";
import { openedKey } from "../../openComment";
import CommentBubble from "./CommentBubble.vue";

vi.stubGlobal(
    "ResizeObserver",
    class {
        observe() {}
        disconnect() {}
    },
);

type Entry = InstanceType<typeof CommentBubble>["$props"]["entries"][number];
type Said = Entry["moment"]["comment"];

function said(key: string, authorName: string, text: string, replyHref: string | null = null): Said {
    return {
        key,
        authorName,
        time: "2026-12-21T10:46:00+00:00",
        text,
        html: `<p>${text}</p>`,
        quote: null,
        quoteBefore: null,
        quoteAfter: null,
        quoteStart: null,
        messageId: null,
        replyHref,
        resolveHref: null,
        reopenHref: null,
        isResolved: false,
        delivery: null,
    };
}

function talk(id: string, question: string, replies: string[], replyHref: string | null = "/reply"): Entry {
    return {
        id,
        href: null,
        moment: {
            component: { owner: "Comments", path: "components/chat/CommentBubble" },
            about: "plan:4",
            label: "Comment",
            title: "Plan 4 · Close the station",
            icon: "flag",
            href: "/plans/4",
            comment: said(`asked-${id}`, "Alma Reyes", question, replyHref),
            isUserComment: true,
            replies: replies.map((text, index) => said(`${id}-${index}`, "Juniper", text)),
        },
    };
}

const stubs = { Link: { props: ["href"], template: '<a :href="href"><slot /></a>' } };

const bubbleOf = (...entries: Entry[]) => mount(CommentBubble, { props: { entries }, global: { stubs } });

it("shows the record once, with each comment and its replies", () => {
    const wrapper = bubbleOf(
        talk("1", "Who takes them down?", ["The night run."]),
        talk("2", "And the locks?", ["They stay."]),
    );

    expect(wrapper.findAll("[data-comment-record]")).toHaveLength(1);
    expect(wrapper.findAll("[data-comment-talk]").map((part) => part.text())).toEqual([
        expect.stringMatching(/Alma Reyes.*Who takes them down\?.*Juniper.*The night run\./s),
        expect.stringMatching(/And the locks\?.*They stay\./s),
    ]);
});

it("shows the last three of many replies, with a button for the rest", async () => {
    const wrapper = bubbleOf(talk("1", "Which?", ["one", "two", "three", "four", "five"]));

    expect(wrapper.text()).not.toContain("two");
    expect(wrapper.text()).toContain("five");

    const more = wrapper.get("[data-more-answers]");

    expect(more.text()).toBe("Show 2 more");
    await more.trigger("click");
    expect(wrapper.text()).toContain("two");
});

it("says that no reply came yet or that the talk is resolved, and opens it beside the chat", async () => {
    const waiting = talk("1", "Who?", []);
    const wrapper = bubbleOf(waiting);

    try {
        expect(wrapper.get("[data-comment-state]").text()).toBe("No reply yet");

        const comment = { ...waiting.moment.comment, isResolved: true };

        await wrapper.setProps({ entries: [{ ...waiting, moment: { ...waiting.moment, comment } }] });
        expect(wrapper.get("[data-comment-state]").text()).toBe("Resolved");
        expect(wrapper.find("[data-comment-reply]").exists()).toBe(true);

        const open = wrapper.get("[data-comment-open]");

        expect(open.attributes("href")).toBe("/plans/4");
        await open.trigger("click");
        expect(openedKey.value).toBe("asked-1");
    } finally {
        wrapper.unmount();
        openedKey.value = null;
    }
});

it("opens a field on a click, closes it on Escape and keeps what was written", async () => {
    const wrapper = bubbleOf(talk("1", "Who?", []));

    await wrapper.get("[data-comment-reply]").trigger("click");
    await nextTick();

    const field = wrapper.get("textarea");

    await field.setValue("The night run.");
    await field.trigger("keydown", { key: "Escape" });

    expect(wrapper.find("textarea").exists()).toBe(false);
    expect(wrapper.get("[data-comment-reply]").text()).toBe("The night run.");

    await wrapper.get("[data-comment-reply]").trigger("click");
    expect((wrapper.get("textarea").element as HTMLTextAreaElement).value).toBe("The night run.");
});

it("gives no field to someone who may not reply", () => {
    const wrapper = bubbleOf(talk("1", "Who?", [], null));

    expect(wrapper.find("[data-comment-reply]").exists()).toBe(false);
});
