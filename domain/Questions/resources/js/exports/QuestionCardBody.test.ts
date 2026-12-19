// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";

const post = vi.fn((_url: string, options: { onSuccess: () => void }) => options.onSuccess());

vi.mock("@inertiajs/vue3", () => ({
    useForm: (data: Record<string, unknown>) => ({ ...data, errors: {}, processing: false, post, reset: vi.fn() }),
}));

const { default: QuestionCardBody } = await import("./QuestionCardBody.vue");

const card = {
    label: "Question 7",
    title: "Which database?",
    icon: "help" as const,
    badge: { label: "Waiting for an answer", tone: "warn" as const },
    status: "waiting" as const,
    href: "/questions/q1",
    body: { owner: "Questions", path: "exports/QuestionCardBody" },
    context: "Postgres or SQLite.",
    answer: null,
    answerUrl: "/actions/AnswerQuestionCommand/q1",
    contextMenu: { mark: "record/question:q1" },
    mark: null,
};

describe("QuestionCardBody", () => {
    beforeEach(() => {
        post.mockClear();
    });

    it("sends the answer to an open question and says that the question changed", async () => {
        const body = mount(QuestionCardBody, { props: { card } });

        await body.get("[data-question-answer-form]").trigger("submit");

        expect(post).toHaveBeenCalledWith("/actions/AnswerQuestionCommand/q1", expect.anything());
        expect(body.emitted("changed")).toHaveLength(1);
    });

    it("shows the answer of a question already answered", () => {
        const answered = { ...card, answer: "Postgres", status: "ended" as const };
        const body = mount(QuestionCardBody, { props: { card: answered } });

        expect(body.find("[data-question-answer-form]").exists()).toBe(false);
        expect(body.get("[data-question-answer]").text()).toBe("Postgres");
    });
});
