import { ref } from "vue";

// The toasts the frame's corner shows: any part of the app shows a short notice through them.

/** The meaning of a toast: something went well, something went wrong, or only news. */
export type ToastTone = "good" | "danger" | "info";

/** The one action a toast offers, such as taking back the change it reports. */
export type ToastAction = { label: string; run: () => void };

/** One toast on screen. */
export type ShownToast = {
    id: number;
    text: string;
    tone: ToastTone;
    action?: ToastAction;
};

const MOST_SHOWN = 3;

/** The toasts on screen, oldest first. */
export const shownToasts = ref<ShownToast[]>([]);

/** The number the next toast takes. */
const nextId = ref(1);

/**
 * Shows a notice in the frame's corner until it runs out or is closed; the oldest leaves when more than three show.
 */
export function showToast(text: string, tone: ToastTone, action?: ToastAction): void {
    const toast = { id: nextId.value, text, tone, ...(action ? { action } : {}) };

    nextId.value += 1;
    shownToasts.value = [...shownToasts.value, toast].slice(-MOST_SHOWN);
}

/** The id of the notice shown last. */
const shownNoticeId = ref<unknown>();

/**
 * Shows the notice of a page action once, with the action beside it, also when a second read brings it to the page again.
 */
export function showNotice(text: string, id: unknown, action?: ToastAction): void {
    if (id !== undefined && id === shownNoticeId.value) return;

    shownNoticeId.value = id;
    showToast(text, "good", action);
}

/**
 * Takes a toast off the screen.
 */
export function dismissToast(id: number): void {
    shownToasts.value = shownToasts.value.filter((toast) => toast.id !== id);
}
