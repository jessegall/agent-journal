// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import StateIcon from "./StateIcon.vue";

describe("StateIcon", () => {
    it("shows a state by its icon and keeps its words for a screen reader", () => {
        const view = mount(StateIcon, { props: { status: "failed", label: "Failed" } });

        expect(view.get("[data-state-icon]").attributes("data-state-icon")).toBe("failed");
        expect(view.get(".sr-only").text()).toBe("Failed");
    });

    it("shows nothing for a state that simply ended", () => {
        const view = mount(StateIcon, { props: { status: "ended", label: "Stopped" } });

        expect(view.find("[data-state-icon]").exists()).toBe(false);
    });
});
