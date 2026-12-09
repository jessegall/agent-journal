import { describe, expect, it } from "vitest";
import { SLIDE_BACK_FLASH, slideDirectionOf } from "./setupSlide";

describe("the side a setup page slides in from", () => {
    it("is the left on a page a Back opened and the right on any other", () => {
        expect(slideDirectionOf(SLIDE_BACK_FLASH)).toBe("slide-back");
        expect(slideDirectionOf({})).toBe("slide-forward");
    });
});
