const FIELD = "input:not([type=hidden]):not([disabled]), select:not([disabled]), textarea:not([disabled])";

/** Puts the cursor in the first field of the element; one without a field leaves it where it is. */
export function focusFirstField(element: HTMLElement | null): void {
    element?.querySelector<HTMLElement>(FIELD)?.focus();
}

/** Puts the cursor in the first field of the content of a dialog, unless something in the dialog already has it. */
export function focusFirstFieldOfDialog(content: HTMLElement | null): void {
    const active = document.activeElement;
    const isCursorFree = active === document.body || active?.getAttribute("role") === "dialog";

    if (isCursorFree) focusFirstField(content);
}
