import { nextTick, onMounted, shallowRef, watch, type Ref } from "vue";
import { useFollowBottom } from "@shared/useFollowBottom";

/**
 * Where a reader stands after a change of tab: a tab begins right under the row of tabs once that row stands at the top,
 * and tabs read from their end open there and follow what is added to them. A tab opened at a place of its own, such as
 * one message, is left alone.
 */
export function useTabScroll<Tab>(
    tabs: Ref<HTMLElement | null>,
    active: Ref<Tab>,
    readFromEnd: readonly Tab[],
    content: () => unknown,
    hasOwnPlace: () => boolean = () => false,
): void {
    const followed = shallowRef<HTMLElement | null>(null);

    async function showTab(): Promise<void> {
        await nextTick();

        if (hasOwnPlace()) {
            followed.value = null;

            return;
        }

        const row = tabs.value;
        const pane = row?.closest<HTMLElement>("[data-reader-scroll]") ?? null;
        const isReadFromEnd = readFromEnd.includes(active.value);

        followed.value = isReadFromEnd ? pane : null;

        if (row === null || pane === null || isReadFromEnd) return;

        const start = row.getBoundingClientRect().top - pane.getBoundingClientRect().top + pane.scrollTop;

        pane.scrollTop = Math.min(pane.scrollTop, start);
    }

    useFollowBottom(followed, content);
    onMounted(showTab);
    watch(active, showTab);
}
