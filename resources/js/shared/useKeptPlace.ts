import { watch, type Ref } from "vue";

interface ShownRow {
    element: HTMLElement;
    top: number;
}

/**
 * Keeps what the reader looks at where it stands while rows come in above it. Of the rows in view the first that is
 * still there afterwards is held in place; when none is, as one long row was drawn anew, the distance to the bottom is.
 * A list that follows its bottom is left alone.
 */
export function useKeptPlace(
    list: Ref<HTMLElement | null>,
    options: { rows: string; content: () => unknown; firstKey: () => unknown; isFollowing: Ref<boolean> },
): void {
    let shown: ShownRow[] = [];
    let belowTop = 0;
    let firstKey: unknown;

    function rowsInView(element: HTMLElement): ShownRow[] {
        const view = element.getBoundingClientRect();

        return [...element.querySelectorAll<HTMLElement>(options.rows)]
            .map((row) => ({ element: row, box: row.getBoundingClientRect() }))
            .filter(({ box }) => box.bottom > view.top && box.top < view.bottom)
            .map(({ element: row, box }) => ({ element: row, top: box.top }));
    }

    function rememberPlace(): void {
        shown = [];

        if (list.value === null || options.isFollowing.value) return;

        shown = rowsInView(list.value);
        belowTop = list.value.scrollHeight - list.value.scrollTop;
    }

    function restorePlace(): void {
        const hasRowsAbove = options.firstKey() !== firstKey;

        firstKey = options.firstKey();

        if (list.value === null || shown.length === 0) return;

        const held = shown.find(({ element }) => element.isConnected);

        if (held !== undefined) moveBy(list.value, held.element.getBoundingClientRect().top - held.top);
        else if (hasRowsAbove) moveBy(list.value, list.value.scrollHeight - list.value.scrollTop - belowTop);
    }

    function moveBy(element: HTMLElement, distance: number): void {
        if (Math.abs(distance) < 1) return;

        element.scrollTo({ top: element.scrollTop + distance, behavior: "instant" });
    }

    firstKey = options.firstKey();
    watch(options.content, rememberPlace, { flush: "pre" });
    watch(options.content, restorePlace, { flush: "post" });
}
