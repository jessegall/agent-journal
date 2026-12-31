// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import type { CodeWordsData } from "@generated/types/code";

vi.mock("@inertiajs/vue3", () => ({
    Link: { template: "<a><slot /></a>" },
    router: { reload: vi.fn() },
    usePage: () => ({ props: {} }),
    useForm: () => ({ errors: {}, processing: false, transform: () => ({ post: vi.fn() }) }),
}));

const { default: LineCard } = await import("./LineCard.vue");

function words(key: string, authorName: string, text: string): CodeWordsData {
    return {
        key,
        authorName,
        time: "2026-12-31T08:00:00Z",
        text,
        html: `<p>${text}</p>`,
        path: "web/a.ts",
        isQuestion: false,
        firstLine: 2,
        quote: "two",
        quoteBefore: null,
        quoteAfter: null,
        quoteStart: null,
        replyHref: "/actions/reply",
        resolveHref: "/actions/resolve",
        reopenHref: "/actions/reopen",
    } as CodeWordsData;
}

it("shows the talk with its answers and offers Resolve", async () => {
    const view = mount(LineCard, {
        attachTo: document.body,
        props: {
            talk: {
                key: "c",
                start: words("c", "Ada", "Round this."),
                answers: [words("r", "Nora Vale", "Rounded it.")],
            },
            written: null,
            isResolved: false,
            isGone: false,
            position: 1,
            count: 1,
            values: {},
            chat: { inboxId: "a", label: "Shop", agentName: "Nora Vale" },
            sendHref: "/actions/comment",
            place: {},
            withChat: () => undefined,
        },
    });

    expect(view.get("[data-comment-talk]").text()).toContain("Round this.");
    expect(view.get("[data-comment-talk]").text()).toContain("Rounded it.");

    await view.get("[data-comment-resolve]").trigger("click");

    expect(view.emitted("resolve")).toHaveLength(1);
    view.unmount();
});
