import { reactive, shallowRef, triggerRef } from "vue";
import { forgetStored, keepStored, readStored } from "@shared/browserStorage";

/** When the rows of the sidebar that hold more rows are open. */
export type MenuFolds = {
    isShown: (key: string, isInside: boolean) => boolean;
    pressArrow: (key: string, isInside: boolean) => void;
    enter: (key: string) => void;
    leaveAllBut: (inside: ReadonlySet<string>) => void;
    holdAbove: (menu: Element, pressed: Element) => void;
    release: () => void;
};

const KEPT = "sidebar-kept";
const OPEN = "open";

// What the browser keeps, read again after each press on an arrow.
const stored = shallowRef({ isKept: (key: string): boolean => readStored("local", `${KEPT}.${key}`) === OPEN });
// The folds an arrow closed while the open page stood inside them, until the user leaves them.
const closed = reactive(new Set<string>());
// The folds that stay open while the mouse is over the menu, so nothing under it moves.
const held = reactive(new Set<string>());

/**
 * A fold is open while the open page stands inside it or while its arrow keeps it, which the browser remembers. The
 * sidebar and the phone's sheet share what is open.
 */
export function useMenuFolds(): MenuFolds {
    function isShown(key: string, isInside: boolean): boolean {
        return held.has(key) || (!closed.has(key) && (isInside || stored.value.isKept(key)));
    }

    function pressArrow(key: string, isInside: boolean): void {
        const isClosing = isShown(key, isInside);

        held.delete(key);
        closed.delete(key);

        if (isClosing) {
            forgetStored("local", `${KEPT}.${key}`);
            if (isInside) closed.add(key);
        } else {
            keepStored("local", `${KEPT}.${key}`, OPEN);
        }

        triggerRef(stored);
    }

    function enter(key: string): void {
        closed.delete(key);
    }

    function leaveAllBut(inside: ReadonlySet<string>): void {
        for (const key of closed) {
            if (!inside.has(key)) closed.delete(key);
        }
    }

    function holdAbove(menu: Element, pressed: Element): void {
        for (const fold of menu.querySelectorAll<HTMLElement>('[data-fold-key][aria-expanded="true"]')) {
            const isAbove = fold.compareDocumentPosition(pressed) & Node.DOCUMENT_POSITION_FOLLOWING;

            if (isAbove && fold.dataset.foldKey) held.add(fold.dataset.foldKey);
        }
    }

    function release(): void {
        held.clear();
    }

    return { isShown, pressArrow, enter, leaveAllBut, holdAbove, release };
}
