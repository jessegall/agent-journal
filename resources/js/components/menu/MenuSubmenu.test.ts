// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import MenuSubmenu from "./MenuSubmenu.vue";

const LONGER_THAN_A_REST = 500;

function mountOn(isPhone: boolean) {
    vi.stubGlobal("matchMedia", () => ({ matches: isPhone }));

    const submenu = mount(MenuSubmenu, { props: { label: "From GitHub" }, slots: { default: "Choices" } });
    const item = submenu.get("[data-menu-submenu]");

    return { item, isOpen: () => item.attributes("aria-expanded") === "true" };
}

describe("MenuSubmenu", () => {
    beforeEach(() => vi.useFakeTimers());

    afterEach(() => {
        vi.useRealTimers();
        vi.unstubAllGlobals();
    });

    it("opens beside the menu when a mouse rests on it", async () => {
        const { item, isOpen } = mountOn(false);

        await item.trigger("pointerenter", { pointerType: "mouse" });
        await vi.advanceTimersByTimeAsync(LONGER_THAN_A_REST);

        expect(isOpen()).toBe(true);
    });

    it("opens over the menu of a phone only when it is pressed", async () => {
        const { item, isOpen } = mountOn(true);

        await item.trigger("pointerenter", { pointerType: "mouse" });
        await vi.advanceTimersByTimeAsync(LONGER_THAN_A_REST);

        expect(isOpen()).toBe(false);

        await item.trigger("click");

        expect(isOpen()).toBe(true);
    });
});
