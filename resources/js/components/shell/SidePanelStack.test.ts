// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import { useSidePanels } from "@/composables/sidePanels";
import SidePanelStack from "./SidePanelStack.vue";

vi.mock("@inertiajs/vue3", () => ({ router: { on: () => () => undefined } }));

const { open, closeAll, panels } = useSidePanels();

describe("the side panels", () => {
    afterEach(() => closeAll());

    it("stacks each panel on the one before, moving the lower one left", async () => {
        const view = mount(SidePanelStack, { attachTo: document.body });

        open("nobody.thing", "1", "First");
        open("nobody.thing", "2", "Second");
        await flushPromises();

        const shown = view.findAll("[data-side-panel]");
        expect(shown).toHaveLength(2);
        expect(shown[0]?.attributes("style")).toContain("right: 30px");
        expect(shown[1]?.attributes("style")).toContain("right: 8px");
        view.unmount();
    });

    it("closes the top panel on Escape and returns to a lower one from its edge", async () => {
        const view = mount(SidePanelStack, { attachTo: document.body });

        open("nobody.thing", "1", "First");
        open("nobody.thing", "2", "Second");
        open("nobody.thing", "3", "Third");
        await flushPromises();

        document.dispatchEvent(new KeyboardEvent("keydown", { key: "Escape" }));
        await flushPromises();
        expect(panels.value.map((panel) => panel.label)).toEqual(["First", "Second"]);

        await view.get("[aria-label='Back to First']").trigger("click");
        expect(panels.value.map((panel) => panel.label)).toEqual(["First"]);
        view.unmount();
    });

    it("opens the same record on top only once", () => {
        open("nobody.thing", "1", "First");
        open("nobody.thing", "1", "First");

        expect(panels.value).toHaveLength(1);
    });
});
