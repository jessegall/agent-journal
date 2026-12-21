// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import type { ViewOption } from "@shared/useViewOption";
import ViewPopover from "./ViewPopover.vue";

const SIZES = [
    { value: "compact", label: "Compact" },
    { value: "normal", label: "Normal" },
];

const ON_OR_OFF = [
    { value: "on", label: "on" },
    { value: "off", label: "off" },
];

it("opens on the chosen size, changes it with an arrow and turns a part off, staying open", async () => {
    const chooseSize = vi.fn();
    const chooseLine = vi.fn();
    const options: ViewOption[] = [
        { control: "segments", label: "Size", choices: SIZES, chosen: "normal", choose: chooseSize },
        { control: "switch", heading: "Show", label: "Line", choices: ON_OR_OFF, chosen: "on", choose: chooseLine },
        { control: "switch", heading: "Show", label: "Priority", choices: ON_OR_OFF, chosen: "off", choose: vi.fn() },
    ];
    const view = mount(ViewPopover, { attachTo: document.body, props: { options } });

    await view.get("[data-view-popover]").trigger("click");
    await vi.waitFor(() => expect(document.activeElement?.textContent).toContain("Normal"));
    expect(view.findAll("p").map((heading) => heading.text())).toEqual(["Size", "Show"]);

    await view.get('[role="radiogroup"]').trigger("keydown", { key: "ArrowLeft" });
    expect(chooseSize).toHaveBeenCalledWith("compact");

    const [line, priority] = view.findAll('[role="switch"]');
    expect([line, priority].map((part) => part.attributes("aria-checked"))).toEqual(["true", "false"]);
    await line.trigger("click");
    expect(chooseLine).toHaveBeenCalledWith("off");
    expect(view.get("[data-view-popover]").attributes("aria-expanded")).toBe("true");

    window.dispatchEvent(new KeyboardEvent("keydown", { key: "Escape" }));
    await vi.waitFor(() => expect(document.activeElement).toBe(view.get("[data-view-popover]").element));
    view.unmount();
});
