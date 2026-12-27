import { computed, onBeforeUnmount, shallowRef, watch, type ComputedRef, type ShallowRef } from "vue";

/** How long the content of a window outlives it, for the page that draws the same window again right after. */
export const REDRAW_TIME = 1000;

const lastContents = new Map<string, object>();

/**
 * What a window shows: its newest content, or the last it had while that is fetched again, also when a new page draws
 * the window anew. One that was closed starts empty.
 */
export function useKeptContent<Content extends object>(
    key: string,
    content: () => Content | null | undefined,
    isOpen: () => boolean = () => true,
): { shown: Readonly<ShallowRef<Content | null>>; isRefreshing: ComputedRef<boolean> } {
    const last = (lastContents.get(key) as Content | undefined) ?? null;
    const shown = shallowRef(last) as ShallowRef<Content | null>;
    const isRefreshing = computed(() => shown.value !== null && !content());

    watch([content, isOpen], follow, { immediate: true });

    onBeforeUnmount(() => {
        const left = shown.value;

        setTimeout(() => lastContents.get(key) === left && lastContents.delete(key), REDRAW_TIME);
    });

    function follow([newest, open]: [Content | null | undefined, boolean]): void {
        if (newest) {
            shown.value = newest;
            lastContents.set(key, newest);
        } else if (!open) {
            shown.value = null;
            lastContents.delete(key);
        }
    }

    return { shown, isRefreshing };
}
