import { describe, expect, it, vi } from "vitest";
import { router } from "@inertiajs/vue3";
import { SLIDE_BACK_FLASH, SLIDE_BACK_HEADER, slideDirectionOf, visitBack } from "./setupSlide";

vi.mock("@inertiajs/vue3", () => ({ router: { visit: vi.fn() } }));

describe("the side a setup page slides in from", () => {
    it("is the left on a page a Back opened and the right on any other", () => {
        expect(slideDirectionOf(SLIDE_BACK_FLASH)).toBe("slide-back");
        expect(slideDirectionOf({})).toBe("slide-forward");
    });

    it("is asked of the server by a Back visit", () => {
        visitBack("/account-setup/name");

        const headers = { [SLIDE_BACK_HEADER]: SLIDE_BACK_FLASH.setupSlide };
        expect(router.visit).toHaveBeenCalledWith("/account-setup/name", expect.objectContaining({ headers }));
    });
});
