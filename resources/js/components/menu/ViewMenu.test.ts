// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, expect, it, vi } from "vitest";

vi.mock("@inertiajs/vue3", () => ({ Link: { template: "<a><slot /></a>" }, router: { on: () => () => undefined } }));

const { default: ViewMenu } = await import("./ViewMenu.vue");

afterEach(() => {
    document.body.innerHTML = "";
});

it("ticks the chosen option and says which group and choice was taken", async () => {
    const choices = [
        { key: "dark", label: "Dark" },
        { key: "light", label: "Light" },
    ];
    const view = mount(ViewMenu, {
        attachTo: document.body,
        props: { label: "Colours", options: [{ label: "Colours", choices, chosen: "dark" }] },
    });
    await view.get("button").trigger("click");
    const items = [...document.querySelectorAll<HTMLElement>('[role="menuitemradio"]')];

    expect(items.map((item) => item.getAttribute("aria-checked"))).toEqual(["true", "false"]);
    items[1].click();
    expect(view.emitted("choose")).toEqual([[0, "light"]]);
    view.unmount();
});
