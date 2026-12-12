// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import ItemMenuButton from "./ItemMenuButton.vue";

describe("the item menu button", () => {
    it("opens the item's context menu from where it sits, without opening the item", async () => {
        const opened = vi.fn();
        const followed = vi.fn();
        const view = mount(
            {
                components: { ItemMenuButton },
                template: '<div data-context-menu="p1" @click="followed"><ItemMenuButton /></div>',
                methods: { followed },
            },
            { attachTo: document.body },
        );
        document.addEventListener("contextmenu", opened);

        await view.get("[data-item-menu]").trigger("click");

        expect(opened).toHaveBeenCalledTimes(1);
        expect((opened.mock.calls[0][0] as MouseEvent).target).toBe(view.get("[data-item-menu]").element);
        expect(followed).not.toHaveBeenCalled();
        document.removeEventListener("contextmenu", opened);
        view.unmount();
    });
});
