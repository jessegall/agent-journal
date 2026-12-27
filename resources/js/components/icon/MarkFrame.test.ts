// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import MarkFrame from "./MarkFrame.vue";

it("frames what it holds", () => {
    const frame = mount(MarkFrame, { slots: { default: "C" } });

    expect(frame.text()).toBe("C");
});
