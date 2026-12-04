import type { RequestPayload } from "@inertiajs/core";
import { router } from "@inertiajs/vue3";

/**
 * What became of a keyed post: the server took it, refused it with a reason, or never answered, so only a later read
 * of the page can notify.
 */
export type KeyedPostOutcome = {
    // The values the server flashed with its answer, such as the id of what it made; a post whose answer moves on to
    // another page needs none.
    onAccepted?: (flash: Record<string, unknown>) => void;
    // The refusal's words and the form field it belongs to, or 'command' when it is the whole change's.
    onRefused: (reason: string | null, field: string | null) => void;
    onUncertain: () => void;
    onFinish?: () => void;
};

/**
 * Posts a change through Inertia once under its request key, sent as Idempotency-Key, without an optimistic update and
 * without holding the page's reads back. A refusal comes back as the redirect's errors; a server failure or lost answer
 * is uncertain and never sent again.
 */
export function keyedPost(
    url: string,
    data: RequestPayload,
    key: string,
    outcome: KeyedPostOutcome,
    only: string[] = [],
): void {
    router.post(url, data, {
        async: true,
        only,
        preserveState: true,
        preserveScroll: true,
        headers: { "Idempotency-Key": key },
        onSuccess: (page) => outcome.onAccepted?.(page.flash),
        onError: (errors) => {
            const [field, reason] = Object.entries(errors)[0] ?? [null, null];
            outcome.onRefused(reason, field);
        },
        onHttpException: () => {
            outcome.onUncertain();

            return false;
        },
        onNetworkError: () => {
            outcome.onUncertain();

            return false;
        },
        // A visit another one cancelled never answers, so its send is settled by reading the page again.
        onCancel: () => outcome.onUncertain(),
        onFinish: () => outcome.onFinish?.(),
    });
}
