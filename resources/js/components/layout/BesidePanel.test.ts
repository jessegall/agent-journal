// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import { h } from "vue";
import BesidePanel from "./BesidePanel.vue";

describe("BesidePanel", () => {
    it("names its column for screen readers, holds its content and asks to close on Escape", async () => {
        const panel = mount(BesidePanel, {
            props: { label: "Terminal beside the agent" },
            slots: { default: () => h("p", "Output") },
        });

        await panel.get("section").trigger("keydown", { key: "Escape" });

        expect(panel.get("section").attributes("aria-label")).toBe("Terminal beside the agent");
        expect(panel.text()).toBe("Output");
        expect(panel.emitted("close")).toHaveLength(1);
    });
});
