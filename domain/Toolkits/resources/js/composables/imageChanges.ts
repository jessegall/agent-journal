import type { RequestPayload } from "@inertiajs/core";
import { computed, ref, type ComputedRef, type Ref } from "vue";
import { createChangeQueue, useSaveStatus } from "@shared/savedChange";

const RELOADED_PROPS = ["image", "results"];

/**
 * Sends a change of an open image at once and reads the image and the list again; a refused change comes back as the
 * error.
 */
export function useImageChange(): {
    isSending: ComputedRef<boolean>;
    error: Ref<string | null>;
    send: (href: string, change?: RequestPayload, onDone?: () => void) => void;
} {
    const { status, show } = useSaveStatus();
    const error = ref<string | null>(null);
    const sendChange = createChangeQueue();

    function send(href: string, change: RequestPayload = {}, onDone: () => void = () => undefined): void {
        error.value = null;

        sendChange({
            request: () => ({ href, data: change, only: RELOADED_PROPS }),
            show,
            take: () => {
                onDone();

                return true;
            },
            refuse: (reason) => (error.value = reason),
        });
    }

    return { isSending: computed(() => status.value === "saving"), error, send };
}
