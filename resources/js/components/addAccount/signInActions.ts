import type { SignInAttemptData, SignInMethod, SignInReceiptData } from "@generated/types/accounts";
import { cancelSignIn, signInAgain, startSignIn, submitCode } from "@generated/routes/accounts";
import { router, useForm, usePage } from "@inertiajs/vue3";
import { useKeyedForm } from "@shared/keyedPost";
import type { Ref } from "vue";
import { onBeforeUnmount, ref, watch } from "vue";
import { challengeReadFor, isLiveStatus } from "./signIn";
import type { ChallengeRead, ReceiptTarget } from "./signIn";
import type { SignInChallenge } from "./signIn";

/**
 * What the add-account wizard does with a sign-in: start one, send the code or secret it waits for, and cancel it;
 * when it is ready, its challenge is read separately. A typed code or secret lives only here and is cleared once sent,
 * cancelled or left.
 */
export function signInActions(followed: Ref<SignInAttemptData | undefined>, accountFormKey = "accounts") {
    const keepWizard = {
        only: [accountFormKey],
        preserveScroll: true,
        preserveState: true,
    };
    const starting = useKeyedForm();
    const replying = useKeyedForm();
    const cancelling = useForm({});
    // The typed code or secret lives on the keyed form itself, so its busy state is the wizard's pending state.
    const reply = replying.form;
    reply.code = "";
    const challenge = ref<SignInChallenge>({ address: null, code: null });
    const page = usePage();

    /**
     * Whether the last answer's reply never came: the attempt is read again, and only an attempt still waiting for
     * an answer asks for another paste; one that took it shows Checking or its result.
     */
    const isReplyLost = ref(false);

    /**
     * How the last challenge read went: reading, read, a Retry state (unreachable, refused or unreadable), or denied
     * because the reader may no longer see the sign-in, which clears every private field and challenge at once.
     */
    const challengeRead = ref<"reading" | ChallengeRead["status"]>("reading");

    /**
     * A start whose reply was lost, of a new account or of an account again: its request key is read back until the
     * receipt says what became of it. Only a receipt that knows of no start lets the same start be sent again, under
     * the same key. Two tabs renewing one account are both answered with the one attempt that runs.
     */
    const isReconnecting = ref(false);
    const reconnected = ref<SignInReceiptData | null>(null);
    let lastStart: {
        target: ReceiptTarget;
        method: SignInMethod | null;
        isAbsent: boolean;
    } | null = null;

    /**
     * Follows the start's receipt in the address: the page reads it, and Inertia reads it again when that start's
     * receipt changes.
     */
    function reconnect(key: string, target: ReceiptTarget): void {
        const receiptAddress = {
            receiptKey: key,
            receiptDriver: "driver" in target ? target.driver : null,
            receiptAccount: "account" in target ? target.account : null,
        };
        router.reload({ only: ["signInReceipt"], data: receiptAddress });
    }

    function takeReceipt(receipt: SignInReceiptData | null): void {
        if (lastStart === null || receipt === null || receipt.status === "pending") {
            return;
        }

        isReconnecting.value = false;

        if (receipt.status === "started") {
            reconnected.value = receipt;
            void starting.retry();

            return;
        }

        if (receipt.status === "refused") {
            void starting.retry();
            starting.form.setError("method", receipt.refusal ?? "The sign-in could not start.");

            return;
        }

        lastStart.isAbsent = true;
        starting.form.setError("method", "The sign-in did not start. Continue to try again.");
    }

    /**
     * Counts every begin, cancel and leave; a challenge read is shown only while its count and its attempt are still
     * the current ones, so a late answer for a cancelled or replaced attempt never shows.
     */
    let readInProgress: ReturnType<typeof challengeReadFor> | undefined;

    async function loadChallenge(attemptId: string): Promise<void> {
        readInProgress?.clear();
        const reading = challengeReadFor(attemptId);
        readInProgress = reading;
        const read = await reading.read();

        if (readInProgress !== reading || followed.value?.id !== attemptId) {
            return;
        }

        readInProgress = undefined;

        if (read.status === "denied") {
            forget();
            challengeRead.value = "denied";

            return;
        }

        if (read.status !== "read") {
            challengeRead.value = read.status;

            return;
        }

        challengeRead.value = "read";
        challenge.value = read.challenge;

    }

    /**
     * Reads the followed attempt's challenge again after a read that could not reach the journal; the attempt itself
     * is left as it was.
     */
    function retryChallenge(): void {
        if (followed.value !== undefined) {
            challengeRead.value = "reading";
            void loadChallenge(followed.value.id);
        }
    }

    function forgetChallenge(): void {
        readInProgress?.clear();
        readInProgress = undefined;
        challenge.value = { address: null, code: null };
    }

    function forget(): void {
        forgetChallenge();
        isReplyLost.value = false;
        challengeRead.value = "reading";
        reply.code = "";
        reply.clearErrors();
    }

    watch(
        () => [followed.value?.id, followed.value?.status] as const,
        ([attemptId, status], previous) => {
            if (attemptId !== previous?.[0]) forget();

            if (attemptId === undefined || status === undefined) return;

            if (!isLiveStatus(status)) {
                forget();
                return;
            }

            if (status === "waiting") {
                void loadChallenge(attemptId);
                return;
            }

            forgetChallenge();
        },
        { immediate: true },
    );

    watch(() => page.props.signInReceipt as SignInReceiptData | null | undefined, (receipt) => {
        if (isReconnecting.value && receipt !== undefined) takeReceipt(receipt);
    });

    onBeforeUnmount(() => {
        forget();
        lastStart = null;
    });

    /**
     * Sends a start through the keyed form, which owns its key. The same start the receipt showed never happened is
     * sent again by the form's retry; a start whose reply is lost reconnects through the receipt of the form's key.
     */
    function startWith(
        route: Parameters<typeof starting.send>[0],
        body: Record<string, string>,
        target: ReceiptTarget,
        method: SignInMethod | null,
    ): void {
        const isRetry =
            lastStart?.isAbsent === true &&
            JSON.stringify(lastStart.target) === JSON.stringify(target) &&
            lastStart.method === method;

        if (isRetry && starting.uncertain.value !== undefined) {
            lastStart = { target, method, isAbsent: false };
            starting.form.clearErrors();
            void starting.retry();

            return;
        }

        if (starting.busy.value) return;

        lastStart = { target, method, isAbsent: false };
        starting.send(
            route,
            body,
            {
                onUncertain: () => {
                    const lost = starting.uncertain.value;
                    if (lost === undefined) return;

                    isReconnecting.value = true;
                    reconnect(lost.key, target);
                },
            },
            keepWizard.only,
        );
    }

    /**
     * Starts a new account's sign-in under its request key.
     */
    function begin(driver: string, method: SignInMethod): void {
        forgetChallenge();
        reconnected.value = null;

        startWith(startSignIn(), { driver, method }, { driver }, method);
    }

    /**
     * Signs an account in again under its request key; a second tab doing the same joins the attempt that runs.
     */
    function beginAgain(accountId: string): void {
        forgetChallenge();
        reconnected.value = null;

        startWith(signInAgain({ account: accountId }), {}, { account: accountId }, null);
    }

    /**
     * Sends the code from the provider's page, or the token or key, that the attempt waits for.
     */
    function send(attemptId: string): void {
        if (replying.busy.value) {
            if (replying.uncertain.value !== undefined) void replying.retry();

            return;
        }

        isReplyLost.value = false;

        // A sent code or secret is never kept: it clears on success, on a refusal and on a lost reply alike.
        replying.send(
            submitCode({ attempt: attemptId }),
            { code: reply.code },
            {
                onAccepted: () => {
                    reply.code = "";
                },
                onRefused: () => {
                    reply.code = "";
                },
                onUncertain: () => {
                    reply.code = "";
                    isReplyLost.value = true;
                    router.reload(keepWizard);
                },
            },
            keepWizard.only,
        );
    }

    /**
     * Asks the journal to cancel the attempt and says once whether it was: its challenge goes only when the cancel is
     * acknowledged, and a refused or lost reply keeps the attempt as it was.
     */
    function cancel(attemptId: string, settled: (isCancelled: boolean) => void = () => {}): void {
        let isCancelled = false;

        cancelling.submit(cancelSignIn({ attempt: attemptId }), {
            ...keepWizard,
            onSuccess: () => {
                isCancelled = true;
                forget();
            },
            onFinish: () => {
                settled(isCancelled);
            },
        });
    }

    return {
        start: starting.form,
        again: starting.form,
        cancelling,
        answer: reply,
        challenge,
        isReconnecting,
        reconnected,
        isAnswerLost: isReplyLost,
        challengeRead,
        retryChallenge,
        begin,
        beginAgain,
        send,
        cancel,
        forget,
    };
}

export type SignInActions = ReturnType<typeof signInActions>;
