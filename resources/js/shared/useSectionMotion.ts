import { onBeforeUpdate, onUpdated, type Ref } from "vue";
import type { ListResultsData } from "@/generated/types/core";
import { LIST_MOTION } from "@shared/listMotion";
import { prefersReducedMotion } from "@shared/reducedMotion";

/** One element of the list as it stood before a change; its section is none for a heading. */
type ItemPosition = { element: HTMLElement; top: number; section: string | undefined };

type Snapshot = { positions: ItemPosition[]; scrollTop: number; focused: HTMLElement | null };

const EASING = "ease-in-out";

/** How far an item glides at most; one from further away stands in its new place at once. */
const FARTHEST = 2000;

/**
 * Moves the items of a list with sections to their new places. An item that changes section glides from the one to the
 * other, the focus goes along with it, and a list that is scrolled stays where it is read. A list without sections keeps
 * the motion it is given.
 */
export function useSectionMotion(
    list: Readonly<Ref<HTMLElement | null>>,
    results: () => ListResultsData,
    setPlainMotion: (isOn: boolean) => void,
): void {
    let shown = results();
    let before: Snapshot | null = null;
    let running: Animation[] = [];
    let isPlainMotionOff = false;

    onBeforeUpdate(() => {
        const hasSections = shown.sections.length > 0 || results().sections.length > 0;

        before = hasSections && list.value ? snapshotOf(list.value) : null;
    });

    onUpdated(() => {
        const isSameList = isReordered(shown, results());

        shown = results();
        switchPlainMotion(before === null);

        if (before === null || list.value === null) return;

        running.forEach((animation) => animation.cancel());
        running = [];

        if (isSameList) holdReadingPosition(list.value, before);
        if (before.focused?.isConnected) before.focused.focus({ preventScroll: true });
        if (!prefersReducedMotion()) glide(list.value, before.positions);
    });

    function switchPlainMotion(isOn: boolean): void {
        if (isOn !== isPlainMotionOff || prefersReducedMotion()) return;

        isPlainMotionOff = !isOn;
        setPlainMotion(isOn);
    }

    function glide(element: HTMLElement, positions: ItemPosition[]): void {
        const before = new Map(positions.map((position) => [position.element, position]));

        const moves = childrenOf(element).flatMap((child) => {
            const frames = framesOf(child, before.get(child));

            return frames === null ? [] : [{ child, frames }];
        });

        running = moves.map(({ child, frames }) => child.animate(frames, { ...LIST_MOTION, easing: EASING }));
    }
}

/** Whether the same page of the same list came back, so at most the order of its items changed. */
function isReordered(before: ListResultsData, now: ListResultsData): boolean {
    return before.total === now.total && before.pager.page === now.pager.page;
}

function childrenOf(list: HTMLElement): HTMLElement[] {
    return [...list.children].filter((child) => child instanceof HTMLElement);
}

function scrollerOf(list: HTMLElement): HTMLElement | null {
    return list.closest<HTMLElement>("[scroll-region]");
}

function snapshotOf(list: HTMLElement): Snapshot {
    const focused = document.activeElement;

    return {
        positions: childrenOf(list).map((element) => ({
            element,
            top: element.getBoundingClientRect().top,
            section: element.dataset.section,
        })),
        scrollTop: scrollerOf(list)?.scrollTop ?? 0,
        focused: focused instanceof HTMLElement && list.contains(focused) ? focused : null,
    };
}

/** Scrolls so that the first item in view that kept its section stands where it stood. */
function holdReadingPosition(list: HTMLElement, before: Snapshot): void {
    const scroller = scrollerOf(list);

    if (scroller === null || before.scrollTop === 0) return;

    const headingHeight = list.querySelector<HTMLElement>("[data-list-group]")?.offsetHeight ?? 0;
    const firstLine = scroller.getBoundingClientRect().top + headingHeight;

    const held = before.positions.find(
        ({ element, top, section }) =>
            section !== undefined && element.isConnected && element.dataset.section === section && top >= firstLine,
    );

    if (held === undefined) return;

    scroller.scrollTop = before.scrollTop;
    scroller.scrollTop += held.element.getBoundingClientRect().top - held.top;
}

/** How the element moves from where it stood; none for one that stands where it stood. A new one fades in. */
function framesOf(element: HTMLElement, before: ItemPosition | undefined): Keyframe[] | null {
    if (before === undefined) return [{ opacity: 0 }, { opacity: 1 }];

    const distance = before.top - element.getBoundingClientRect().top;

    if (Math.abs(distance) < 1 || Math.abs(distance) > FARTHEST) return null;

    const layer = before.section === element.dataset.section ? {} : { zIndex: 1 };

    return [
        { transform: `translateY(${distance}px)`, ...layer },
        { transform: "none", ...layer },
    ];
}
