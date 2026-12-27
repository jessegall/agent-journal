// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import Toggle from "@components/form/Toggle.vue";

describe("the toggle", () => {
    it("switches on a click", async () => {
        const view = mount(Toggle, { props: { modelValue: false, label: "Remote projects" } });

        await view.get("button").trigger("click");

        expect(view.emitted("update:modelValue")?.[0]).toEqual([true]);
    });
});
