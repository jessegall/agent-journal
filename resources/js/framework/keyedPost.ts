import type { FormDataConvertible, RequestPayload, UrlMethodPair } from "@inertiajs/core";
import { useForm, useHttp } from "@inertiajs/vue3";
import { effectScope, ref, shallowRef } from "vue";
import { receipt } from "@generated/routes/writes";

export type KeyedPostOutcome = {
    onAccepted?: (flash: Record<string, unknown>) => void;
    onRefused?: (reason: string | null, field: string | null) => void;
    onUncertain: () => void;
    onFinish?: () => void;
};

type KeyedOperation = {
    route: UrlMethodPair;
    body: RequestPayload;
    key: string;
    outcome: KeyedPostOutcome;
    only: string[];
};

/** A keyed operation's processing and errors belong to the form that sent it. */
export function useKeyedForm() {
    const form = useForm<Record<string, string>>({});
    const uncertain = shallowRef<KeyedOperation>();
    const checkingReceipt = ref(false);

    function submit(operation: KeyedOperation): void {
        const { route, body, key, outcome, only } = operation;
        uncertain.value = undefined;
        form.clearErrors();

        function unanswered(): void {
            uncertain.value = operation;
            outcome.onUncertain();
        }

        form.transform(() => body).submit(route, {
            async: true,
            only,
            preserveState: true,
            preserveScroll: true,
            errorBag: key,
            headers: { "Idempotency-Key": key },
            onSuccess: (page) => outcome.onAccepted?.(page.flash),
            onError: (errors) => {
                const [field, reason] = Object.entries(errors)[0] ?? [null, null];
                outcome.onRefused?.(reason, field);
            },
            onHttpException: () => {
                unanswered();

                return false;
            },
            onNetworkError: () => {
                unanswered();

                return false;
            },
            onCancel: unanswered,
            onFinish: () => outcome.onFinish?.(),
        });
    }

    function send(
        route: UrlMethodPair | string,
        body: RequestPayload,
        key: string,
        outcome: KeyedPostOutcome,
        only: string[] = [],
    ): void {
        if (form.processing || checkingReceipt.value) return;

        submit({
            route: typeof route === "string" ? { url: route, method: "post" } : route,
            body: copyBody(body),
            key,
            outcome,
            only,
        });
    }

    async function retry(): Promise<void> {
        const operation = uncertain.value;

        if (operation === undefined || form.processing || checkingReceipt.value) return;

        checkingReceipt.value = true;
        const scope = effectScope();
        try {
            const status = await scope.run(() => useHttp({}).get(receipt.url(operation.key)));
            if (status === "taken") {
                form.setError("command", "The journal is still working on the earlier request.");

                return;
            }

            if (status === null || typeof status === "string") {
                submit(operation);
                return;
            }

            form.setError("command", "The receipt reply was incomplete. Try checking again.");
        } catch {
            form.setError("command", "Could not check the earlier request. Try checking again.");
        } finally {
            checkingReceipt.value = false;
            scope.stop();
        }
    }

    return { form, send, retry, uncertain, checkingReceipt };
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

export function keyedPost(
    url: string,
    body: RequestPayload,
    key: string,
    outcome: KeyedPostOutcome,
    only: string[] = [],
): void {
    const scope = effectScope();
    scope.run(() => {
        useKeyedForm().send(
            url,
            body,
            key,
            {
                ...outcome,
                onFinish: () => {
                    scope.stop();
                    outcome.onFinish?.();
                },
            },
            only,
        );
    });
}
