import { describe, expect, it } from "vitest";
import { slideBack, slideDirection } from "./setupSlide";

describe("the side a setup page slides in from", () => {
    it("is the right going forward and the left once after a Back", () => {
        expect(slideDirection()).toBe("slide-forward");

        slideBack();

        expect(slideDirection()).toBe("slide-back");
        expect(slideDirection()).toBe("slide-forward");
    });
});
