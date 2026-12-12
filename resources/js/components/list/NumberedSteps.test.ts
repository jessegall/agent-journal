// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import NumberedSteps from "./NumberedSteps.vue";

it("numbers every step in its order", () => {
    const steps = mount(NumberedSteps, { props: { steps: ["Open it", "Run it"] } });

    expect(steps.findAll("li").map((step) => step.text())).toEqual(["1Open it", "2Run it"]);
});
