import { router } from "@inertiajs/vue3";

/**
 * Which side the next page of the setup frame slides in from: the left for a stage before the one shown last, or after
 * a press on Back, and the right for every other.
 */
export class SetupSlide {
    private shownStage: number | null = null;
    private isGoingBack = false;

    /** Visits a setup page by its Back; the page it opens slides in from the left. */
    public goBack(href: string): void {
        this.isGoingBack = true;
        router.visit(href, { onCancel: () => (this.isGoingBack = false) });
    }

    /** The transition of a page that opens at this stage; a page outside the stages has none. */
    public transitionTo(stage: number | null): "slide-forward" | "slide-back" {
        const isBefore = stage !== null && this.shownStage !== null && stage < this.shownStage;
        const transition = this.isGoingBack || isBefore ? "slide-back" : "slide-forward";

        this.shownStage = stage;
        this.isGoingBack = false;

        return transition;
    }
}

/** The one setup frame of this browser tab. */
export const setupSlide = new SetupSlide();
