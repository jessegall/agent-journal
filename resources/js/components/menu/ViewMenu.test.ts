// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, expect, it, vi } from "vitest";

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: {} }),
    Link: { template: "<a><slot /></a>" },
    router: { on: () => () => undefined },
}));

const { default: ViewMenu } = await import("./ViewMenu.vue");

const CHOICES = [
    { value: "cards", label: "Cards" },
    { value: "flush", label: "Flush" },
];

function optionNamed(label: string) {
    return { label, choices: CHOICES, chosen: "cards", choose: vi.fn() };
}

afterEach(() => {
    document.body.innerHTML = "";
});

it("chooses a value in its own small menu and stays open itself", async () => {
    const option = optionNamed("Show as");
    const view = mount(ViewMenu, { attachTo: document.body, props: { label: "View", options: [option] } });

    await view.get("button").trigger("click");
    await view.get("[data-quiet-select] [aria-haspopup]").trigger("click");

    const items = view.findAll('[role="menuitemradio"]');
    expect(items.map((item) => item.attributes("aria-checked"))).toEqual(["true", "false"]);

    await items[1].trigger("click");
    expect(option.choose).toHaveBeenCalledWith("flush");
    expect(view.get("button").attributes("aria-expanded")).toBe("true");
    view.unmount();
});

it("moves between its settings with the arrows, past the choices they hide", async () => {
    const options = [optionNamed("Show as"), optionNamed("Lines")];
    const view = mount(ViewMenu, { attachTo: document.body, props: { label: "View", options } });

    await view.get("button").trigger("click");
    const [first, second] = view.findAll("[data-quiet-select] [aria-haspopup]");
    expect(document.activeElement).toBe(first.element);

    await first.trigger("keydown", { key: "ArrowDown" });
    expect(document.activeElement).toBe(second.element);
    expect(first.attributes("aria-expanded")).toBe("false");
    view.unmount();
});
