import type { ReloadOptions } from "@inertiajs/core";
import { router } from "@inertiajs/vue3";
import { getCurrentScope, onScopeDispose, readonly, ref, toValue, type MaybeRefOrGetter } from "vue";
import { protectedViewGeneration, trackProtectedRead } from "@/composables/protectedView";

/**
 * The options a panel's visit is made with: the panel's keys as the only props, kept in the background, with the URL
 * and the page's form errors left as they are.
 */
export type PanelVisitOptions = ReloadOptions & {
    only: string[];
    async: true;
    preserveUrl: true;
    preserveErrors: true;
};

/**
 * How a panel reads its keys: Inertia's reload by default, or a caller's own visit with the same options.
 */
export type PanelVisit = (options: PanelVisitOptions) => void;

/**
 * Where an opened panel stands: nothing asked, reading, shown, refused to this viewer, or lost on the way.
 */
export type PanelState = "closed" | "loading" | "shown" | "unavailable" | "failed";

/**
 * Raised when a panel asks for keys another open panel holds without asking for exactly the same keys.
 */
export class PanelGroupOverlap extends Error {
    constructor(key: string) {
        super(`Another open panel holds ${key}; a panel opens disjoint keys or exactly the same keys.`);
    }
}

type Opening = {
    keys: readonly string[];
    group: string;
    generation: number;
    opener: Element | null;
    cancel?: () => void;
    untrack?: () => void;
};

const REFUSED_STATUSES = [401, 403, 404, 410];

const owners = new Map<string, Opening>();

function groupOf(keys: readonly string[]): string {
    return JSON.stringify([...keys].sort());
}

/**
 * Refuses keys that another open group holds unless that group is exactly the same keys; changes nothing.
 */
function assertFree(keys: readonly string[], group: string): void {
    for (const key of keys) {
        const owner = owners.get(key);

        if (owner && owner.group !== group) throw new PanelGroupOverlap(key);
    }
}

/**
 * Gives back the keys the opening still owns, clearing their values, and cancels its own visit.
 */
function release(opening: Opening): void {
    for (const key of opening.keys) {
        if (owners.get(key) !== opening) continue;

        owners.delete(key);
        router.replaceProp(key, undefined);
    }

    opening.cancel?.();
    opening.untrack?.();
    opening.cancel = undefined;
    opening.untrack = undefined;
}

/**
 * One mounted handle for the protected props of one panel group: it opens them in a single visit, owns that visit's
 * cancel token and clears only the keys it holds when it closes, is superseded or is disposed.
 */
export function usePanelVisit(
    keys: MaybeRefOrGetter<readonly string[]>,
    visit: PanelVisit = (options) => router.reload(options),
) {
    const state = ref<PanelState>("closed");
    let current: Opening | undefined;

    function isCurrent(opening: Opening): boolean {
        return current === opening && opening.generation === protectedViewGeneration.value;
    }

    function settle(opening: Opening, next: PanelState): void {
        if (!isCurrent(opening)) return;

        state.value = next;
    }

    function close(): void {
        const opening = current;
        current = undefined;
        state.value = "closed";

        if (!opening) return;

        release(opening);
        restoreFocus(opening);
    }

    function open(): void {
        const wanted = [...toValue(keys)];
        const group = groupOf(wanted);
        assertFree(wanted, group);

        const previous = current;
        current = undefined;

        if (previous) release(previous);

        const opening: Opening = {
            keys: wanted,
            group,
            generation: protectedViewGeneration.value,
            opener: document.activeElement,
        };

        for (const key of wanted) {
            const owner = owners.get(key);

            if (owner) release(owner);

            owners.set(key, opening);
        }

        current = opening;
        state.value = "loading";
        visit(visitOptions(opening));
    }

    function visitOptions(opening: Opening): PanelVisitOptions {
        return {
            only: [...opening.keys],
            async: true,
            preserveUrl: true,
            preserveErrors: true,
            onCancelToken: (token) => {
                opening.cancel = () => token.cancel();
                opening.untrack = trackProtectedRead(token);
            },
            onSuccess: () => settle(opening, "shown"),
            onHttpException: (response) => {
                settle(opening, REFUSED_STATUSES.includes(response.status) ? "unavailable" : "failed");

                return false;
            },
            onNetworkError: () => {
                settle(opening, "failed");

                return false;
            },
            onFinish: () => {
                opening.untrack?.();
                opening.cancel = undefined;
                opening.untrack = undefined;
            },
        };
    }

    /**
     * Moves focus back to what opened the panel, only while this panel still holds it.
     */
    function restoreFocus(opening: Opening): void {
        if (opening.opener instanceof HTMLElement && opening.opener.isConnected) opening.opener.focus();
    }

    if (getCurrentScope()) onScopeDispose(close);

    return { open, close, retry: open, state: readonly(state) };
}
