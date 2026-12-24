import { onBeforeUnmount, watch, type Ref } from "vue";

interface ShownRow {
    element: HTMLElement;
    top: number;
}

/**
 * Keeps what the reader looks at where it stands while rows come in above it. Of the rows in view the first that is
 * still there afterwards is held in place; when none is, as one long row was drawn anew, the distance to the bottom is.
 * When something above the list pushes it down, or its text runs over other lines as it gets wider or narrower, what the
 * reader looks at stays where it is too. A list that follows its bottom is left alone.
 */
export function useKeptPlace(
    list: Ref<HTMLElement | null>,
    options: { rows: string; content: () => unknown; firstKey: () => unknown; isFollowing: Ref<boolean> },
): void {
    let shown: ShownRow[] = [];
    let belowTop = 0;
    let firstKey: unknown;
    let listTop: number | null = null;
    let read: ShownRow | null = null;
    let listWidth = 0;
    const observer = new ResizeObserver(followListBox);

    function rowsInView(element: HTMLElement): ShownRow[] {
        const view = element.getBoundingClientRect();

        return [...element.querySelectorAll<HTMLElement>(options.rows)]
            .map((row) => ({ element: row, box: row.getBoundingClientRect() }))
            .filter(({ box }) => box.bottom > view.top && box.top < view.bottom)
            .map(({ element: row, box }) => ({ element: row, top: box.top }));
    }

    /** The list whose place is kept; none while it follows its newest row. */
    function listToKeep(): HTMLElement | null {
        return options.isFollowing.value ? null : list.value;
    }

    function rememberPlace(): void {
        shown = [];

        const kept = listToKeep();

        if (kept === null) return;

        shown = rowsInView(kept);
        belowTop = kept.scrollHeight - kept.scrollTop;
    }

    function restorePlace(): void {
        const hasRowsAbove = options.firstKey() !== firstKey;

        firstKey = options.firstKey();

        if (list.value === null || shown.length === 0) return;

        const held = shown.find(({ element }) => element.isConnected);

        if (held !== undefined) moveBy(list.value, held.element.getBoundingClientRect().top - held.top);
        else if (hasRowsAbove) moveBy(list.value, list.value.scrollHeight - list.value.scrollTop - belowTop);
    }

    /** Remembers the first row in view and where it stands in the list. */
    function rememberRead(): void {
        const kept = listToKeep();

        if (kept === null) return;

        const [first] = rowsInView(kept);

        read = first ? { element: first.element, top: first.top - kept.getBoundingClientRect().top } : null;
    }

    function followListBox(): void {
        followListTop();
        holdRead();
    }

    function holdRead(): void {
        if (list.value === null) return;

        const hasOtherWidth = list.value.clientWidth !== listWidth;

        listWidth = list.value.clientWidth;

        if (!hasOtherWidth || options.isFollowing.value) return;
        if (read === null || !list.value.contains(read.element)) return;

        const top = read.element.getBoundingClientRect().top - list.value.getBoundingClientRect().top;

        moveBy(list.value, top - read.top);
    }

    function followListTop(): void {
        if (list.value === null) return;

        const top = list.value.getBoundingClientRect().top;
        const distance = listTop === null ? 0 : top - listTop;

        listTop = top;

        if (!options.isFollowing.value) moveBy(list.value, distance);
    }

    function observeList(element: HTMLElement | null, before?: HTMLElement | null): void {
        listTop = null;
        read = null;
        observer.disconnect();
        before?.removeEventListener("scroll", rememberRead);

        if (element === null) return;

        listWidth = element.clientWidth;
        observer.observe(element);
        element.addEventListener("scroll", rememberRead, { passive: true });
    }

    function moveBy(element: HTMLElement, distance: number): void {
        if (Math.abs(distance) < 1) return;

        element.scrollTo({ top: element.scrollTop + distance, behavior: "instant" });
    }

    firstKey = options.firstKey();
    watch(list, observeList, { immediate: true });
    watch(options.content, rememberPlace, { flush: "pre" });
    watch(options.content, restorePlace, { flush: "post" });
    onBeforeUnmount(() => observer.disconnect());
}
