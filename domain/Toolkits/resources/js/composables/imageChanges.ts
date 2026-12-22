import { router } from "@inertiajs/vue3";
import type { RequestPayload } from "@inertiajs/core";
import { ref, type Ref } from "vue";

const RELOADED_PROPS = ["image", "results"];

/**
 * Sends a change of an open image at once and reads the image and the list again; a refused change comes back as the
 * error.
 */
export function useImageChange(): {
    isSending: Ref<boolean>;
    error: Ref<string | null>;
    send: (href: string, change?: RequestPayload, onDone?: () => void) => void;
} {
    const isSending = ref(false);
    const error = ref<string | null>(null);

    function send(href: string, change: RequestPayload = {}, onDone?: () => void): void {
        isSending.value = true;
        error.value = null;

        router.post(href, change, {
            only: RELOADED_PROPS,
            preserveState: true,
            preserveScroll: true,
            onSuccess: () => onDone?.(),
            onError: (errors) => (error.value = Object.values(errors)[0] ?? null),
            onFinish: () => (isSending.value = false),
        });
    }

    return { isSending, error, send };
}
