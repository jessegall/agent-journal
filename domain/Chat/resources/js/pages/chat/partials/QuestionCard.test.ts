// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { computed, ref } from "vue";
import type { QuestionEntryData } from "@generated/types/chat";

type Outcome = { onRefused?: (reason: string | null) => void; onUncertain?: () => void };

const route = { url: "/chat/answers", method: "post" };
const sends: Array<{ route: unknown; body: unknown; outcome: Outcome; only: string[] }> = [];
const processing = ref(false);

// The card answers through a mounted keyed form; this one records each send and stays busy until the test settles it.
vi.mock("@shared/keyedPost", () => ({
    useKeyedForm: () => ({
        form: { processing: false, errors: {} },
        uncertain: ref(undefined),
        checkingReceipt: ref(false),
        busy: computed(() => processing.value),
        retry: vi.fn(),
        send: (sent: unknown, body: unknown, outcome: Outcome, only: string[] = []) => {
            processing.value = true;
            sends.push({ route: sent, body, outcome, only });
        },
    }),
}));
vi.mock("@generated/routes/chat", () => ({ replyToQuestion: () => route }));

const { default: QuestionCard } = await import("./QuestionCard.vue");

function question(type: string): QuestionEntryData {
    return {
        id: "question-1",
        text: "Which record?",
        type,
        options: ["The draft"],
        target: "owner",
        answer: null,
        canAnswer: true,
    };
}

describe("QuestionCard", () => {
    beforeEach(() => {
        sends.length = 0;
        processing.value = false;
    });

    it.each(["choice", "open"])("sends a %s answer once through its keyed form and shows its refusal", async (type) => {
        const card = mount(QuestionCard, {
            props: { question: question(type), askedBy: "Writer", time: "just now", conversationProp: "chat" },
        });

        if (type === "choice") {
            await card.get("button").trigger("click");
            await card.get("button").trigger("click");
        } else {
            await card.get("textarea").setValue("The draft");
            await card.get("form").trigger("submit");
            await card.get("form").trigger("submit");
        }

        expect(sends).toHaveLength(1);
        expect(sends[0]).toMatchObject({
            route,
            body: { questionId: "question-1", answer: "The draft" },
            only: ["chat"],
        });

        processing.value = false;
        sends[0].outcome.onRefused?.("That answer is no longer available.");
        await card.vm.$nextTick();
        expect(card.get("[role=alert]").text()).toContain("That answer is no longer available.");
    });

    it("says the answer waits for confirmation when its reply is lost", async () => {
        const card = mount(QuestionCard, {
            props: { question: question("choice"), askedBy: "Writer", time: "just now", conversationProp: "chat" },
        });

        await card.get("button").trigger("click");
        sends[0].outcome.onUncertain?.();
        await card.vm.$nextTick();

        expect(card.get("[role=alert]").text()).toContain("awaiting confirmation");
    });
});
