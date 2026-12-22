import { router } from "@inertiajs/vue3";
import { onBeforeUnmount, ref, type Ref } from "vue";

/** How long a deleted profile can still be kept with Undo before the delete is sent. */
export const UNDO_TIME = 5000;

/**
 * Deletes a profile a moment after it is asked, so Undo can still keep it; leaving the page sends the delete at once.
 */
export function useProfileDeletion(href: () => string): {
    isPending: Ref<boolean>;
    start: () => void;
    undo: () => void;
} {
    const isPending = ref(false);
    let timer: ReturnType<typeof setTimeout> | undefined;

    onBeforeUnmount(() => {
        if (isPending.value) send();
    });

    function send(): void {
        clearTimeout(timer);
        isPending.value = false;
        router.post(href());
    }

    function start(): void {
        isPending.value = true;
        timer = setTimeout(send, UNDO_TIME);
    }

    function undo(): void {
        clearTimeout(timer);
        isPending.value = false;
    }

    return { isPending, start, undo };
}
