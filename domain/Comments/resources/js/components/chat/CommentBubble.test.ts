// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import type { ChatEntryData } from "@generated/types/chat";
import CommentBubble from "./CommentBubble.vue";

vi.stubGlobal(
    "ResizeObserver",
    class {
        observe() {}
        disconnect() {}
    },
);

function answer(id: string, question: string, text: string): ChatEntryData {
    return {
        id,
        at: "2026-12-21T10:46:00+00:00",
        author: { name: "Juniper", initials: "J", mark: null },
        moment: {
            title: "Plan 4 · Close the station",
            icon: "flag",
            href: "/plans/4",
            commentId: `asked-${id}`,
            writerName: "Alma Reyes",
            question,
            quote: null,
            answer: text,
        },
    } as unknown as ChatEntryData;
}

it("shows the record once, with each comment and its answer", () => {
    const wrapper = mount(CommentBubble, {
        props: {
            entries: [
                answer("1", "Who takes them down?", "The night run."),
                answer("2", "And the locks?", "They stay."),
            ],
        },
        global: { stubs: { Link: { template: "<a><slot /></a>" } } },
    });

    expect(wrapper.findAll("[data-comment-record]")).toHaveLength(1);
    expect(wrapper.get("[data-comment-record]").text()).toBe("Plan 4 · Close the station");
    expect(wrapper.findAll("[data-comment-answer]").map((part) => part.text())).toEqual([
        expect.stringMatching(/Alma Reyes.*Who takes them down\?.*Juniper.*The night run\./s),
        expect.stringMatching(/And the locks\?.*They stay\./s),
    ]);
});
