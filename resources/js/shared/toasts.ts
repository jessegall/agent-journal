import { ref } from "vue";

// The one toast the frame's corner shows: any part of the app shows a short notice through it.

const SHOWN_FOR_MS = 4000;

/** The notice on screen; none while no toast shows. */
export const shownToast = ref<string | null>(null);

/** The timer that hides the notice on screen. */
const hideTimer = ref<ReturnType<typeof setTimeout> | undefined>(undefined);

/**
 * Shows a notice in the frame's corner for a few seconds, replacing the one on screen.
 */
export function showToast(text: string): void {
    shownToast.value = text;
    clearTimeout(hideTimer.value);
    hideTimer.value = setTimeout(() => {
        shownToast.value = null;
    }, SHOWN_FOR_MS);
}
