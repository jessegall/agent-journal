// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { defineComponent, h, reactive, ref } from "vue";
import type { SignInAttemptData } from "@generated/types/accounts";
import type { ChallengeRead } from "./signIn";

type Options = { onError?: () => void; onSuccess?: () => void };
type Outcome = { onRefused?: () => void; onAccepted?: () => void };

const keyedSends = vi.hoisted(() => [] as Array<{ body: unknown; outcome: Outcome }>);

const challengeAnswers: Array<(read: ChallengeRead) => void> = [];
const sent: Options[] = [];
const cancellations = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: {} }),
    useForm: (fields: Record<string, unknown>) => {
        const form = reactive({
            ...fields,
            processing: false,
            errors: {},
            reset(field?: string) {
                if (field === undefined || field === "code") {
                    (form as Record<string, unknown>).code = "";
                }
            },
            clearErrors: () => undefined,
            transform: () => form,
            submit: (_route: unknown, options: Options) => sent.push(options),
        });

        return form;
    },
}));
vi.mock("@shared/keyedPost", async () => {
    const { computed, reactive, shallowRef } = await import("vue");

    return {
        useKeyedForm: () => {
            const sending = shallowRef(false);

            return {
                form: reactive({ processing: false, errors: {}, clearErrors: () => undefined, setError: () => undefined }),
                uncertain: shallowRef(undefined),
                checkingReceipt: shallowRef(false),
                busy: computed(() => sending.value),
                retry: vi.fn(),
                send: (_route: unknown, body: unknown, outcome: Outcome) => {
                    sending.value = true;
                    keyedSends.push({ body, outcome });
                },
            };
        },
    };
});
vi.mock("@generated/routes/accounts", () => ({
    cancelSignIn: () => ({}),
    signInAgain: () => ({}),
    startSignIn: () => ({}),
    submitCode: () => ({}),
}));
vi.mock("./signIn", async (importOriginal) => ({
    ...(await importOriginal<typeof import("./signIn")>()),
    challengeReadFor: () => ({
        read: () => new Promise((resolve) => challengeAnswers.push(resolve)),
        clear: cancellations,
    }),
}));

const { signInActions } = await import("./signInActions");

function mountActions(
    followed = ref<SignInAttemptData | undefined>({
        id: "attempt-1",
        status: "waiting",
    } as SignInAttemptData),
) {
    let actions: ReturnType<typeof signInActions> | undefined;
    mount(
        defineComponent({
            setup: () => {
                actions = signInActions(followed);

                return () => h("div");
            },
        }),
    );

    return { followed, actions: actions as ReturnType<typeof signInActions> };
}

describe("signInActions", () => {
    it("never shows a late challenge of an attempt that was replaced", async () => {
        const { followed, actions } = mountActions();

        followed.value = { id: "attempt-2", status: "waiting" } as SignInAttemptData;
        await flushPromises();
        expect(cancellations).toHaveBeenCalledOnce();
        challengeAnswers[0]({
            status: "read",
            challenge: { address: "https://old.example", code: "OLD" },
        });
        await flushPromises();
        expect(actions.challenge.value.address).toBeNull();

        challengeAnswers[1]({
            status: "read",
            challenge: { address: "https://new.example", code: "NEW" },
        });
        await flushPromises();
        expect(actions.challenge.value.address).toBe("https://new.example");
    });

    it("clears a refused code or secret, so it is never sent again", () => {
        const { actions } = mountActions();
        actions.answer.code = "secret-token";

        actions.send("attempt-1");
        keyedSends.at(-1)?.outcome.onRefused?.();

        expect(keyedSends.at(-1)?.body).toEqual({ code: "secret-token" });
        expect(actions.answer.code).toBe("");
    });

    it("sends nothing for a second code or start while one is on its way", () => {
        const { actions } = mountActions();
        actions.answer.code = "first";
        const before = keyedSends.length;

        actions.send("attempt-1");
        actions.send("attempt-1");
        actions.begin("claude", "oauth");
        actions.begin("claude", "oauth");

        expect(keyedSends).toHaveLength(before + 2);
    });
});
