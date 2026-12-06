import type { SignInAttemptData, SignInMethod, SignInReceiptData } from "@generated/types/accounts";
import { cancelSignIn, signInAgain, startSignIn, submitCode } from "@generated/routes/accounts";
import { router, useForm, usePage } from "@inertiajs/vue3";
import type { Ref } from "vue";
import { onBeforeUnmount, ref, watch } from "vue";
import { challengeReadFor, isLiveStatus } from "./signIn";
import type { ReceiptTarget } from "./signIn";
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
    const start = useForm({ method: "" });
    const again = useForm({});
    const cancelling = useForm({});
    const reply = useForm({ code: "" });
    const challenge = ref<SignInChallenge>({ address: null, code: null });
    const page = usePage();

    /**
     * Whether the last answer's reply never came: the attempt is read again, and only an attempt still waiting for
     * an answer asks for another paste; one that took it shows Checking or its result.
     */
    const isReplyLost = ref(false);

    /**
     * How the last challenge read went: still reading, read, failed to reach the journal (Retry), or refused because
     * the reader may no longer see the sign-in, which clears every private field and challenge at once.
     */
    const challengeRead = ref<"reading" | "read" | "failed" | "denied">("reading");

    /**
     * A start whose reply was lost, of a new account or of an account again: its request key is read back until the
     * receipt says what became of it. Only a receipt that knows of no start lets the same start be sent again, under
     * the same key. Two tabs renewing one account are both answered with the one attempt that runs.
     */
    const isReconnecting = ref(false);
    const reconnected = ref<SignInReceiptData | null>(null);
    let lastStart: {
        key: string;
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

            return;
        }

        if (receipt.status === "refused") {
            start.setError("method", receipt.refusal ?? "The sign-in could not start.");

            return;
        }

        lastStart.isAbsent = true;
        start.setError("method", "The sign-in did not start. Continue to try again.");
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

        if (read.status === "failed") {
            challengeRead.value = "failed";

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
        reply.reset();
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
     * The request key a start goes under: the key of the same start the receipt shows never happened, else a new one.
     */
    function keyFor(target: ReceiptTarget, method: SignInMethod | null): string {
        const isRetry =
            lastStart?.isAbsent === true &&
            JSON.stringify(lastStart.target) === JSON.stringify(target) &&
            lastStart.method === method;
        const key = isRetry && lastStart !== null ? lastStart.key : crypto.randomUUID();
        lastStart = { key, target, method, isAbsent: false };

        return key;
    }

    /**
     * The visit options of a start under its key: a reply that never comes reconnects through the receipt.
     */
    function startOptions(key: string, target: ReceiptTarget) {
        let isReplied = false;

        return {
            ...keepWizard,
            headers: { "Idempotency-Key": key },
            onSuccess: () => (isReplied = true),
            onError: () => (isReplied = true),
            onFinish: () => {
                if (!isReplied && lastStart?.key === key) {
                    isReconnecting.value = true;
                    reconnect(key, target);
                }
            },
        };
    }

    /**
     * Starts a new account's sign-in under its request key.
     */
    function begin(driver: string, method: SignInMethod): void {
        forgetChallenge();
        reconnected.value = null;
        start.clearErrors();
        const target = { driver };
        const key = keyFor(target, method);

        start.transform(() => ({ driver, method })).submit(startSignIn(), startOptions(key, target));
    }

    /**
     * Signs an account in again under its request key; a second tab doing the same joins the attempt that runs.
     */
    function beginAgain(accountId: string): void {
        forgetChallenge();
        reconnected.value = null;
        const target = { account: accountId };

        again.submit(signInAgain({ account: accountId }), startOptions(keyFor(target, null), target));
    }

    /**
     * Sends the code from the provider's page, or the token or key, that the attempt waits for.
     */
    function send(attemptId: string): void {
        let isReplied = false;
        isReplyLost.value = false;

        // A sent code or secret is never kept: it clears on success, on a refusal and on a lost reply alike.
        reply.submit(submitCode({ attempt: attemptId }), {
            ...keepWizard,
            headers: { "Idempotency-Key": crypto.randomUUID() },
            onSuccess: () => {
                isReplied = true;
                reply.reset();
            },
            onError: () => {
                isReplied = true;
                reply.reset("code");
            },
            onFinish: () => {
                if (!isReplied) {
                    reply.reset("code");
                    isReplyLost.value = true;
                    router.reload(keepWizard);
                }
            },
        });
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
        start,
        again,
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
