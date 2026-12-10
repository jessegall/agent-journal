import type { FormDataConvertible, HttpExceptionResponse, RequestPayload, UrlMethodPair } from "@inertiajs/core";
import { useForm, useHttp } from "@inertiajs/vue3";
import { computed, effectScope, ref, shallowRef } from "vue";
import { receipt } from "@generated/routes/writes";

/**
 * What a keyed write settled as, told once when it finishes: accepted, refused with its field or refusal code, a
 * known graph conflict, or uncertain when no answer told which.
 */
export type KeyedPostOutcome = {
    onAccepted?: (flash: Record<string, unknown>) => void;
    onRefused?: (reason: string | null, field: string | null, code: string | null) => void;
    onConflict?: () => void;
    onUncertain?: () => void;
    onFinish?: () => void;
};

/**
 * What the journal's receipt says of a request key: still running, done, refused, too old to replay, or never seen.
 */
export type ReceiptStatus = "taken" | "completed" | "refused" | "expired" | "absent";

type KeyedOperation = {
    route: UrlMethodPair;
    body: RequestPayload;
    key: string;
    outcome: KeyedPostOutcome;
    only: string[];
    errorBag: string;
};

const RECEIPT_STATUSES: readonly ReceiptStatus[] = ["taken", "completed", "refused", "expired"];
const REFUSAL_CODE_FLASH_KEY = "refusal_code";

/**
 * What the form does with an earlier request by its receipt: replay it, or show why not and whether it is forgotten.
 */
const RECEIPT_HANDLING: Record<ReceiptStatus, { replays: boolean; forgets: boolean; message: string }> = {
    taken: { replays: false, forgets: false, message: "The journal is still working on the earlier request." },
    expired: {
        replays: false,
        forgets: true,
        message: "The earlier request can no longer be checked. Send it again as a new one.",
    },
    completed: { replays: true, forgets: false, message: "" },
    refused: { replays: true, forgets: false, message: "" },
    absent: { replays: true, forgets: false, message: "" },
};

/**
 * The receipt's answer: only a 204 means the key was never seen, and a 200 must carry a known status; anything else
 * is unreadable and keeps the guard.
 */
export function decodeReceipt(status: number, body: unknown): ReceiptStatus | null {
    if (status === 204) return "absent";
    if (status !== 200) return null;

    return RECEIPT_STATUSES.find((known) => known === body) ?? null;
}

/**
 * A 409 the application sends for a graph changed since it was read; Inertia's own location 409 is not one.
 */
function isGraphConflict(response: HttpExceptionResponse): boolean {
    if (response.status !== 409 || typeof response.data === "string") return false;

    return response.data.conflict === "graph";
}

/**
 * What one submission learned from Inertia's callbacks, settled once when it finishes.
 */
class SubmissionEvidence {
    code: string | null = null;
    errors: Record<string, string> = {};
    flash: Record<string, unknown> = {};
    isConflict = false;
    isAccepted = false;

    settle(outcome: KeyedPostOutcome, unanswered: () => void): void {
        const [field, reason] = Object.entries(this.errors)[0] ?? [null, null];

        if (this.isConflict) outcome.onConflict?.();
        else if (field !== null || this.code !== null) outcome.onRefused?.(reason, field, this.code);
        else if (this.isAccepted) outcome.onAccepted?.(this.flash);
        else unanswered();
    }
}

async function readReceipt(key: string): Promise<ReceiptStatus | null> {
    let status: ReceiptStatus | null = null;
    await useHttp({}).get(receipt.url(key), {
        onSuccess: (body, response) => {
            status = decodeReceipt(response.status, body);
        },
    });

    return status;
}

