// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import { diagramIn } from "./flowDiagram";

vi.mock("@inertiajs/vue3", async () => (await import("@shared/testing/inertiaPage")).standInInertia());

const { default: FlowDiagram } = await import("./FlowDiagram.vue");

function drawn(text: string) {
    return mount(FlowDiagram, { props: { diagram: diagramIn("diagram", text)! }, attachTo: document.body });
}

it("gives a screen reader its words as sentences, and leaves the drawing out", () => {
    const view = drawn("Free? -yes-> Book\nBook -> Repair");

    expect(view.findAll("[data-diagram-words] li")).toHaveLength(2);
    expect(view.find("[data-diagram-words]").text()).toMatch(/Free\?.*Book.*yes/);
    expect(view.find("[data-diagram-drawing]").attributes("aria-hidden")).toBe("true");
    view.unmount();
});

it("shows words of a script as words", () => {
    const view = drawn("<img src=x onerror=alert(1)> -> Book");

    expect(view.find("[data-diagram-step]").text()).toBe("<img src=x onerror=alert(1)>");
    expect(view.find("img").exists()).toBe(false);
    view.unmount();
});

it("draws a very large one whole, in a place that scrolls and on the whole screen", async () => {
    const lines = Array.from({ length: 400 }, (_, at) => `Step ${at} -> Step ${at + 1}`);
    const view = drawn(lines.join("\n"));

    expect(view.findAll("[data-diagram-step]")).toHaveLength(401);
    expect(view.find("[data-diagram-drawing]").element.parentElement?.className).toContain("overflow-auto");

    await view.find("[data-diagram-large] button").trigger("click");

    const large = document.querySelector("[data-diagram-window]");

    expect(large?.querySelectorAll("[data-diagram-step]")).toHaveLength(401);

    large?.querySelector<HTMLButtonElement>("[data-pan-zoom-tools] button:last-child")?.click();
    document.body.dispatchEvent(new KeyboardEvent("keydown", { key: "Escape", bubbles: true }));
    await vi.waitFor(() => expect(document.querySelector("[data-diagram-window]")).toBeNull());
    view.unmount();
});
