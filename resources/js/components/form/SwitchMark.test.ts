// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import SwitchMark from "./SwitchMark.vue";

describe("SwitchMark", () => {
    it("looks different on and off, and is left out for a screen reader", () => {
        const on = mount(SwitchMark, { props: { checked: true } });
        const off = mount(SwitchMark, { props: { checked: false } });

        expect(on.classes()).not.toEqual(off.classes());
        expect(off.attributes("aria-hidden")).toBe("true");
    });
});
