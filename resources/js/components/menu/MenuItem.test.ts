// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import MenuItem from "./MenuItem.vue";

describe("MenuItem", () => {
    it("keeps the room of the tick on an item that is not chosen", () => {
        const item = mount(MenuItem, { props: { radio: true, checked: false }, slots: { default: "Opus" } });

        expect(item.attributes("role")).toBe("menuitemradio");
        expect(item.find(".size-3\\.5").exists()).toBe(true);
        expect(item.findComponent({ name: "Icon" }).exists()).toBe(false);
    });

    it("shows a checked item with a tick by default", () => {
        const item = mount(MenuItem, { props: { checked: true }, slots: { default: "Opus" } });

        expect(item.findComponent({ name: "Icon" }).exists()).toBe(true);
    });
});
