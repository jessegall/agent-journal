// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, describe, expect, it } from "vitest";
import { nextTick } from "vue";
import FocusModeBar from "@components/shell/FocusModeBar.vue";
import { useFocusMode } from "@/composables/useFocusMode";

function pointAt(clientY: number): void {
    window.dispatchEvent(new MouseEvent("mousemove", { clientY }));
}

describe("FocusModeBar", () => {
    afterEach(() => useFocusMode().leave());

    it("slides away in focus mode and comes back while the pointer is at the top of the window", async () => {
        const bar = mount(FocusModeBar, { slots: { default: "Top bar" } });
        const isHidden = (): boolean => bar.get("[data-focus-mode-bar]").attributes("data-focus-hidden") !== undefined;
        const shownBefore = isHidden();

        useFocusMode().toggle();
        await nextTick();
        const hiddenInFocus = isHidden();
        pointAt(2);
        await nextTick();
        const hiddenAtTop = isHidden();
        pointAt(400);
        await nextTick();

        expect([shownBefore, hiddenInFocus, hiddenAtTop, isHidden()]).toEqual([false, true, false, true]);
    });

    it("shows its bar again once focus mode is left", async () => {
        const bar = mount(FocusModeBar, { slots: { default: "Top bar" } });

        useFocusMode().toggle();
        useFocusMode().leave();
        await nextTick();

        expect(bar.get("[data-focus-mode-bar]").attributes("data-focus-hidden")).toBeUndefined();
    });

    it("leaves focus mode on Escape while the top bar is hidden", async () => {
        const bar = mount(FocusModeBar, { slots: { default: "Top bar" } });
        const mode = useFocusMode();
        mode.offer();
        mode.toggle();
        await nextTick();

        window.dispatchEvent(new KeyboardEvent("keydown", { key: "Escape" }));
        await nextTick();

        expect(bar.get("[data-focus-mode-bar]").attributes("data-focus-hidden")).toBeUndefined();
        expect(mode.isAvailable.value).toBe(true);
    });
});
