// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";

const sent: string[] = [];

type Sending = { onSuccess: () => void; onError: (errors: Record<string, string>) => void };

const post = vi.fn((_url: string, options: Sending) => options.onSuccess());

vi.mock("@inertiajs/vue3", async (importOriginal) => ({
    ...(await importOriginal<object>()),
    useForm: (data: { answer: string; verdict?: string }) => ({
        ...data,
        errors: {},
        processing: false,
        transform() {
            return this;
        },
        post(url: string, options: Sending) {
            sent.push("verdict" in this ? `${this.verdict}: ${this.answer}` : this.answer);
            post(url, options);
        },
        reset: vi.fn(),
    }),
}));

const { default: QuestionAnswer } = await import("./QuestionAnswer.vue");

const question = {
    context: "Postgres or SQLite.",
    answer: null,
    answeredBy: null,
    answererName: null,
    answerUrl: "/actions/AnswerQuestionCommand/q1",
    isOpen: true,
    choices: [],
    takesSeveral: false,
    shows: [],
    isJudged: false,
    version: 1,
    versionLabel: "Version 1",
    earlier: [],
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

    it("shows the answer of a question already answered, and who gave it", () => {
        const answered = {
            ...question,
            answer: "Postgres",
            answeredBy: "Answered by Ada",
            answererName: "Ada Lovelace",
            isOpen: false,
        };
        const body = mount(QuestionAnswer, { props: { question: answered } });

        expect(body.find("[data-question-answer-form]").exists()).toBe(false);
        expect(body.get("[data-question-answer]").text()).toBe("Postgres");
        expect(body.get("[data-question-answered-by]").text()).toContain("Answered by Ada");
        expect(body.get("[data-question-answered-by]").text()).toContain("AL");
    });

    it("locks the choices with the chosen one marked once somebody answered", () => {
        const answered = { ...question, choices: CHOICES, answer: "SQLite", isOpen: false };
        const inputs = mount(QuestionAnswer, { props: { question: answered } }).findAll<HTMLInputElement>("input");

        expect(inputs.map(({ element }) => [element.checked, element.disabled])).toEqual([
            [false, true],
            [true, true],
        ]);
    });

    it("keeps what was typed readable when somebody else answered first", async () => {
        const open = { ...question, answerUrl: "/actions/AnswerQuestionCommand/late" };

        post.mockImplementationOnce((_url, options) => options.onError({ closed: "Question 1 is closed." }));

        const body = mount(QuestionAnswer, { props: { question: open } });

        await body.get("textarea").setValue("My own words.");
        await body.get("[data-question-answer-form]").trigger("submit");

        expect(body.emitted("changed")).toHaveLength(1);

        await body.setProps({ question: { ...open, answer: "Postgres", isOpen: false } });

        expect(body.get("[data-question-unsent]").text()).toBe("My own words.");
    });

    it("asks for a reason before what is shown is denied", async () => {
        const shows = [{ name: "Plan", type: "document" as const, href: "/documents/d1", width: null, height: null }];
        const body = mount(QuestionAnswer, { props: { question: { ...question, shows, isJudged: true } } });

        await body.get("[data-question-deny]").trigger("click");

        expect(body.get("[data-question-denial] button[type=submit]").attributes("disabled")).toBeDefined();

        await body.get("textarea").setValue("Too long.");
        await body.get("[data-question-denial]").trigger("submit");

        expect(sent).toEqual(["denied: Too long."]);
    });

    it("shows an earlier version only to read", async () => {
        const earlier = [{ number: 1, label: "Version 1 · Denied", shows: [], reason: "Too dark.", deniedBy: null }];
        const versioned = { ...question, isJudged: true, version: 2, versionLabel: "Version 2", earlier };
        const body = mount(QuestionAnswer, { props: { question: versioned } });

        expect(body.find("[data-question-accept]").exists()).toBe(true);

        body.findComponent({ name: "QuietSelect" }).vm.$emit("update:modelValue", 1);
        await body.vm.$nextTick();

        expect(body.find("[data-question-accept]").exists()).toBe(false);
        expect(body.get("[data-question-earlier-reason]").text()).toBe("Too dark.");
    });
});
