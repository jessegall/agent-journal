// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import MarkFrame from "./MarkFrame.vue";

it("frames what it holds, with a dashed edge for something still to add", () => {
    const frame = mount(MarkFrame, { slots: { default: "C" } });
    const dashed = mount(MarkFrame, { props: { isDashed: true } });

    expect(frame.text()).toBe("C");
    expect(frame.classes()).not.toContain("border-dashed");
    expect(dashed.classes()).toContain("border-dashed");
});
