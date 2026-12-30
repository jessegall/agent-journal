import { router } from "@inertiajs/vue3";
import type { FormDataConvertible } from "@inertiajs/core";
import { ref } from "vue";

type Values = Record<string, FormDataConvertible>;

/**
 * Saves values from a dialog one after the other. What is given while an earlier save runs is sent when that ends, and
 * only the newest of it, so the last choice is the one that stays.
 */
export function useSavedInTurn() {
    const isSaving = ref(false);
    let next: (() => void) | null = null;

    function save(href: string, values: Values, onSaved: () => void = () => {}): void {
        if (isSaving.value) {
            next = () => save(href, values, onSaved);

            return;
        }

        isSaving.value = true;

        router.post(href, values, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => onSaved(),
            onFinish: sendNext,
        });
    }

    function sendNext(): void {
        const waiting = next;

        isSaving.value = false;
        next = null;
        waiting?.();
    }

    return { isSaving, save };
}
