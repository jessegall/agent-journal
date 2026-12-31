// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import IconCornerMark from "./IconCornerMark.vue";

describe("IconCornerMark", () => {
    it.each(["built-in", "changed", "plugin"] as const)("shows the %s mark with its accessible label", (mark) => {
        const view = mount(IconCornerMark, { props: { mark, label: mark } });

        expect(view.get('[role="img"]').attributes("aria-label")).toBe(mark);
        expect(view.find("svg").exists()).toBe(true);
    });
});
