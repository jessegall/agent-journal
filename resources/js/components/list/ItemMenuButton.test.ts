// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import ItemMenuButton from "./ItemMenuButton.vue";

describe("the row menu button", () => {
    it("opens the row's context menu from where it sits, without opening the row", async () => {
        const opened = vi.fn();
        const followed = vi.fn();
        const view = mount(
            { components: { ItemMenuButton }, template: '<div data-context-menu="setups.setup-actions" @click="followed"><ItemMenuButton /></div>', methods: { followed } },
            { attachTo: document.body },
        );
        document.addEventListener("contextmenu", opened);

        await view.get("[data-row-menu]").trigger("click");

        expect(opened).toHaveBeenCalledTimes(1);
        expect((opened.mock.calls[0][0] as MouseEvent).target).toBe(view.get("[data-row-menu]").element);
        expect(followed).not.toHaveBeenCalled();
        document.removeEventListener("contextmenu", opened);
        view.unmount();
    });
});
