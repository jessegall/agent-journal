// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it } from "vitest";
import AgentSheet from "./AgentSheet.vue";
import { OVERLAY_LAYER_ID } from "@/composables/overlayLayer";

describe("AgentSheet", () => {
    beforeEach(() => {
        const layer = document.createElement("div");
        layer.id = OVERLAY_LAYER_ID;
        document.body.append(layer);
    });

    afterEach(() => {
        document.body.innerHTML = "";
    });

    it("lies over the page in the overlay layer, named and focused, and asks to close on its backdrop and on Escape", async () => {
        const sheet = mount(AgentSheet, {
            props: { label: "Terminal of hi", isOpen: true },
            slots: { default: "<p>Output</p>" },
            attachTo: document.body,
        });
        await sheet.vm.$nextTick();

        const surface = document.querySelector(`#${OVERLAY_LAYER_ID} [data-side-sheet] section`);
        expect(surface?.getAttribute("aria-label")).toBe("Terminal of hi");
        expect(surface?.textContent).toBe("Output");
        expect(document.activeElement).toBe(surface);

        document.querySelector<HTMLElement>("[data-scrim]")?.click();
        document.dispatchEvent(new KeyboardEvent("keydown", { key: "Escape", cancelable: true }));

        expect(sheet.emitted("close")).toHaveLength(2);
        await sheet.setProps({ isOpen: false });
        document.dispatchEvent(new KeyboardEvent("keydown", { key: "Escape", cancelable: true }));
        expect(sheet.emitted("close")).toHaveLength(2);
        sheet.unmount();
    });
});
