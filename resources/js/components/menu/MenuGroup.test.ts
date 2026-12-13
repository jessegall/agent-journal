// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import MenuGroup from "@components/menu/MenuGroup.vue";

describe("MenuGroup", () => {
    it("names its items by its heading, shown or kept for screen readers only", () => {
        const shown = mount(MenuGroup, { props: { label: "Notes" }, slots: { default: "<b>item</b>" } });
        const hidden = mount(MenuGroup, {
            props: { label: "Notes", hidesLabel: true },
            slots: { default: "<b>item</b>" },
        });

        const heading = shown.get(`#${shown.get('[role="group"]').attributes("aria-labelledby")}`);
        expect(heading.text()).toBe("Notes");
        expect(heading.classes()).not.toContain("sr-only");
        expect(hidden.get(`#${hidden.get('[role="group"]').attributes("aria-labelledby")}`).classes()).toContain(
            "sr-only",
        );
    });
});
