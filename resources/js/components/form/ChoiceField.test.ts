// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import ChoiceField from "@components/form/ChoiceField.vue";

const few = [
    { value: "read", label: "Reading" },
    { value: "shell", label: "The shell" },
];

it("chooses and drops options, and says what none means", async () => {
    const view = mount(ChoiceField, { props: { label: "Tools", options: few, placeholder: "Every tool" } });

    expect(view.get("[data-choice-none]").text()).toBe("Every tool");

    await view.get('[data-choice="read"]').trigger("click");
    await view.setProps({ modelValue: ["read"] });

    expect(view.emitted("update:modelValue")?.at(-1)).toEqual([["read"]]);
    expect(view.get('[data-choice="read"]').attributes("aria-pressed")).toBe("true");
    expect(view.find("[data-choice-none]").exists()).toBe(false);

    await view.get('[data-choice="read"]').trigger("click");

    expect(view.emitted("update:modelValue")?.at(-1)).toEqual([[]]);
});

it("searches a long list and keeps what is chosen", async () => {
    const many = Array.from({ length: 20 }, (_, index) => ({ value: `tool_${index}`, label: `tool_${index}` }));
    const view = mount(ChoiceField, { props: { label: "Journal tools", options: many, modelValue: ["tool_3"] } });

    await view.get("input").setValue("tool_1");

    expect(view.findAll("[data-choice]")).toHaveLength(11);
    expect(view.emitted("update:modelValue")).toBeUndefined();
});

it("puts options with a group under its name, with how many it holds", () => {
    const options = [
        { value: "1", label: "First", group: "Website" },
        { value: "2", label: "Second", group: "Shop" },
        { value: "3", label: "Third", group: "Website" },
    ];

    const view = mount(ChoiceField, { props: { label: "Tasks", options } });

    expect(view.findAll("[data-choice-group]").map((group) => group.text())).toEqual(["Website 2", "Shop 1"]);
    expect(view.findAll("[data-choice]").map((option) => option.text())).toEqual(["First", "Third", "Second"]);
});
