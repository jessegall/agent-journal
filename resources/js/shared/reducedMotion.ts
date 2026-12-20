/** Whether the viewer asked for less motion, in which case nothing eases. */
export function prefersReducedMotion(): boolean {
    return window.matchMedia?.("(prefers-reduced-motion: reduce)").matches === true;
}
