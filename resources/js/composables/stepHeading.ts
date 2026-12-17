import { inject, provide, type InjectionKey } from "vue";

/** How large a setup step's heading stands: a page's own, or one inside a dialog that has a title of its own. */
export type StepHeadingSize = "page" | "dialog";

const STEP_HEADING_SIZE: InjectionKey<StepHeadingSize> = Symbol("step heading size");

/**
 * Gives every setup step drawn inside the calling component the heading size of a dialog.
 */
export function provideDialogStepHeadings(): void {
    provide(STEP_HEADING_SIZE, "dialog");
}

/**
 * The heading size of a setup step where it stands: a dialog's inside a dialog, a page's anywhere else.
 */
export function stepHeadingSize(): StepHeadingSize {
    return inject(STEP_HEADING_SIZE, "page");
}
