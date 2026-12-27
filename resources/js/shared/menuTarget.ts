/** The key of the menu of a page. */
export const PAGE = "page";

const TEXT = "text";
const MARKED = "[data-context-menu]";
const EDITABLE = 'input, textarea, select, [contenteditable="true"], [contenteditable=""], [data-native-menu]';
const PARENT_MENU = "[data-parent-menu]";
const INTERACTIVE = 'button, a, input, select, textarea, [role="button"], [role="link"], [tabindex]';

/**
 * The element a menu opens on, its mark, the element focus goes back to when it closes, the text selected when it
 * opened on a selection, and the name of its record when it opened from the record's dots.
 */
export type MenuTarget = {
    mark: string;
    element: HTMLElement;
    opener: HTMLElement;
    selectedText?: string;
    title?: string;
};

/** The key and subject a mark names: split at its first slash, the subject decoded once. */
export function splitMark(mark: string): { key: string; subject: string } {
    const slash = mark.indexOf("/");

    if (slash === -1) return { key: mark, subject: "" };

    return { key: mark.slice(0, slash), subject: decodeURIComponent(mark.slice(slash + 1)) };
}

/** Whether a selection of text holds the element. */
function isInSelection(element: Element): boolean {
    const selection = window.getSelection();

    return selection !== null && !selection.isCollapsed && selection.containsNode(element, true);
}

/** The mark of the menu of the page at the address. */
export function pageMarkOf(address: string): string {
    return `${PAGE}/${encodeURIComponent(address)}`;
}

/** Whether a menu of the key gets the page's menu below it: every menu but the page's own and a text's. */
export function hasPageMenuBelow(key: string): boolean {
    return key !== PAGE && key !== TEXT;
}

/** The target of the open page's menu, which gives focus back to the opener when it closes. */
function pageTargetOf(opener: HTMLElement): MenuTarget {
    return { mark: pageMarkOf(window.location.pathname), element: document.body, opener };
}

/**
 * The nearest marked element from the start up; none past an unmarked control, such as a link in a text. A control with
 * data-parent-menu opens the menu of the element it stands in.
 */
export function markedElementOf(start: Element): HTMLElement | null {
    let element: Element | null = start;

    while (element !== null && !element.matches(MARKED)) {
        if (element.matches(INTERACTIVE) && !element.matches(PARENT_MENU)) return null;

        element = element.parentElement;
    }

    return element as HTMLElement | null;
}

/**
 * The target a menu opens on from an element: a field's text menu, a selection's text menu, the nearest marked element's
 * menu, or else the open page's menu.
 */
export function menuTargetOf(start: Element): MenuTarget {
    const field = start.closest<HTMLElement>(EDITABLE);
    const opener = start instanceof HTMLElement ? start : document.body;

    if (field !== null) return { mark: `${TEXT}/field`, element: field, opener: field };

    if (isInSelection(start)) {
        const selectedText = window.getSelection()?.toString() ?? "";

        return { mark: `${TEXT}/selection`, element: opener, opener, selectedText };
    }

    const element = markedElementOf(start);
    const mark = element?.dataset.contextMenu;

    return element && mark ? { mark, element, opener: element } : pageTargetOf(opener);
}

/** The target a right click opens: the one of the element under the pointer, or the open page's. */
export function pointerTargetOf(event: MouseEvent): MenuTarget {
    const start = event.target instanceof Element ? event.target : document.body;

    return menuTargetOf(start);
}

/** The target the Menu key or Shift+F10 opens: the one of the focused element, or the open page's. */
export function focusedTargetOf(focused: Element | null): MenuTarget {
    return menuTargetOf(focused ?? document.body);
}

/** Whether a target's element no longer stands for its menu: it left the page, or its mark changed. */
export function isTargetGone(target: MenuTarget): boolean {
    if (!target.element.isConnected) return true;

    return hasPageMenuBelow(splitMark(target.mark).key) && target.element.dataset.contextMenu !== target.mark;
}
