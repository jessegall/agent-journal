import { ref } from "vue";

// The toasts the frame's corner shows: any part of the app shows a short notice through them.

/** The meaning of a toast: something went well, something went wrong, or only news. */
export type ToastTone = "good" | "danger" | "info";

/** One toast on screen. */
export type ShownToast = {
    id: number;
    text: string;
    tone: ToastTone;
};

const MOST_SHOWN = 3;

/** The toasts on screen, oldest first. */
export const shownToasts = ref<ShownToast[]>([]);

/** The number the next toast takes. */
const nextId = ref(1);

/**
 * Shows a notice in the frame's corner until it runs out or is closed; the oldest leaves when more than three show.
 */
export function showToast(text: string, tone: ToastTone): void {
    const toast = { id: nextId.value, text, tone };

    nextId.value += 1;
    shownToasts.value = [...shownToasts.value, toast].slice(-MOST_SHOWN);
}

/**
 * Takes a toast off the screen.
 */
export function dismissToast(id: number): void {
    shownToasts.value = shownToasts.value.filter((toast) => toast.id !== id);
}
