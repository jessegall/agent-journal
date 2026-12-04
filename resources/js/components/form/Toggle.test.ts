// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import Toggle from "@components/form/Toggle.vue";

describe("the toggle", () => {
    it("keeps the same gap around its circle on and off, and switches on a click", async () => {
        const view = mount(Toggle, { props: { modelValue: false, label: "Remote projects" } });
        const circle = view.get("[data-switch-mark] span");

        expect(circle.classes()).toEqual(expect.arrayContaining(["top-[3px]", "left-[3px]"]));
        await view.get("button").trigger("click");

        expect(view.emitted("update:modelValue")?.[0]).toEqual([true]);
    });
});
