// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import SwitchMark from "./SwitchMark.vue";

describe("SwitchMark", () => {
    it("draws the track in the brand colour with the knob moved over when on, and plain when off", () => {
        const on = mount(SwitchMark, { props: { checked: true } });
        const off = mount(SwitchMark, { props: { checked: false } });

        expect(on.classes()).toContain("bg-brand");
        expect(on.get("span span").classes()).toContain("translate-x-2.5");
        expect(off.classes()).toContain("bg-border-3");
        expect(off.attributes("aria-hidden")).toBe("true");
    });
});
