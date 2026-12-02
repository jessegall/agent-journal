// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import { useSidePanels } from "@/composables/sidePanels";
import SidePanelStack from "./SidePanelStack.vue";

vi.mock("@inertiajs/vue3", () => ({ router: { on: () => () => undefined } }));

const { open, closeAll, panels } = useSidePanels();

describe("the side panels", () => {
    afterEach(() => closeAll());

    it("stacks each opened panel as a sheet over the one before, each over a backdrop of its own", async () => {
        const view = mount(SidePanelStack, { attachTo: document.body, global: { stubs: { teleport: true } } });

        open("nobody.thing", "1", "First");
        open("nobody.thing", "2", "Second");
        await flushPromises();

        const layers = view.findAll("[data-side-panel-layer]");
        expect(layers).toHaveLength(2);
        expect(layers.map((layer) => layer.findAll("[aria-hidden='true']").length)).toEqual([1, 1]);
        expect(layers[1]?.get("[data-side-panel]").attributes("aria-label")).toContain("Second");
        view.unmount();
    });

    it("closes the top sheet on Escape and a lower one, with those over it, on its backdrop", async () => {
        const view = mount(SidePanelStack, { attachTo: document.body, global: { stubs: { teleport: true } } });

        open("nobody.thing", "1", "First");
        open("nobody.thing", "2", "Second");
        open("nobody.thing", "3", "Third");
        await flushPromises();

        document.dispatchEvent(new KeyboardEvent("keydown", { key: "Escape" }));
        await flushPromises();
        expect(panels.value.map((panel) => panel.label)).toEqual(["First", "Second"]);

        await view.findAll("[data-side-panel-layer]")[1]?.get("[aria-hidden='true']").trigger("click");
        expect(panels.value.map((panel) => panel.label)).toEqual(["First"]);
        view.unmount();
    });

    it("opens the same record on top only once", () => {
        open("nobody.thing", "1", "First");
        open("nobody.thing", "1", "First");

        expect(panels.value).toHaveLength(1);
    });
});
