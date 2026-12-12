import { describe, expect, it, vi } from "vitest";
import { router } from "@inertiajs/vue3";
import { SetupSlide } from "./setupSlide";

vi.mock("@inertiajs/vue3", () => ({ router: { visit: vi.fn() } }));

describe("the side a setup page slides in from", () => {
    it("is the left for an earlier stage and the right for a later one", () => {
        const slide = new SetupSlide();

        expect(slide.transitionTo(2)).toBe("slide-forward");
        expect(slide.transitionTo(3)).toBe("slide-forward");
        expect(slide.transitionTo(1)).toBe("slide-back");
    });

    it("is the left once after a press on Back, also within a stage", () => {
        const slide = new SetupSlide();
        slide.transitionTo(2);
        slide.goBack("/setup/github");

        expect(router.visit).toHaveBeenCalledWith("/setup/github", expect.anything());
        expect(slide.transitionTo(2)).toBe("slide-back");
        expect(slide.transitionTo(2)).toBe("slide-forward");
    });
});
