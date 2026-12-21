import { nextTick, onMounted, shallowRef, watch, type Ref } from "vue";
import { useFollowBottom } from "@shared/useFollowBottom";

/**
 * Where a reader stands after a change of tab: a tab begins right under the row of tabs once that row stands at the top,
 * and the tab that is read from its end, such as a terminal, opens there and follows what is added to it.
 */
export function useTabScroll<Tab>(
    tabs: Ref<HTMLElement | null>,
    active: Ref<Tab>,
    readFromEnd: Tab,
    content: () => unknown,
): void {
    const followed = shallowRef<HTMLElement | null>(null);

    async function showTab(): Promise<void> {
        await nextTick();

        const row = tabs.value;
        const pane = row?.closest<HTMLElement>("[data-reader-scroll]") ?? null;
        const isReadFromEnd = active.value === readFromEnd;

        followed.value = isReadFromEnd ? pane : null;

        if (row === null || pane === null || isReadFromEnd) return;

        const start = row.getBoundingClientRect().top - pane.getBoundingClientRect().top + pane.scrollTop;

        pane.scrollTop = Math.min(pane.scrollTop, start);
    }

    useFollowBottom(followed, content);
    onMounted(showTab);
    watch(active, showTab);
}
