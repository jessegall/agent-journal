// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import KeyboardHelp from "./KeyboardHelp.vue";
import { defineComponent, h } from "vue";
import { useShortcuts } from "@shared/shortcuts";
import { useShellOverlays } from "@/composables/useShellOverlays";

describe("the keyboard help", () => {
    it("lists every shortcut with its keys in a dialog, and closes on Escape", async () => {
        const { isHelpOpen } = useShellOverlays();
        isHelpOpen.value = true;
        const view = mount(KeyboardHelp, { attachTo: document.body });
        await view.vm.$nextTick();

        expect(document.body.querySelector('[role="dialog"]')).not.toBeNull();
        expect(document.body.querySelectorAll("kbd").length).toBeGreaterThan(0);

        document.body
            .querySelector('[role="dialog"]')
            ?.dispatchEvent(new KeyboardEvent("keydown", { key: "Escape", bubbles: true }));
        await view.vm.$nextTick();

        expect(isHelpOpen.value).toBe(false);
        view.unmount();
    });
    it("lists only the shortcuts of parts that are mounted, and drops one once its part is gone", async () => {
        const { isHelpOpen } = useShellOverlays();
        const own = { keys: ["Alt", "J"], does: "Jump to the end of this page" };
        const page = mount(
            defineComponent({
                setup() {
                    useShortcuts("Anywhere", [own]);

                    return () => h("div");
                },
            }),
        );
        isHelpOpen.value = true;
        const view = mount(KeyboardHelp, { attachTo: document.body });
        await view.vm.$nextTick();

        expect(document.body.textContent).toContain(own.does);
        expect(document.body.textContent).toContain("Close a dialog, menu or list");
        expect(document.body.textContent).not.toContain("Open or close problems");
        expect(document.body.textContent).not.toContain("Start messaging");

        page.unmount();
        await view.vm.$nextTick();

        expect(document.body.textContent).not.toContain(own.does);
        view.unmount();
    });
});
