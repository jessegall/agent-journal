import { router } from "@inertiajs/vue3";
import { mount, type VueWrapper } from "@vue/test-utils";
import { defineComponent, nextTick, type Component } from "vue";
import { vi } from "vitest";
import { hosted } from "@shared/testing/pageActionHost";
import type { PageComponentData } from "@generated/types/core";
import { useDialog, type DialogValues } from "@shared/useDialog";

const OPENED_AS = { key: "test.dialog", recordId: null };

/**
 * Opens a dialog of the server on the page, read with the given content, or still waiting without it.
 */
export async function mountOpenedDialog(dialog: Component, content?: object): Promise<VueWrapper> {
    useDialog().open({ ...OPENED_AS, component: { path: "" } } as never, { title: "Dialog" });

    const view = mount(dialog, { attachTo: document.body });

    if (content) await bringDialogContent(view, content);

    return view;
}

/**
 * Opens a dialog of the server the way a page does, by the name of its component, so its actions work too.
 */
export async function mountDialogOnPage(component: PageComponentData, content: object): Promise<VueWrapper> {
    const view = mount(hosted(defineComponent({ template: "<main />" })), { attachTo: document.body });

    useDialog().open({ ...OPENED_AS, component } as never, { title: "Dialog" });
    useDialog().take({ openedAs: OPENED_AS, ...content } as unknown as DialogValues);
    finishDialogRead();
    await vi.dynamicImportSettled();
    await nextTick();

    return view;
}

/**
 * Brings the open dialog what a read of it gives.
 */
export async function bringDialogContent(view: VueWrapper, content: object): Promise<void> {
    const brought = { openedAs: OPENED_AS, ...content } as unknown as DialogValues;

    useDialog().take(brought);
    finishDialogRead();
    await view.setProps({ content: brought });
    await nextTick();
}

/**
 * Ends the read of the whole dialog, as Inertia does once its answer is on the page.
 */
export function finishDialogRead(): void {
    const reads = vi.mocked(router.reload).mock?.calls.map(([asked]) => asked) ?? [];

    reads.findLast((asked) => asked?.only?.join() === "dialog")?.onFinish?.(undefined as never);
}

/**
 * Closes the dialog and empties the page, for the next test.
 */
export function closeOpenedDialog(view: VueWrapper): void {
    useDialog().close();
    view.unmount();
    document.body.innerHTML = "";
}
