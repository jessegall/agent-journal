import type { InjectionKey, Ref } from "vue";

/** Whether an EasedHeight is easing to a new height now, so content inside it can wait until it is not. */
export const easedHeightEasingKey: InjectionKey<Readonly<Ref<boolean>>> = Symbol("easedHeightEasing");

/** Whether the viewer asked for less motion, in which case nothing eases. */
export function prefersReducedMotion(): boolean {
    return window.matchMedia?.("(prefers-reduced-motion: reduce)").matches === true;
}
