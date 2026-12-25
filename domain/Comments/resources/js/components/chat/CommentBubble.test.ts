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

function answer(id: string, question: string, text: string): Entry {
    return {
        id,
        at: "2026-12-21T10:46:00+00:00",
        href: null,
        mark: null,
        moment: {
            component: { owner: "Comments", path: "components/chat/CommentBubble" },
            about: "plan:4",
            label: "Comment",
            title: "Plan 4 · Close the station",
            icon: "flag",
            href: "/plans/4",
            comment: { id: `asked-${id}`, writerName: "Alma Reyes", text: question, quote: null },
            isUserComment: false,
            isResolved: false,
            answer: { id, writerName: "Juniper", text, quote: null },
        },
    };
}

const stubs = { Link: { props: ["href"], template: '<a :href="href"><slot /></a>' } };

it("shows the record once, with each comment and its answer", () => {
    const wrapper = mount(CommentBubble, {
        props: {
            entries: [
                answer("1", "Who takes them down?", "The night run."),
                answer("2", "And the locks?", "They stay."),
            ],
        },
        global: { stubs },
    });

    expect(wrapper.findAll("[data-comment-record]")).toHaveLength(1);
    expect(wrapper.get("[data-comment-record]").text()).toBe("Plan 4 · Close the station");
    expect(wrapper.findAll("[data-comment-answer]").map((part) => part.text())).toEqual([
        expect.stringMatching(/Alma Reyes.*Who takes them down\?.*Juniper.*The night run\./s),
        expect.stringMatching(/And the locks\?.*They stay\./s),
    ]);
});

it("shows a folded user comment on the right, opens it beside the chat, and fills in the answer when it arrives", async () => {
    const text = "Please remind everyone.\nInclude the time.\nSay where to meet.\nUse the new address.";
    const answered = answer("1", text, "The reminder is ready.");
    const reply = { ...answered.moment, isUserComment: true };
    const own = { ...answered, href: "/chats/talk/plans/4", moment: { ...reply, answer: null } };

    const width = vi.spyOn(HTMLElement.prototype, "clientWidth", "get").mockReturnValue(320);
    const height = vi.spyOn(HTMLElement.prototype, "clientHeight", "get").mockReturnValue(60);
    const scroll = vi.spyOn(HTMLElement.prototype, "scrollHeight", "get").mockReturnValue(80);

    const wrapper = mount(CommentBubble, { props: { entries: [own] }, global: { stubs } });

    try {
        await nextTick();

        expect(wrapper.get("[data-comment-bubble]").classes()).toContain("self-end");
        expect(wrapper.get("[data-comment-no-answer]").text()).toBe("No reply yet");
        await wrapper.setProps({ entries: [{ ...own, moment: { ...own.moment, isResolved: true } }] });
        expect(wrapper.get("[data-comment-no-answer]").text()).toBe("Resolved");
        const words = wrapper.get("[data-comment-text]");
        expect(words.classes()).toContain("line-clamp-3");
        await wrapper.get("[data-comment-more]").trigger("click");
        expect(words.classes()).not.toContain("line-clamp-3");
        await wrapper.get("[data-comment-more]").trigger("click");
        expect(words.classes()).toContain("line-clamp-3");

        const open = wrapper.get("[data-comment-open]");
        expect(open.attributes("href")).toBe(own.href);
        await open.trigger("click");
        expect(openedKey.value).toBe(reply.comment.id);

        await wrapper.setProps({ entries: [{ ...own, moment: reply }] });
        expect(wrapper.find("[data-comment-no-answer]").exists()).toBe(false);
        expect(wrapper.get("[data-comment-answer]").text()).toContain("Juniper");
        expect(wrapper.findAll("[data-comment-text]").map((part) => part.text())).toEqual([
            text,
            "The reminder is ready.",
        ]);
    } finally {
        wrapper.unmount();
        openedKey.value = null;
        width.mockRestore();
        height.mockRestore();
        scroll.mockRestore();
    }
});
