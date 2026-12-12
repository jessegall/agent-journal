// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import MarkFrame from "./MarkFrame.vue";

it("frames what it holds in a rounded square, or in a circle for a user", () => {
    const square = mount(MarkFrame, { slots: { default: "C" } });
    const round = mount(MarkFrame, { props: { isRound: true }, slots: { default: "JG" } });

    expect(square.text()).toBe("C");
    expect(square.classes()).not.toContain("rounded-full");
    expect(round.classes()).toContain("rounded-full");
});
