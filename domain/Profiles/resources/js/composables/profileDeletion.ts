import { router } from "@inertiajs/vue3";
import { onBeforeUnmount, onMounted, ref, type Ref } from "vue";

/** How long a deleted profile can still be kept with Undo before the delete is sent. */
export const UNDO_TIME = 5000;

/**
 * Deletes a profile a moment after it is asked, so Undo can still keep it; leaving the page or closing the tab sends the
 * delete at once.
 */
export function useProfileDeletion(href: () => string): {
    isPending: Ref<boolean>;
    start: () => void;
    undo: () => void;
} {
    const isPending = ref(false);
    let timer: ReturnType<typeof setTimeout> | undefined;

    onMounted(() => window.addEventListener("pagehide", sendWhileClosing));

    onBeforeUnmount(() => {
        window.removeEventListener("pagehide", sendWhileClosing);

        if (isPending.value) send();
    });

    /** A closing tab breaks off every request but this one. */
    function sendWhileClosing(): void {
        if (!isPending.value) return;

        undo();
        navigator.sendBeacon(href());
    }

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
