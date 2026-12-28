import { onBeforeUnmount, watch, type Ref } from "vue";

type KeptPlaceOptions = { rows: string; content: () => unknown; isFollowing: Ref<boolean> };

/** Something the reader sees, and how far below the start of what scrolls it stands on the screen. */
interface SeenPart {
    element: HTMLElement;
    place: number;
}

/**
 * Keeps what the reader looks at where it stands, whatever changes around it, such as rows that load above. Of what is in
 * view the first part that is still there is held; when none is, the distance to the bottom is. A list that follows its
 * bottom is left alone.
 */
export function useKeptPlace(list: Ref<HTMLElement | null>, { rows, content, isFollowing }: KeptPlaceOptions): void {
    let seen: SeenPart[] = [];
    let belowTop = 0;
    const observer = new ResizeObserver(holdPlace);

    /** A change may come in with the same frame as a scroll: it is made good before the new place is remembered. */
    function noteScroll(): void {
        holdPlace();
        rememberPlace();
    }

    function rememberPlace(): void {
        const element = list.value;

        if (element === null) return;

        seen = partsInView(element, rows).map((part) => ({ element: part, place: placeOf(part, element) }));
        belowTop = element.scrollHeight - element.scrollTop;
    }

    /** Puts what the reader looks at back; a list that follows its bottom moved on purpose. */
    function holdPlace(): void {
        if (isFollowing.value) return rememberPlace();
        if (list.value === null || seen.length === 0) return;

        const distance = distanceMoved(list.value);

        if (Math.abs(distance) < 1) return;

        list.value.scrollTo({ top: list.value.scrollTop + distance, behavior: "instant" });
        rememberPlace();
    }

    /** How far the change moved what the reader looks at; what the reader scrolled meanwhile does not count. */
    function distanceMoved(element: HTMLElement): number {
        for (const { element: part, place } of seen) {
            const shown = shownAgain(part);

            if (shown !== null) return placeOf(shown, element) - place;
        }

        return element.scrollHeight - element.scrollTop - belowTop;
    }

    function holdNewContent(): void {
        if (list.value === null) return;

        observeContent(list.value);
        holdPlace();
    }

    function observeContent(element: HTMLElement): void {
        observer.observe(element);

        for (const child of element.children) observer.observe(child);
    }

    function observeList(element: HTMLElement | null, before?: HTMLElement | null): void {
        seen = [];
        observer.disconnect();
        before?.removeEventListener("scroll", noteScroll);

        if (element === null) return;

        observeContent(element);
        element.addEventListener("scroll", noteScroll, { passive: true });
    }

    watch(list, observeList, { immediate: true });
    watch(isFollowing, noteScroll, { flush: "sync" });
    watch(content, holdNewContent, { flush: "post" });
    onBeforeUnmount(() => {
        observer.disconnect();
        list.value?.removeEventListener("scroll", noteScroll);
    });
}

/** Where the element stands on the screen when nothing is scrolled, without the shift of a row that is moving. */
function placeOf(element: HTMLElement, list: HTMLElement): number {
    return element.getBoundingClientRect().top + list.scrollTop - shiftOf(element, list);
}

function shiftOf(element: HTMLElement, list: HTMLElement): number {
    let shift = 0;
    let part: HTMLElement | null = element;

    while (part !== null && part !== list) {
        if ((part.getAnimations?.() ?? []).length > 0) shift += new DOMMatrix(getComputedStyle(part).transform).m42;

        part = part.parentElement;
    }

    return shift;
}

/** The element, or the one that was drawn anew with its id; none when it is gone. */
function shownAgain(element: HTMLElement): HTMLElement | null {
    if (element.isConnected) return element;

    return element.id.length > 0 ? document.getElementById(element.id) : null;
}

/** What the reader sees: the first part that starts in view, however deep in a long row, and then the rows. */
function partsInView(list: HTMLElement, rows: string): HTMLElement[] {
    const view = list.getBoundingClientRect();

    const inView = rowsInView([...list.querySelectorAll<HTMLElement>(rows)], view);
    const [first] = inView;
    const isCutOff = first !== undefined && first.getBoundingClientRect().top < view.top;
    const start = isCutOff ? partStartingIn(first, view) : null;

    return start === null ? inView : [start, ...inView];
}

/** The rows in view. They stand in order, so only those near the view are measured, however long the list is. */
function rowsInView(rows: HTMLElement[], view: DOMRect): HTMLElement[] {
    let [start, end] = [0, rows.length];

    while (start < end) {
        const middle = (start + end) >> 1;

        if (rows[middle].getBoundingClientRect().bottom > view.top) end = middle;
        else start = middle + 1;
    }

    const below = rows.findIndex((row, index) => index >= start && row.getBoundingClientRect().top >= view.bottom);

    return rows.slice(start, below === -1 ? undefined : below);
}

/** The first part inside this one that starts in view; none when a single part fills it. */
function partStartingIn(part: HTMLElement, view: DOMRect): HTMLElement | null {
    for (const child of part.children) {
        if (!(child instanceof HTMLElement)) continue;

        const box = child.getBoundingClientRect();
        const hasSize = box.height > 0;

        if ((hasSize && box.bottom <= view.top) || !isInFlow(child, hasSize)) continue;
        if (hasSize && box.top >= view.top) return box.top < view.bottom ? child : null;

        const start = partStartingIn(child, view);

        if (start !== null) return start;
    }

    return null;
}

/** Whether the element takes its place in the text: one that stays in view, floats or is hidden does not. */
function isInFlow(element: HTMLElement, hasSize: boolean): boolean {
    const { display, position } = getComputedStyle(element);

    return hasSize ? !["absolute", "fixed", "sticky"].includes(position) : display === "contents";
}
