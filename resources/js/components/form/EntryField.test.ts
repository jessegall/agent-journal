// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import EntryField from "@components/form/EntryField.vue";

const columns = [
    { name: "name", label: "Name", placeholder: "Tests" },
    { name: "command", label: "Command", placeholder: "npm test" },
];

function field(modelValue: Record<string, string>[]) {
    return mount(EntryField, {
        props: { label: "Checks", columns, addLabel: "Add a check", placeholder: "It may stop at once.", modelValue },
    });
}

it("says what no entry means and adds an empty one", async () => {
    const view = field([]);

    expect(view.get("[data-entry-none]").text()).toBe("It may stop at once.");

    await view.get("[data-entry-add]").trigger("click");

    expect(view.emitted("update:modelValue")?.at(-1)).toEqual([[{ name: "", command: "" }]]);
});

it("writes into one entry and removes another", async () => {
    const view = field([
        { name: "Tests", command: "npm test" },
        { name: "Style", command: "npm run lint" },
    ]);

    await view.findAll('[data-entry-column="command"]')[1].setValue("npm run format");

    expect(view.emitted("update:modelValue")?.at(-1)).toEqual([
        [
            { name: "Tests", command: "npm test" },
            { name: "Style", command: "npm run format" },
        ],
    ]);

    await view.findAll("[data-entry-remove]")[0].trigger("click");

    expect(view.emitted("update:modelValue")?.at(-1)).toEqual([[{ name: "Style", command: "npm run format" }]]);
});

it("keeps each entry on its own row when the one above it is removed", async () => {
    const view = field([
        { name: "Tests", command: "npm test" },
        { name: "Style", command: "npm run lint" },
    ]);
    const second = view.findAll("[data-entry]")[1].element;

    await view.findAll("[data-entry-remove]")[0].trigger("click");
    await view.setProps({ modelValue: view.emitted("update:modelValue")?.at(-1)?.[0] as Record<string, string>[] });

    expect(view.findAll("[data-entry]")[0].element).toBe(second);
});
