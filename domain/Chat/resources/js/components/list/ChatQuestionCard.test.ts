// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";

const post = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    useForm: (data: Record<string, unknown>) => ({ ...data, errors: {}, processing: false, post, reset: vi.fn() }),
}));

const { default: ChatQuestionCard } = await import("./ChatQuestionCard.vue");

const question = {
    number: 7,
    title: "Which database?",
    context: "Postgres or SQLite.",
    answer: null,
    isOpen: true,
    answerUrl: "/chats/c1/questions/q1/answer",
};

describe("ChatQuestionCard", () => {
    it("asks an open question with a field to answer it in place", async () => {
        const card = mount(ChatQuestionCard, { props: { question } });

        expect(card.text()).toContain("Which database?");
        await card.get("[data-chat-question-form]").trigger("submit");

        expect(post).toHaveBeenCalledWith("/chats/c1/questions/q1/answer", expect.anything());
    });

    it("shows the answer of a question already answered", () => {
        const card = mount(ChatQuestionCard, {
            props: { question: { ...question, answer: "Postgres", isOpen: false } },
        });

        expect(card.find("[data-chat-question-form]").exists()).toBe(false);
        expect(card.get("[data-chat-question-answer]").text()).toBe("Postgres");
    });
});
