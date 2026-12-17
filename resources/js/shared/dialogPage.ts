import { inject, provide, shallowRef, type Component, type InjectionKey } from "vue";

/**
 * The name of the page component every dialog page is drawn by.
 */
export const DIALOG_PAGE_COMPONENT = "dialog/Index";

/**
 * The page a dialog page shows over: its component, its values and its address.
 */
export type DialogBackdrop = {
    component: Component;
    props: Record<string, unknown>;
    url: string;
};

/**
 * The last page that was not a dialog page, which a dialog page shows over; none before one was seen.
 */
export const dialogBackdrop = shallowRef<DialogBackdrop | null>(null);

const CLOSE_DIALOG_PAGE: InjectionKey<() => void> = Symbol("closeDialogPage");

/**
 * Gives the parts inside a dialog page the way to close it.
 */
export function provideDialogPageClose(close: () => void): void {
    provide(CLOSE_DIALOG_PAGE, close);
}

/**
 * Closes the dialog page this part stands in; none when the part stands on a page of its own.
 */
export function dialogPageClose(): (() => void) | undefined {
    return inject(CLOSE_DIALOG_PAGE, undefined);
}
