import type { SignInAttemptData, SignInMethod, SignInReceiptData } from "@generated/types/accounts";
import { challenge } from "@generated/routes/accounts";
import type { DriverLook } from "@shared/appContext";
import { useHttp } from "@inertiajs/vue3";
import { effectScope } from "vue";

export type SignInChallenge = { address: string | null; code: string | null };

type SignInCodeDirection = Extract<DriverLook, { type: "declared" }>["look"]["signInCode"];

/**
 * What the wizard is opened for: a new account, a running sign-in it rejoins, or a saved account signed in again.
 */
export type WizardRequest =
    | { kind: "new" }
    // A new account of one driver, chosen before the wizard opens.
    | { kind: "driver"; driver: string }
    | { kind: "resume"; attemptId: string }
    | { kind: "again"; driver: string; accountId: string }
    // An agent's draft: the driver and the way to sign in chosen, and the name the new account takes.
    | { kind: "drafted"; driver: string; method: SignInMethod; name: string };

const SIGN_IN_METHODS: readonly SignInMethod[] = ["oauth", "provider_token", "api_key"];

/**
 * A draft named a sign-in method the journal does not have.
 */
export class SignInMethodUnknown extends Error {
    static named(word: string): SignInMethodUnknown {
        return new SignInMethodUnknown(`No sign-in method is called ${word}.`);
    }
}

/**
 * The sign-in method a draft names; a word that is no method is a fault of the draft, never a default.
 */
export function signInMethodOf(word: string): SignInMethod {
    const method = SIGN_IN_METHODS.find((each) => each === word);

    if (method === undefined) {
        throw SignInMethodUnknown.named(word);
    }

    return method;
}

/**
 * Which way a sign-in's code travels, as the driver's family declares it: an address and the code its page gives
 * back, or a code the user enters on the provider's page; a driver no family declares has neither.
 */
export function codeDirection(shown: DriverLook): SignInCodeDirection | undefined {
    return shown.type === "declared" ? shown.look.signInCode : undefined;
}

const liveStates = ["starting", "waiting", "checking"];

export function isLive(attempt: SignInAttemptData): boolean {
    return isLiveStatus(attempt.status);
}

/**
 * Whether a sign-in in this state still runs: it starts, waits for the user or is being checked.
 */
export function isLiveStatus(status: SignInAttemptData["status"]): boolean {
    return liveStates.includes(status);
}

/**
 * The running sign-in a reopened form rejoins: a new account's for the driver, or the given account's.
 */
export function rejoinableAttempt(
    attempts: SignInAttemptData[],
    driver: string,
    accountId: string | null,
): SignInAttemptData | undefined {
    return attempts.find((attempt) => isLive(attempt) && attempt.driver === driver && attempt.accountId === accountId);
}

/**
 * The newest ended sign-in a form reports on: a new account's for the driver, or the given account's.
 */
export function lastEndedAttempt(
    attempts: SignInAttemptData[],
    driver: string,
    accountId: string | null,
): SignInAttemptData | undefined {
    return attempts
        .filter((attempt) => !isLive(attempt) && attempt.driver === driver && attempt.accountId === accountId)
        .sort((first, second) => second.expiresAt.localeCompare(first.expiresAt))[0];
}

const endedMessages: Record<string, string> = {
    already_added: "This account is already added.",
    unverified: "Could not verify this account. The saved login is unchanged; you can add it as a separate account.",
    different_account:
        "That sign-in was for a different account. The saved login is unchanged; you can add it as a new account.",
    failed: "The sign-in did not finish.",
    expired: "The sign-in took too long and was stopped.",
    interrupted: "The sign-in stopped before your answer reached it, so it was not used. Start a fresh sign-in.",
    cancelled: "The sign-in was cancelled.",
};

/**
 * What a form says about a sign-in that ended without adding or renewing an account, with the provider's own reason
 * when it refused the proof; nothing for one that did.
 */
export function endedMessage(attempt: SignInAttemptData): string | null {
    if ((attempt.status === "failed" || attempt.status === "interrupted") && attempt.refusal !== null) {
        return attempt.refusal;
    }

    return endedMessages[attempt.status] ?? null;
}

/**
 * What a challenge read came to: the challenge, a refusal because the reader may no longer see the sign-in, a
 * refused request (422), a reply that is no challenge, or a failure to reach the journal at all.
 */
export type ChallengeRead =
    | { status: "read"; challenge: SignInChallenge }
    | { status: "denied" | "validation" | "invalid" | "failed" };

const CHALLENGE_REFUSED_STATUSES = [401, 403, 404, 419];

function challengeFailure(status: number): "denied" | "failed" {
    return CHALLENGE_REFUSED_STATUSES.includes(status) ? "denied" : "failed";
}

/** Reads one attempt's private challenge without placing it in the page or history. */
export function challengeReadFor(attemptId: string) {
    const scope = effectScope();
    const request = scope.run(() => useHttp<Record<string, never>>({}))!;

    function clear(): void {
        request.cancel();
        request.response = null;
        scope.stop();
    }

    async function read(): Promise<ChallengeRead> {
        let refusedStatus = 0;
        let isInvalid = false;

        try {
            const response = await request.post(challenge({ attempt: attemptId }).url, {
                onHttpException: ({ status }) => {
                    refusedStatus = status;

                    return false;
                },
                onError: () => {
                    isInvalid = true;
                },
            });

            if (isInvalid) {
                return { status: "validation" };
            }
            if (isChallenge(response)) {
                return { status: "read", challenge: response };
            }
        } catch {
            return { status: challengeFailure(refusedStatus) };
        } finally {
            request.response = null;
            scope.stop();
        }

        return { status: "invalid" };
    }

    return { read, clear };
}

function isChallenge(response: unknown): response is SignInChallenge {
    return typeof response === "object"
        && response !== null
        && "address" in response
        && "code" in response
        && (response.address === null || typeof response.address === "string")
        && (response.code === null || typeof response.code === "string");
}

/**
 * What a start's receipt is read for: a new account of a driver, or an account signed in again.
 */
export type ReceiptTarget = { driver: string } | { account: string };

/**
 * The words a finished sign-in ends with: a new account is added, a renewal says what it renewed by its method.
 */
export function completedTitle(attempt: SignInAttemptData): string {
    if (attempt.type === "new_account") {
        return "Account added";
    }

    return {
        oauth: "Account reconnected",
        provider_token: "Token replaced",
        api_key: "Key replaced",
        terminal: "Signed in on the host machine",
    }[attempt.method];
}

/**
 * The button that sends a token or key: Add account for a new account, Replace token or Replace key for a renewal.
 */
export function secretSubmitLabel(attempt: SignInAttemptData | undefined): string {
    if (attempt?.type !== "sign_in_again") {
        return "Add account";
    }

    return attempt.method === "api_key" ? "Replace key" : "Replace token";
}