function createKeyedForm() {
    const form = useForm<Record<string, string>>({});
    const uncertain = shallowRef<KeyedOperation>();
    const checkingReceipt = ref(false);
    const busy = computed(() => form.processing || checkingReceipt.value || uncertain.value !== undefined);

    function submit(operation: KeyedOperation): void {
        const { route, body, key, outcome, only, errorBag } = operation;
        const evidence = new SubmissionEvidence();
        uncertain.value = undefined;
        form.clearErrors();

        form.transform(() => body).submit(route, {
            async: true,
            only,
            preserveState: true,
            preserveScroll: true,
            errorBag,
            headers: { "Idempotency-Key": key },
            onFlash: (flash) => {
                const code = flash[REFUSAL_CODE_FLASH_KEY];
                evidence.code = typeof code === "string" ? code : null;
            },
            onError: (errors) => {
                evidence.errors = errors;
            },
            onSuccess: (page) => {
                evidence.isAccepted = true;
                evidence.flash = page.flash;
            },
            onHttpException: (response) => {
                evidence.isConflict = isGraphConflict(response);

                return false;
            },
            onNetworkError: () => false,
            onFinish: () => {
                evidence.settle(outcome, () => {
                    uncertain.value = operation;
                    outcome.onUncertain?.();
                });
                outcome.onFinish?.();
            },
        });
    }

    function sendUnder(
        key: string,
        route: UrlMethodPair | string,
        body: RequestPayload,
        outcome: KeyedPostOutcome,
        only: string[],
    ): void {
        submit({
            route: typeof route === "string" ? { url: route, method: "post" } : { ...route },
            body: copyBody(body),
            key,
            outcome,
            only: [...only],
            errorBag: key,
        });
    }

    /**
     * Sends a new intent under a fresh key with a frozen copy of the body; nothing is sent while the form is busy.
     */
    function send(
        route: UrlMethodPair | string,
        body: RequestPayload,
        outcome: KeyedPostOutcome,
        only: string[] = [],
    ): void {
        if (busy.value) return;

        sendUnder(crypto.randomUUID(), route, body, outcome, only);
    }

    function settleReceipt(operation: KeyedOperation, status: ReceiptStatus | null): void {
        if (status === null) {
            form.setError("command", "The receipt reply was incomplete. Try checking again.");
            return;
        }

        const handling = RECEIPT_HANDLING[status];
        if (handling.replays) {
            submit(operation);
            return;
        }

        if (handling.forgets) uncertain.value = undefined;
        form.setError("command", handling.message);
    }

    /**
     * Reconciles the uncertain intent through its receipt: a key never seen, completed or refused replays the same
     * key and body (the journal answers a settled key from its stored answer); running stays pending; too old needs
     * a new intent.
     */
    async function retry(): Promise<void> {
        const operation = uncertain.value;

        if (operation === undefined || form.processing || checkingReceipt.value) return;

        checkingReceipt.value = true;
        const scope = effectScope();
        try {
            const status = await scope.run(() => readReceipt(operation.key));
            settleReceipt(operation, status ?? null);
        } catch {
            form.setError("command", "Could not check the earlier request. Try checking again.");
        } finally {
            checkingReceipt.value = false;
            scope.stop();
        }
    }

    return { form, send, sendUnder, retry, uncertain, checkingReceipt, busy };
}

/**
 * A keyed form mounted on the form that sends it: its processing, its own error bag and its receipt recovery.
 */
export function useKeyedForm() {
    const { form, send, retry, uncertain, checkingReceipt, busy } = createKeyedForm();

    return { form, send, retry, uncertain, checkingReceipt, busy };
}

function copyBody(body: RequestPayload): RequestPayload {
    if (body instanceof FormData) {
        const copy = new FormData();
        body.forEach((value, key) => copy.append(key, value));

        return copy;
    }

    return Object.fromEntries(Object.entries(body).map(([field, value]) => [field, copyField(value)]));
}

function copyField(value: FormDataConvertible): FormDataConvertible {
    if (Array.isArray(value)) return value.map(copyField);
    if (value instanceof Date) return new Date(value);
    if (value === null || typeof value !== "object" || value instanceof Blob) return value;

    return Object.fromEntries(Object.entries(value).map(([field, value]) => [field, copyField(value)]));
}

/**
 * A fire-and-forget keyed write under the caller's own key, on a form that lives until the write finishes.
 */
export function keyedPost(
    url: string,
    body: RequestPayload,
    key: string,
    outcome: KeyedPostOutcome,
    only: string[] = [],
): void {
    const scope = effectScope();
    const keyed = scope.run(createKeyedForm)!;
    const finishing: KeyedPostOutcome = {
        ...outcome,
        onFinish: () => {
            scope.stop();
            outcome.onFinish?.();
        },
    };

    keyed.sendUnder(key, url, body, finishing, only);
}
