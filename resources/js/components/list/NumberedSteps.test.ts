// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import NumberedSteps from "./NumberedSteps.vue";

describe("numbered steps", () => {
    it("numbers each step in order", () => {
        const steps = ["First", "Second"];
        const view = mount(NumberedSteps, { props: { steps } });
        const items = view.findAll("li");

        expect(items).toHaveLength(steps.length);
        expect(items[1]?.text()).toBe(`2${steps[1]}`);
    });
});
