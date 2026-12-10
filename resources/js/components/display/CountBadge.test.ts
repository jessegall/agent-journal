// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import CountBadge from "@components/display/CountBadge.vue";

describe("CountBadge", () => {
    it("shows nothing at zero and the count above it", () => {
        expect(mount(CountBadge, { props: { count: 0 } }).text()).toBe("");
        expect(mount(CountBadge, { props: { count: 7 } }).text()).toBe("7");
    });

    it("caps a large count and hides itself from assistive technology", () => {
        const badge = mount(CountBadge, { props: { count: 100 } });

        expect(badge.text()).toBe("99+");
        expect(badge.get("span").attributes("aria-hidden")).toBe("true");
        expect(mount(CountBadge, { props: { count: 12, max: 9 } }).text()).toBe("9+");
    });
});
