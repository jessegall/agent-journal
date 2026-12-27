// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import EmptyState from "@components/feedback/EmptyState.vue";

describe("EmptyState", () => {
    it("draws its title, its line and what it holds", () => {
        const view = mount(EmptyState, {
            props: { title: "No matches", text: "Try other words." },
            slots: { default: '<button type="button">Search all records</button>' },
        });

        expect(view.text()).toContain("No matches");
        expect(view.text()).toContain("Try other words.");
        expect(view.find("button").exists()).toBe(true);
    });

    it("draws its icon on the title line, before the title", () => {
        const view = mount(EmptyState, { props: { title: "Threads", icon: "speech" } });
        const title = view.get("[data-empty-state-title]");

        expect(title.find("svg").exists()).toBe(true);
        expect(title.text()).toBe("Threads");
    });
});
