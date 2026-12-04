// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import MenuItem from "./MenuItem.vue";

describe("MenuItem", () => {
    it("shows a checked item as a switch when asked, still saying its state as a menu checkbox", () => {
        const item = mount(MenuItem, { props: { checked: false, switch: true }, slots: { default: "Can dispatch" } });

        expect(item.attributes("role")).toBe("menuitemcheckbox");
        expect(item.attributes("aria-checked")).toBe("false");
        expect(item.find("[data-switch-mark]").exists()).toBe(true);
    });

    it("shows a checked item with a tick by default", () => {
        const item = mount(MenuItem, { props: { checked: true }, slots: { default: "Opus" } });

        expect(item.find("[data-switch-mark]").exists()).toBe(false);
        expect(item.findComponent({ name: "Icon" }).exists()).toBe(true);
    });
});
