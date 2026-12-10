import { HttpNetworkError, HttpResponseError } from "@inertiajs/core";
import { useHttp } from "@inertiajs/vue3";
import { onScopeDispose, readonly, ref } from "vue";
import type { DeviceLoginCode, DeviceLoginStatus } from "@/generated/types/all";

export type DeviceAttemptStatus =
    | "starting"
    | "waiting"
    | "connected"
    | "ended"
    | "failed"
    | "invalid"
    | "validation"
    | "refused";

export interface DeviceAttemptAddresses {
    begin: string;
    poll: string;
    cancel: string;
}

type Attempt = { attemptId: string; waitSeconds: number; poll: ReturnType<typeof useHttp<{ attemptId: string }>> };

const ENDING_STATUSES = [401, 403, 404, 410, 419];
const REFUSED_STATUS = 409;
const LONGEST_WAIT_SECONDS = 2147483;
const ATTEMPT_ID = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i;

function httpStatus(error: unknown): number {
    return error instanceof HttpResponseError ? error.response.status : 0;
}

function isRetryableTransport(error: unknown): boolean {
    const status = httpStatus(error);

    return error instanceof HttpNetworkError || status === 429 || status >= 500;
}

function isWaitSeconds(value: unknown): value is number {
    return typeof value === "number" && Number.isSafeInteger(value) && value >= 1 && value <= LONGEST_WAIT_SECONDS;
}

function isFilledText(value: unknown): value is string {
    return typeof value === "string" && value !== "";
}

/** The begin reply narrowed to a sign-in this form can wait on: a UUID, a code, an address and a timer interval. */
export function decodeBegin(value: unknown): DeviceLoginCode | undefined {
    if (!value || typeof value !== "object") return;
    if (!("attemptId" in value) || typeof value.attemptId !== "string" || !ATTEMPT_ID.test(value.attemptId)) return;
    if (!("userCode" in value) || !isFilledText(value.userCode)) return;
    if (!("verificationAddress" in value) || !isFilledText(value.verificationAddress)) return;
    if (!("waitSeconds" in value) || !isWaitSeconds(value.waitSeconds)) return;
    return {
        attemptId: value.attemptId,
        userCode: value.userCode,
        verificationAddress: value.verificationAddress,
        waitSeconds: value.waitSeconds,
    };
}

/** The exchange reply narrowed to the server contract; a waiting result needs a wait the timer can hold. */
export function decodeStatus(value: unknown): DeviceLoginStatus | undefined {
    if (!value || typeof value !== "object") return;
    if (!("isConnected" in value) || typeof value.isConnected !== "boolean") return;
    if (!("error" in value) || (value.error !== null && typeof value.error !== "string")) return;
    if (!("waitSeconds" in value) || typeof value.waitSeconds !== "number"
        || !Number.isSafeInteger(value.waitSeconds)) return;
    if (!value.isConnected && value.error === null && !isWaitSeconds(value.waitSeconds)) return;
    return { isConnected: value.isConnected, waitSeconds: value.waitSeconds, error: value.error };
}

/**
 * One GitHub device sign-in: the only owner of its due exchange POSTs. It reads no page data; begin and exchange
 * capture their lifetime before awaiting, and stop() makes every reply still on its way change nothing.
 */
export function useGithubDeviceAttempt(addresses: DeviceAttemptAddresses) {
    const code = ref<DeviceLoginCode>();
    const status = ref<DeviceAttemptStatus>("starting");
    const starter = useHttp({});
    const canceller = useHttp({ attemptId: "" });
    let active: Attempt | undefined;
    let timer: ReturnType<typeof setTimeout> | undefined;
    let due = 0;
    let lifetime = 0;

    async function begin(): Promise<void> {
        stop();
        status.value = "starting";
        const startedIn = lifetime;
        let reply: unknown;
        try {
            reply = await starter.post(addresses.begin);
        } catch (error) {
            if (startedIn === lifetime) status.value = beginFailure(error);
            return;
        }
        if (startedIn !== lifetime) return;
        const attempt = decodeBegin(reply);
        if (!attempt) {
            status.value = "invalid";
            return;
        }
        code.value = attempt;
        active = {
            attemptId: attempt.attemptId,
            waitSeconds: attempt.waitSeconds,
            poll: useHttp({ attemptId: attempt.attemptId }),
        };
        status.value = "waiting";
        schedule(attempt.waitSeconds);
    }

    function beginFailure(error: unknown): DeviceAttemptStatus {
        if (httpStatus(error) === REFUSED_STATUS) return "refused";
        return isRetryableTransport(error) ? "failed" : "ended";
    }

    function schedule(seconds: number): void {
        clearTimeout(timer);
        due = Date.now() + seconds * 1000;
        timer = setTimeout(exchange, seconds * 1000);
    }

    /** Waits out the last valid interval again; with no sign-in left it starts a new one. */
    function retry(): void {
        if (!active) {
            void begin();
            return;
        }
        if (active.poll.processing) return;
        status.value = "waiting";
        schedule(Math.max(0, (due - Date.now()) / 1000));
    }

    async function exchange(): Promise<void> {
        const attempt = active;
        if (!attempt || attempt.poll.processing) return;
        const poll = attempt.poll;
        try {
            poll.attemptId = attempt.attemptId;
            let isInvalid = false;
            const raw = await poll.post(addresses.poll, { onError: () => { isInvalid = true; } });
            if (active !== attempt) return;
            if (isInvalid) {
                status.value = "validation";
                return;
            }
            settle(attempt, raw);
        } catch (error) {
            if (active !== attempt) return;
            fail(attempt, error);
        }
    }

    function settle(attempt: Attempt, raw: unknown): void {
        const result = decodeStatus(raw);
        if (!result) {
            status.value = "invalid";
            due = Date.now() + attempt.waitSeconds * 1000;
            return;
        }
        if (result.isConnected || result.error !== null) {
            stop();
            status.value = result.isConnected ? "connected" : "ended";
            return;
        }
        attempt.waitSeconds = result.waitSeconds;
        status.value = "waiting";
        schedule(result.waitSeconds);
    }

    function fail(attempt: Attempt, error: unknown): void {
        if (ENDING_STATUSES.includes(httpStatus(error))) {
            stop();
            status.value = "ended";
            return;
        }
        if (isRetryableTransport(error)) {
            schedule(attempt.waitSeconds);
            return;
        }
        status.value = "invalid";
        due = Date.now() + attempt.waitSeconds * 1000;
    }

    function stop(): void {
        lifetime++;
        active?.poll.cancel();
        active = undefined;
        clearTimeout(timer);
        starter.cancel();
    }

    /** Ends this sign-in only: the lifetime ends first, then the server forgets its handle. */
    async function cancel(): Promise<void> {
        const attempt = active;
        stop();
        status.value = "ended";
        if (!attempt) return;
        canceller.attemptId = attempt.attemptId;
        try {
            await canceller.post(addresses.cancel);
        } catch (error) {
            // A lost cancel leaves the server's handle to expire with GitHub's code; nothing here waits on it.
            if (!isRetryableTransport(error)) throw error;
        }
    }

    onScopeDispose(stop);

    return { code: readonly(code), status: readonly(status), begin, retry, cancel, stop };
}
