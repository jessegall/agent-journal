// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import LinkDetails from "./LinkDetails.vue";

const LINK = {
    version: 2,
    origin: "https://journal.example",
    endsAt: "2027-01-06T14:02:00+00:00",
    sharedBy: "Robin",
    isTemporary: true,
    isPaused: true,
    asksPassword: false,
    canBeShown: false,
    takesComments: false,
};

describe("shared link details", () => {
    it("shows the link values and the temporary and paused marks", () => {
        const details = mount(LinkDetails, { props: { link: LINK } as never });

        expect(details.text()).toContain("2");
        expect(details.get("[data-link-origin]").text()).toBe(LINK.origin);
        expect(details.get("[data-link-ends]").text()).toContain("GMT");
        expect(details.get("[data-link-shared-by]").text()).toContain(LINK.sharedBy);
        expect(details.find("[data-link-temporary]").exists()).toBe(true);
        expect(details.find("[data-link-paused]").exists()).toBe(true);
    });
});
