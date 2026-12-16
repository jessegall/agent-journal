// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import ChipInput from "./ChipInput.vue";

function mounted(items: string[] = ["50", "80"]) {
    return mount(ChipInput, { props: { items, label: "Weigh memories at", unit: "% full" } });
}

it("adds what was typed on Enter and clears the Add input", async () => {
    const field = mounted();
    const input = field.get("[data-chip-add]");

    await input.setValue(" 90 ");
    await input.trigger("keydown", { key: "Enter" });

    expect(field.emitted("add")).toEqual([["90"]]);
    expect((input.element as HTMLInputElement).value).toBe("");
});

it("removes the last chip on Backspace in an empty Add input", async () => {
    const field = mounted();

    await field.get("[data-chip-add]").trigger("keydown", { key: "Backspace" });

    expect(field.emitted("remove")).toEqual([[1]]);
});

it("removes a chip by its button", async () => {
    const field = mounted();

    await field.findAll("[data-chip-remove]")[0].trigger("click");

    expect(field.emitted("remove")).toEqual([[0]]);
});
