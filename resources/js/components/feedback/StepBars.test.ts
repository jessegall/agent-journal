// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import StepBars from "./StepBars.vue";

describe("step bars", () => {
    it("marks the steps up to the one shown as done, and names where it stands", () => {
        const view = mount(StepBars, { props: { count: 4, step: 2, shape: "dot" } });
        const done = view.findAll("[data-step-bar]").map((bar) => bar.attributes("data-done"));

        expect(done).toEqual(["true", "true", "false", "false"]);
        expect(view.attributes("aria-label")).toBe("Step 2 of 4");
    });
});
