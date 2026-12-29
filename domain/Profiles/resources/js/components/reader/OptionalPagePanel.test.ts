// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import OptionalPagePanel from "./OptionalPagePanel.vue";

describe("OptionalPagePanel", () => {
    it("shows the page alone where it has no panel", () => {
        const wrapper = mount(OptionalPagePanel, {
            slots: { default: "The profile", panel: "The panel" },
        });

        expect(wrapper.text()).toBe("The profile");
    });
});
