// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";

const sent: string[] = [];

const post = vi.fn((_url: string, options: { onSuccess: () => void }) => options.onSuccess());

vi.mock("@inertiajs/vue3", () => ({
    useForm: (data: { answer: string }) => ({
        ...data,
        errors: {},
        processing: false,
        post(url: string, options: { onSuccess: () => void }) {
            sent.push(this.answer);
            post(url, options);
        },
        reset: vi.fn(),
    }),
}));

const { default: QuestionAnswer } = await import("./QuestionAnswer.vue");

const question = {
    context: "Postgres or SQLite.",
    answer: null,
    answerUrl: "/actions/AnswerQuestionCommand/q1",
    isOpen: true,
    choices: [],
    takesSeveral: false,
};

const CHOICES = [
    { label: "Postgres", note: "One more service." },
    { label: "SQLite", note: null },
];

const SHORT = [
    { label: "All of them", note: null },
    { label: "Only production", note: null },
];

describe("QuestionAnswer", () => {
    beforeEach(() => {
        post.mockClear();
        sent.length = 0;
    });

    it("sends the answer to an open question and says that the question changed", async () => {
        const body = mount(QuestionAnswer, { props: { question } });

        await body.get("textarea").setValue("Postgres.");
        await body.get("[data-question-answer-form]").trigger("submit");

        expect(sent).toEqual(["Postgres."]);
        expect(post).toHaveBeenCalledWith("/actions/AnswerQuestionCommand/q1", expect.anything());
        expect(body.emitted("changed")).toHaveLength(1);
    });

    it("sends the one choice made last, which empties the field, and own words in place of a choice", async () => {
        const body = mount(QuestionAnswer, { props: { question: { ...question, choices: CHOICES } } });
        const inputs = body.findAll<HTMLInputElement>("input[type=radio]");

        const field = body.get<HTMLTextAreaElement>("textarea");

        await inputs[0].setValue(true);
        await field.setValue("Neither.");

        expect(inputs[0].element.checked).toBe(false);

        await inputs[1].setValue(true);

        expect(field.element.value).toBe("");

        await body.get("[data-question-answer-form]").trigger("submit");
        await inputs[0].setValue(true);
        await field.setValue("Neither.");
        await body.get("[data-question-answer-form]").trigger("submit");

        expect(sent).toEqual(["SQLite", "Neither."]);
    });

    it("answers with one press when it offers a few short choices", async () => {
        const body = mount(QuestionAnswer, { props: { question: { ...question, choices: SHORT } } });

        expect(body.find("textarea").exists()).toBe(false);

        await body.get('[data-question-choice="Only production"]').trigger("click");

        expect(sent).toEqual(["Only production"]);
        expect(body.emitted("changed")).toHaveLength(1);
    });

    it.each([
        ["many choices", { choices: ["One", "Two", "Three", "Four"].map((label) => ({ label, note: null })) }],
        ["a long choice", { choices: [{ label: "Every error of every server there is", note: null }] }],
        ["several answers", { choices: SHORT, takesSeveral: true }],
    ])("stays a list with a button for %s", (_name, asked) => {
        const body = mount(QuestionAnswer, { props: { question: { ...question, ...asked } } });

        expect(body.find("[data-question-buttons]").exists()).toBe(false);
        expect(body.find("[data-question-answer-form]").exists()).toBe(true);
    });

    it("sends several choices each on a line of its own", async () => {
        const several = { ...question, choices: CHOICES, takesSeveral: true };
        const body = mount(QuestionAnswer, { props: { question: several } });

        for (const input of body.findAll<HTMLInputElement>("input[type=checkbox]")) await input.setValue(true);

        await body.get("[data-question-answer-form]").trigger("submit");

        expect(sent).toEqual(["- Postgres\n- SQLite"]);
    });

    it("shows the answer of a question already answered", () => {
        const answered = { ...question, answer: "Postgres", isOpen: false };
        const body = mount(QuestionAnswer, { props: { question: answered } });

        expect(body.find("[data-question-answer-form]").exists()).toBe(false);
        expect(body.get("[data-question-answer]").text()).toBe("Postgres");
    });
});
