// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import SelectSetting from "./SelectSetting.vue";

const options = [
    { value: "sonnet", label: "sonnet" },
    { value: "opus", label: "opus" },
];

it("shows its title and the chosen value in a dropdown of one width at the right", () => {
    const row = mount(SelectSetting, { props: { title: "Model", options, modelValue: "opus" } });

    expect(row.text()).toContain("Model");
    expect(row.find("button").text()).toContain("opus");
    expect(row.find("[data-select-setting-field]").classes()).toContain("w-36");
    expect(row.find(".justify-end").exists()).toBe(true);
});

it("gives the value chosen", async () => {
    const row = mount(SelectSetting, { props: { title: "Model", options, modelValue: "opus" } });

    await row.findComponent({ name: "Select" }).vm.$emit("update:modelValue", "sonnet");

    expect(row.emitted("update:modelValue")).toEqual([["sonnet"]]);
});
