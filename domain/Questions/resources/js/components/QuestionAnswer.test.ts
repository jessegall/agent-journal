// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";

const post = vi.fn((_url: string, options: { onSuccess: () => void }) => options.onSuccess());

vi.mock("@inertiajs/vue3", () => ({
    useForm: (data: Record<string, unknown>) => ({ ...data, errors: {}, processing: false, post, reset: vi.fn() }),
}));

const { default: QuestionAnswer } = await import("./QuestionAnswer.vue");

const question = {
    context: "Postgres or SQLite.",
    answer: null,
    answerUrl: "/actions/AnswerQuestionCommand/q1",
    isOpen: true,
};

describe("QuestionAnswer", () => {
    beforeEach(() => {
        post.mockClear();
    });

    it("sends the answer to an open question and says that the question changed", async () => {
        const body = mount(QuestionAnswer, { props: { question } });

        await body.get("[data-question-answer-form]").trigger("submit");

        expect(post).toHaveBeenCalledWith("/actions/AnswerQuestionCommand/q1", expect.anything());
        expect(body.emitted("changed")).toHaveLength(1);
    });

    it("shows the answer of a question already answered", () => {
        const answered = { ...question, answer: "Postgres", isOpen: false };
        const body = mount(QuestionAnswer, { props: { question: answered } });

        expect(body.find("[data-question-answer-form]").exists()).toBe(false);
        expect(body.get("[data-question-answer]").text()).toBe("Postgres");
    });
});
