// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { reactive } from "vue";
import type { QuestionEntryData } from "@generated/types/chat";
import QuestionCard from "./QuestionCard.vue";

const route = { url: "/chat/answers", method: "post" };
const submit = vi.fn();
const answer = reactive({
    questionId: "question-1",
    answer: "",
    processing: false,
    errors: {} as { answer?: string },
});

vi.mock("@inertiajs/vue3", () => ({ useForm: () => ({ ...answer, errors: answer.errors, submit }) }));
vi.mock("@generated/routes/chat", () => ({ replyToQuestion: () => route }));

describe("QuestionCard", () => {
    it.each(["choice", "open"])("uses a local form and shows errors for a %s answer", async (type) => {
        const question: QuestionEntryData = {
            id: "question-1",
            text: "Which record?",
            type,
            options: ["The draft"],
            target: "owner",
            answer: null,
            canAnswer: true,
        };
        answer.errors.answer = "That answer is no longer available.";
        const card = mount(QuestionCard, {
            props: { question, askedBy: "Writer", time: "just now", conversationProp: "chat" },
        });

        if (type === "choice") {
            await card.get("button").trigger("click");
        } else {
            await card.get("textarea").setValue("The draft");
            await card.get("form").trigger("submit");
        }

        expect(submit).toHaveBeenLastCalledWith(
            route,
            expect.objectContaining({
                only: ["chat"],
                errorBag: "question:question-1",
            }),
        );
        expect(card.get("[role=alert]").text()).toContain("That answer is no longer available.");
    });
});
