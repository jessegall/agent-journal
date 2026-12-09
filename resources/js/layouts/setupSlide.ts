/**
 * Which side the next page of the setup frame slides in from: the right going forward, the left after a Back. A Back
 * button calls slideBack() before it leaves; the next frame to open reads the side once, and forward holds again.
 */
type SlideSide = "forward" | "back";

let nextSide: SlideSide = "forward";

export function slideBack(): void {
    nextSide = "back";
}

/** The transition name of the frame opening now. */
export function slideDirection(): `slide-${SlideSide}` {
    const side = nextSide;
    nextSide = "forward";

    return `slide-${side}`;
}
